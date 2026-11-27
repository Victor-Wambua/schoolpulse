<?php

namespace App\Http\Controllers;

use App\Models\RuleConfig;
use App\Models\Student;
use App\Services\Rules\FlagService;
use App\Services\Rules\RuleConfigs;
use App\Services\Rules\RuleEngine;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RuleController extends Controller
{
    public const LABELS = [
        'window' => 'Window (register days)', 'count' => 'Flag at this many', 'pct' => 'Flag if attendance is below (%)', 'min_days' => 'Needs at least this many register days',
        'drop' => 'Flag if drop is at least (percentage points)', 'cut' => 'Cut-off (%)', 'delta' => 'Flag if change is at least (percentage points)', 'min_results' => 'Needs at least this many results in each term',
    ];

    public const DESC = [
        'R1' => 'Counts unexcused absences among the last N register days.',
        'R2' => 'Share of register days this term where the learner was present or late (excused absences count as absent here).',
        'R3' => 'Latest result in a subject compared with that subject\'s average in the previous term.',
        'R4' => 'Submitted assessments this term with no mark (absent or missing). Excused absences are not counted.',
        'R5' => 'Two consecutive results in the same subject below the cut-off.',
        'R6' => 'Overall average (mean of subject averages) this term compared with the previous term, in either direction.',
    ];

    public function index(Request $r, ?array $preview = null)
    {
        $cfg = RuleConfigs::current();

        return view('staff.rules', ['cfg' => $cfg, 'defaults' => config('schoolpulse.rule_defaults'), 'labels' => self::LABELS, 'desc' => self::DESC,
            'history' => RuleConfig::orderBy('rule_key')->orderByDesc('version')->get()->groupBy('rule_key'), 'preview' => $preview, 'canEdit' => $r->user()->isRole('head', 'deputy')]);
    }

    public function update(Request $r)
    {
        abort_unless($r->user()->isRole('head', 'deputy'), 403);
        $d = $r->validate(['rule' => ['required', 'in:'.implode(',', array_keys(RuleEngine::RANGES))], 'params' => ['required', 'array'], 'enabled' => ['nullable', 'boolean']]);
        if ($r->input('action') === 'preview') {
            return $this->index($r, $this->preview($d['rule'], $d['params']));
        }
        RuleConfigs::update($r->user(), $d['rule'], $d['params'], (bool) ($d['enabled'] ?? false));
        FlagService::syncSchool();

        return redirect()->route('rules.index')->with('status', 'Rule '.$d['rule'].' saved as a new version and logged. Suggestions were recalculated.');
    }

    /** Dry run: how many learners would this rule suggest, without saving anything. @return array{rule:string,count:int,total:int} */
    private function preview(string $key, array $params): array
    {
        $clean = [];
        foreach (RuleEngine::RANGES[$key] as $p => [$min, $max]) {
            $v = $params[$p] ?? null;
            if (! is_numeric($v) || (int) $v != $v || $v < $min || $v > $max) {
                throw ValidationException::withMessages(["params.$p" => "Enter a whole number from $min to $max."]);
            }
            $clean[$p] = (int) $v;
        }
        $n = 0;
        $total = 0;
        foreach (Student::where('status', 'active')->get() as $s) {
            $total++;
            if (RuleEngine::evaluate([$key => ['params' => $clean, 'enabled' => true]], FlagService::load($s))) {
                $n++;
            }
        }

        return ['rule' => $key, 'count' => $n, 'total' => $total];
    }
}
