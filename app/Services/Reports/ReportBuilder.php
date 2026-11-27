<?php

namespace App\Services\Reports;

use App\Models\Assessment;
use App\Models\AttendanceRecord;
use App\Models\Enrolment;
use App\Models\Intervention;
use App\Models\Mark;
use App\Models\ReportRun;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\GradingScheme;
use App\Services\Privacy\AccessLogger;
use App\Services\Rules\RuleConfigs;
use App\Services\SchoolContext;
use App\Services\StudentAccess;

/**
 * Reports are computed from stored data only. Class/subject/cohort views are aggregates (groups below the minimum cell size are suppressed).
 * No report orders or ranks individual learners. Every report carries a reproducibility stamp (parameters, scheme + rule versions, data checksum).
 */
final class ReportBuilder
{
    public const TYPES = ['student' => 'Student', 'class' => 'Class', 'subject' => 'Subject', 'cohort' => 'Cohort', 'attendance' => 'Attendance', 'intervention' => 'Intervention'];

    /** Learner-level reports need a stated purpose and are access-logged. */
    public const LEARNER_LEVEL = ['student', 'intervention'];

    public static function allowed(User $u, string $type): bool
    {
        return match ($type) {
            'student' => $u->isRole('head', 'deputy', 'case_manager', 'teacher'),
            'intervention' => $u->isRole('head', 'deputy', 'case_manager'),
            'class', 'attendance' => $u->isRole('head', 'deputy', 'teacher', 'auditor'),
            'subject', 'cohort' => $u->isRole('head', 'deputy', 'auditor'),
            default => false,
        };
    }

    /** @param array<string,mixed> $p @return array{title:string,columns:list<string>,rows:list<list<mixed>>,stamp:array<string,mixed>,notes:list<string>} */
    public static function build(User $u, string $type, array $p, bool $log = true): array
    {
        abort_unless(isset(self::TYPES[$type]) && self::allowed($u, $type), 403);
        $term = isset($p['term_id']) ? Term::findOrFail((int) $p['term_id']) : SchoolContext::term();
        abort_if($term === null, 422);
        $notes = [];
        $m = 'r_'.$type;
        [$title, $cols, $rows, $notes] = self::$m($u, $term, $p);
        $scheme = GradingScheme::current();
        $rules = collect(RuleConfigs::current())->map(fn ($c) => $c['version'])->all();
        $payload = ['type' => $type, 'params' => ['term_id' => $term->id] + array_diff_key($p, ['purpose' => 1, 'term_id' => 1]), 'cols' => $cols, 'rows' => $rows, 'scheme' => [$scheme->id, $scheme->version], 'rules' => $rules];
        $stamp = [
            'checksum' => hash('sha256', json_encode($payload)),
            'generated_at' => now()->toIso8601String(),
            'generated_by_role' => $u->role,
            'term' => $term->name,
            'parameters' => $payload['params'],
            'grading_scheme' => $scheme->name.' (v'.$scheme->version.')'.($scheme->is_example ? ' [EXAMPLE scheme, not official]' : ''),
            'rule_versions' => $rules,
            'data_origin' => $u->school->data_origin ?? 'unknown',
        ];
        if ($log) {
            ReportRun::create(['user_id' => $u->id, 'type' => $type, 'params' => $payload['params'], 'checksum' => $stamp['checksum'], 'purpose' => $p['purpose'] ?? null, 'format' => $p['format'] ?? 'html']);
        }

        return ['title' => self::TYPES[$type].' report: '.$title, 'columns' => $cols, 'rows' => $rows, 'stamp' => $stamp, 'notes' => $notes];
    }

    private static function pct(Assessment $a, Mark $m): float
    {
        return $m->score / $a->max_score * 100;
    }

    private static function classFor(User $u, mixed $id): SchoolClass
    {
        $c = SchoolClass::findOrFail($id);
        abort_unless($u->isRole('head', 'deputy', 'auditor') || in_array($c->id, StudentAccess::teacherClassIds($u), true), 403);

        return $c;
    }

    private static function cell(int $n): bool
    {
        return $n >= config('schoolpulse.min_cell_size');
    }

