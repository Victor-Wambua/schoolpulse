<?php

namespace App\Services\Rules;

use App\Models\Assessment;
use App\Models\AttendanceRecord;
use App\Models\Enrolment;
use App\Models\Flag;
use App\Models\Mark;
use App\Models\Student;
use App\Models\User;
use App\Services\Privacy\AccessLogger;
use App\Services\SchoolContext;
use Carbon\CarbonImmutable;

/** Loads data, runs the engine and stores flags with rule id + version + data points + computed-at. */
final class FlagService
{
    public static function load(Student $s, ?CarbonImmutable $asOf = null): StudentData
    {
        $asOf ??= CarbonImmutable::today();
        $term = SchoolContext::term($asOf);
        if (! $term) {
            return new StudentData;
        }
        $prev = SchoolContext::previousTerm($term);
        $att = AttendanceRecord::where('student_id', $s->id)
            ->whereBetween('date', [$term->starts_on->toDateString(), min($term->ends_on, $asOf)->toDateString()])
            ->orderBy('date')->get()->map(fn ($r) => ['date' => $r->date->toDateString(), 'status' => $r->status])->all();

        $classId = $s->currentEnrolment?->school_class_id;
        $termIds = array_filter([$term->id, $prev?->id]);
        $assessments = Assessment::with('subject')->whereIn('term_id', $termIds)->whereNotNull('submitted_at')
            ->where('held_on', '<=', $asOf->toDateString())->orderBy('held_on')->orderBy('id')->get();
        $marks = Mark::where('student_id', $s->id)->whereIn('assessment_id', $assessments->pluck('id'))->get()->keyBy('assessment_id');
        $results = [];
        foreach ($assessments as $a) {
            $m = $marks->get($a->id);
            if (! $m && ($a->term_id !== $term->id || $a->school_class_id !== $classId)) {
                continue; // not this learner's assessment
            }
            $results[] = [
                'id' => $a->id, 'subject' => $a->subject->name, 'name' => $a->name, 'date' => $a->held_on->toDateString(),
                'term' => $a->term_id === $term->id ? 'current' : 'previous',
                'pct' => ($m && $m->status === 'scored' && $m->score !== null) ? round($m->score / $a->max_score * 100, 4) : null,
                'status' => $m ? $m->status : 'missing',
            ];
        }

        return new StudentData($att, $results);
    }

    /** Recompute flags for one learner. @return list<Flag> open flags after sync */
    public static function sync(Student $s, ?CarbonImmutable $asOf = null): array
    {
        $configs = RuleConfigs::current();
        $findings = RuleEngine::evaluate($configs, self::load($s, $asOf));
        $keys = [];
        foreach ($findings as $f) {
            $keys[] = $f->rule.'|'.$f->sub.'|'.$f->hash();
            $attrs = [
                'rule_version' => $configs[$f->rule]['version'], 'rule_params' => $configs[$f->rule]['params'],
                'data_points' => $f->points, 'threshold_text' => $f->threshold, 'computed_at' => now(),
            ];
            $existing = Flag::where('student_id', $s->id)->where('rule_key', $f->rule)->where('sub_key', $f->sub)->where('evidence_hash', $f->hash())->first();
            if (! $existing) {
                Flag::create($attrs + ['student_id' => $s->id, 'rule_key' => $f->rule, 'sub_key' => $f->sub, 'evidence_hash' => $f->hash(), 'status' => 'open']);
            } elseif (in_array($existing->status, ['open', 'cleared'], true)) {
                $existing->update($attrs + ['status' => 'open']);
            } // dismissed or case: keep as recorded
        }
        foreach (Flag::where('student_id', $s->id)->where('status', 'open')->get() as $fl) {
            if (! in_array($fl->rule_key.'|'.$fl->sub_key.'|'.$fl->evidence_hash, $keys, true)) {
                $fl->update(['status' => 'cleared']);
            }
        }

        return Flag::where('student_id', $s->id)->where('status', 'open')->get()->all();
    }

    public static function syncClass(int $classId, ?CarbonImmutable $asOf = null): void
    {
        $ids = Enrolment::where('school_class_id', $classId)->pluck('student_id');
        foreach (Student::whereIn('id', $ids)->where('status', 'active')->get() as $s) {
            self::sync($s, $asOf);
        }
    }

    public static function syncSchool(?CarbonImmutable $asOf = null): void
    {
        foreach (Student::where('status', 'active')->get() as $s) {
            self::sync($s, $asOf);
        }
    }

    public static function dismiss(Flag $f, User $by, string $reason, ?string $detail): void
    {
        $reason = trim($reason);
        $full = $reason === 'Other' ? trim((string) $detail) : $reason;
        if ($reason === '' || ($reason === 'Other' && mb_strlen($full) < 5)) {
            throw new \InvalidArgumentException('A reason is required (Other needs at least 5 characters).');
        }
        $f->update(['status' => 'dismissed', 'dismissed_by' => $by->id, 'dismissed_reason' => $full, 'dismissed_at' => now()]);
        AccessLogger::record($by, $f->student, 'flag.dismissed', $f->rule_key);
    }
}
