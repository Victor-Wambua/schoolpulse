<?php

namespace App\Services\Ai;

use App\Models\Assessment;
use App\Models\Flag;
use App\Models\Intervention;
use App\Models\Mark;
use App\Models\Student;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\GradingScheme;
use App\Services\SchoolContext;
use App\Services\StudentAccess;

/**
 * Deterministic, template-based summariser. Same data in = same text out. Lists every data point it used.
 * It never ranks, labels or recommends sanctions; flags are described as "may need support" prompts for the teacher.
 */
final class DraftGenerator
{
    /** @return array{body:string,sources:list<string>,facts:array<string,mixed>} */
    public static function facts(Student $s, User $by): array
    {
        $term = SchoolContext::term();
        $prev = $term ? SchoolContext::previousTerm($term) : null;
        $att = AttendanceService::summary($s->id, $term?->id);
        $allowed = StudentAccess::markSubjectIds($by, $s);
        $bands = GradingScheme::current()->bands;
        $subjects = [];
        $marks = Mark::where('student_id', $s->id)->where('status', 'scored')->get();
        $assessments = Assessment::with('subject')->whereIn('id', $marks->pluck('assessment_id'))->whereNotNull('submitted_at')->get()->keyBy('id');
        foreach ($marks as $m) {
            $a = $assessments->get($m->assessment_id);
            if (! $a || ($allowed !== null && ! in_array($a->subject_id, $allowed, true))) {
                continue;
            }
            $key = $a->term_id === $term?->id ? 'cur' : ($a->term_id === $prev?->id ? 'prev' : null);
            if ($key) {
                $subjects[$a->subject->name][$key][] = $m->score / $a->max_score * 100;
            }
        }
        ksort($subjects);
        $rows = [];
        foreach ($subjects as $name => $x) {
            $cur = isset($x['cur']) ? round(array_sum($x['cur']) / count($x['cur']), 1) : null;
            $pv = isset($x['prev']) ? round(array_sum($x['prev']) / count($x['prev']), 1) : null;
            $rows[$name] = ['cur' => $cur, 'prev' => $pv, 'n_cur' => count($x['cur'] ?? []), 'n_prev' => count($x['prev'] ?? []),
                'band' => $cur !== null ? GradingScheme::bandFor($bands, $cur)['label'] : null];
        }
        $flags = Flag::where('student_id', $s->id)->where('status', 'open')->orderBy('rule_key')->get();
        $cases = Intervention::where('student_id', $s->id)->where('status', 'open')->get();

        return compact('term', 'prev', 'att', 'rows', 'flags', 'cases');
    }

    /** @return array{body:string,sources:list<string>} */
    public static function teacherSummary(Student $s, User $by): array
    {
        $f = self::facts($s, $by);
        $lines = ['Draft for teacher review. Not a conclusion about the learner.', ''];
        $sources = [];
        $att = $f['att'];
        if ($att['days'] > 0) {
            $lines[] = "Attendance this term ({$f['term']->name}): present {$att['P']}, late {$att['L']}, absent unexcused {$att['A']}, absent excused {$att['E']} over {$att['days']} register days (present or late: {$att['rate']}%).";
            $sources[] = "Class registers, {$f['term']->name}: {$att['days']} days";
        } else {
            $lines[] = 'No attendance has been recorded this term yet.';
        }
        $nres = 0;
        foreach ($f['rows'] as $name => $r) {
            if ($r['cur'] === null) {
                continue;
            }
            $nres += $r['n_cur'];
            $txt = "{$name}: current term average {$r['cur']}% ({$r['band']}), from {$r['n_cur']} result(s)";
            if ($r['prev'] !== null) {
                $d = round($r['cur'] - $r['prev'], 1);
                $txt .= "; previous term {$r['prev']}% (".($d >= 0 ? '+' : '').$d.' points)';
            }
            $lines[] = $txt.'.';
        }
        if ($nres) {
            $sources[] = "Recorded assessment results: {$nres} this term";
        }
        if ($f['flags']->count()) {
            $lines[] = '';
            $lines[] = 'The school\'s rules suggest a teacher may want to look at:';
            foreach ($f['flags'] as $fl) {
                $lines[] = "- Rule {$fl->rule_key} (version {$fl->rule_version}): ".implode(' ', $fl->data_points);
                $sources[] = "Rule {$fl->rule_key} v{$fl->rule_version}, computed ".$fl->computed_at->format('Y-m-d H:i');
            }
        }
        if ($f['cases']->count()) {
            $lines[] = '';
            $lines[] = 'Open support cases: '.$f['cases']->count().'.';
            $sources[] = 'Intervention records';
        }
        $lines[] = '';
        $lines[] = 'Possible next step for the teacher to consider: a short conversation with the learner and, if appropriate, the guardian. Please add context only you know.';

        return ['body' => OutputGuard::assertClean(implode("\n", $lines)), 'sources' => array_values(array_unique($sources))];
    }

    /** @return array{body:string,sources:list<string>} */
    public static function guardianMessage(Student $s, User $by, string $locale = 'en'): array
    {
        $f = self::facts($s, $by);
        $att = $f['att'];
        $sources = [];
        $lines = [__('guardian.draft_banner', [], $locale), '', __('guardian.draft_greeting', [], $locale)];
        if ($att['days'] > 0) {
            $lines[] = __('guardian.draft_att', ['absent' => $att['A'] + $att['E'], 'late' => $att['L'], 'days' => $att['days']], $locale);
            $sources[] = "Class registers, {$f['term']->name}: {$att['days']} days";
        }
        $lines[] = __('guardian.draft_invite', [], $locale);

        return ['body' => OutputGuard::assertClean(implode("\n", $lines)), 'sources' => $sources];
    }
}