    /** @return array{0:string,1:list<string>,2:list<list<mixed>>,3:list<string>} */
    private static function r_student(User $u, Term $term, array $p): array
    {
        $s = Student::where('public_id', $p['student'] ?? '')->firstOrFail();
        abort_unless(StudentAccess::canViewRecord($u, $s), 403);
        AccessLogger::record($u, $s, 'report.student', $p['purpose'] ?? null);
        $allowed = StudentAccess::markSubjectIds($u, $s);
        $prev = SchoolContext::previousTerm($term);
        $bands = GradingScheme::current()->bands;
        $rows = [];
        $subs = Subject::orderBy('name')->get();
        foreach ($subs as $sub) {
            if ($allowed !== null && ! in_array($sub->id, $allowed, true)) {
                continue;
            }
            $avg = function (?int $termId) use ($s, $sub) {
                if (! $termId) {
                    return [null, 0];
                }
                $as = Assessment::where('subject_id', $sub->id)->where('term_id', $termId)->whereNotNull('submitted_at')->get()->keyBy('id');
                $ms = Mark::where('student_id', $s->id)->where('status', 'scored')->whereIn('assessment_id', $as->keys())->get();

                return [$ms->count() ? round($ms->avg(fn ($m) => self::pct($as[$m->assessment_id], $m)), 1) : null, $ms->count()];
            };
            [$c, $nc] = $avg($term->id);
            [$pv, $np] = $avg($prev?->id);
            if ($c === null && $pv === null) {
                continue;
            }
            $rows[] = [$sub->name, $pv ?? '', $np, $c ?? '', $nc, $c !== null ? GradingScheme::bandFor($bands, $c)['label'] : ''];
        }
        $att = AttendanceService::summary($s->id, $term->id);
        $rows[] = ['Attendance (days present or late / register days)', '', '', $att['rate'] ?? '', $att['days'], $att['P'] + $att['L'].' / '.$att['days']];

        return [$s->admission_no, ['Area', 'Previous term avg %', 'Results (prev)', 'Current term avg %', 'Results (current)', 'Band / detail'], $rows,
            ['Trends only: this report does not rank the learner against others.', 'Subjects you are not assigned to are omitted.']];
    }

    /** @return array{0:string,1:list<string>,2:list<list<mixed>>,3:list<string>} */
    private static function r_class(User $u, Term $term, array $p): array
    {
        $class = self::classFor($u, $p['class_id'] ?? 0);
        $bands = GradingScheme::current()->bands;
        $labels = array_column($bands, 'label');
        $rows = [];
        $n = Enrolment::where('school_class_id', $class->id)->count();
        foreach (Subject::orderBy('name')->get() as $sub) {
            $as = Assessment::where('school_class_id', $class->id)->where('subject_id', $sub->id)->where('term_id', $term->id)->whereNotNull('submitted_at')->get()->keyBy('id');
            if ($as->isEmpty()) {
                continue;
            }
            $per = [];
            foreach (Mark::whereIn('assessment_id', $as->keys())->where('status', 'scored')->get() as $m) {
                $per[$m->student_id][] = self::pct($as[$m->assessment_id], $m);
            }
            $means = array_map(fn ($x) => array_sum($x) / count($x), $per);
            $dist = array_fill_keys($labels, 0);
            foreach ($means as $mv) {
                $dist[GradingScheme::bandFor($bands, $mv)['label']]++;
            }
            $show = self::cell(count($means));
            $rows[] = array_merge([$sub->name, $as->count(), count($means), $show ? round(array_sum($means) / max(1, count($means)), 1) : 'n<'.config('schoolpulse.min_cell_size')],
                array_map(fn ($l) => $show ? $dist[$l] : '-', $labels));
        }

        return [$class->name.' ('.$n.' learners)', array_merge(['Subject', 'Assessments', 'Learners with results', 'Class mean %'], array_map(fn ($l) => "Learners in $l", $labels)), $rows,
            ['Aggregates only. Counts for groups smaller than '.config('schoolpulse.min_cell_size').' are hidden.']];
    }

    /** @return array{0:string,1:list<string>,2:list<list<mixed>>,3:list<string>} */
    private static function r_subject(User $u, Term $term, array $p): array
    {
        $sub = Subject::findOrFail($p['subject_id'] ?? 0);
        $prev = SchoolContext::previousTerm($term);
        $rows = [];
        foreach (SchoolClass::orderBy('grade')->orderBy('name')->get() as $c) {
            $get = function (?int $tid) use ($c, $sub) {
                if (! $tid) {
                    return [null, 0];
                }
                $as = Assessment::where('school_class_id', $c->id)->where('subject_id', $sub->id)->where('term_id', $tid)->whereNotNull('submitted_at')->get()->keyBy('id');
                $per = [];
                foreach (Mark::whereIn('assessment_id', $as->keys())->where('status', 'scored')->get() as $m) {
                    $per[$m->student_id][] = self::pct($as[$m->assessment_id], $m);
                }
                $means = array_map(fn ($x) => array_sum($x) / count($x), $per);

                return [count($means) && self::cell(count($means)) ? round(array_sum($means) / count($means), 1) : null, count($means)];
            };
            [$cur, $n] = $get($term->id);
            [$pv] = $get($prev?->id);
            if ($n === 0) {
                continue;
            }
            $rows[] = [$c->name, $n, $cur ?? 'n<'.config('schoolpulse.min_cell_size'), $pv ?? '', ($cur !== null && $pv !== null) ? round($cur - $pv, 1) : ''];
        }

        return [$sub->name, ['Class', 'Learners with results', 'Mean % (current)', 'Mean % (previous term)', 'Change (points)'], $rows, ['Aggregates by class. Not a comparison of teachers or learners.']];
    }

    /** @return array{0:string,1:list<string>,2:list<list<mixed>>,3:list<string>} */
    private static function r_cohort(User $u, Term $term, array $p): array
    {
        $bands = GradingScheme::current()->bands;
        $labels = array_column($bands, 'label');
        $rows = [];
        foreach (SchoolClass::pluck('grade')->unique()->sort()->all() as $g) {
            $classIds = SchoolClass::where('grade', $g)->pluck('id');
            $as = Assessment::whereIn('school_class_id', $classIds)->where('term_id', $term->id)->whereNotNull('submitted_at')->get()->keyBy('id');
            $per = [];
            foreach (Mark::whereIn('assessment_id', $as->keys())->where('status', 'scored')->get() as $m) {
                $per[$m->student_id][] = self::pct($as[$m->assessment_id], $m);
            }
            $means = array_map(fn ($x) => array_sum($x) / count($x), $per);
            $att = AttendanceRecord::whereIn('student_id', Enrolment::whereIn('school_class_id', $classIds)->pluck('student_id'))->whereBetween('date', [$term->starts_on->toDateString(), $term->ends_on->toDateString()])->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
            $tot = $att->sum();
            $show = self::cell(count($means));
            $dist = array_fill_keys($labels, 0);
            foreach ($means as $mv) {
                $dist[GradingScheme::bandFor($bands, $mv)['label']]++;
            }
            $rows[] = array_merge(['Grade '.$g, count($means), $show ? round(array_sum($means) / max(1, count($means)), 1) : 'n<'.config('schoolpulse.min_cell_size'), $tot ? round((($att['P'] ?? 0) + ($att['L'] ?? 0)) / $tot * 100, 1) : ''],
                array_map(fn ($l) => $show ? $dist[$l] : '-', $labels));
        }

        return ['all grades', array_merge(['Cohort', 'Learners with results', 'Mean %', 'Attendance % (present or late)'], array_map(fn ($l) => "In $l", $labels)), $rows, ['Cohort aggregates for planning. Individual learners are never listed or ordered.']];
    }

    /** @return array{0:string,1:list<string>,2:list<list<mixed>>,3:list<string>} */
    private static function r_attendance(User $u, Term $term, array $p): array
    {
        $rows = [];
        $classes = SchoolClass::orderBy('grade')->orderBy('name')->get();
        if ($u->isRole('teacher')) {
            $classes = $classes->whereIn('id', StudentAccess::teacherClassIds($u));
        }
        foreach ($classes as $c) {
            $ids = Enrolment::where('school_class_id', $c->id)->pluck('student_id');
            $a = AttendanceRecord::whereIn('student_id', $ids)->whereBetween('date', [$term->starts_on->toDateString(), $term->ends_on->toDateString()])->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
            $tot = (int) $a->sum();
            if (! $tot) {
                continue;
            }
            $rows[] = [$c->name, $ids->count(), $tot, (int) ($a['P'] ?? 0), (int) ($a['L'] ?? 0), (int) ($a['A'] ?? 0), (int) ($a['E'] ?? 0), round((($a['P'] ?? 0) + ($a['L'] ?? 0)) / $tot * 100, 1)];
        }

        return [$term->name, ['Class', 'Learners', 'Learner-days', 'Present', 'Late', 'Absent (unexcused)', 'Absent (excused)', 'Attendance % (present or late)'], $rows, ['Class-level counts. Individual attendance is on the learner page for authorised staff.']];
    }

    /** @return array{0:string,1:list<string>,2:list<list<mixed>>,3:list<string>} */
    private static function r_intervention(User $u, Term $term, array $p): array
    {
        AccessLogger::record($u, null, 'report.intervention', $p['purpose'] ?? null);
        $rows = [];
        foreach (Intervention::with(['student', 'owner'])->orderBy('id')->get() as $i) {
            $rows[] = [$i->public_id, $i->student->admission_no, $i->status, $i->owner->roleLabel(), $i->created_at->toDateString(), $i->review_on->toDateString(), $i->isOverdue() ? 'yes' : 'no', $i->outcome ?? '', $i->closed_at?->toDateString() ?? ''];
        }

        return ['all cases', ['Case', 'Learner (admission no)', 'Status', 'Owner role', 'Opened', 'Review due', 'Overdue', 'Outcome', 'Closed'], $rows, ['Learner-level: shows admission numbers, no names. Purpose is recorded.']];
    }
}
