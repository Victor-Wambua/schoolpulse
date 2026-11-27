<?php

namespace App\Services\Rules;

/**
 * Transparent, deterministic "may need support" rules. Pure functions of (params, data).
 * Thresholds shipped in config are EXAMPLES, not research-validated. Output is a prompt for a human, never a score or rank.
 */
final class RuleEngine
{
    public const RANGES = [ // per-parameter validation ranges [min, max]
        'R1' => ['window' => [3, 60], 'count' => [1, 60]],
        'R2' => ['pct' => [1, 100], 'min_days' => [1, 100]],
        'R3' => ['drop' => [1, 100]],
        'R4' => ['count' => [1, 50]],
        'R5' => ['cut' => [1, 100]],
        'R6' => ['delta' => [1, 100], 'min_results' => [1, 20]],
    ];

    /** @param array<string,array{params:array<string,int>,enabled?:bool}> $configs keyed by rule key @return list<Finding> */
    public static function evaluate(array $configs, StudentData $d): array
    {
        $out = [];
        foreach (['R1', 'R2', 'R3', 'R4', 'R5', 'R6'] as $k) {
            $c = $configs[$k] ?? null;
            if (! $c || ($c['enabled'] ?? true) === false) {
                continue;
            }
            foreach (self::{'rule'.$k}($c['params'], $d) as $f) {
                $out[] = $f;
            }
        }

        return $out;
    }

    public static function fmt(float $x): string
    {
        $s = number_format($x, 1, '.', '');

        return str_ends_with($s, '.0') ? substr($s, 0, -2) : $s;
    }

    /** @return list<Finding> */
    private static function ruleR1(array $p, StudentData $d): array
    {
        $win = array_slice($d->attendance, -$p['window']);
        $abs = array_values(array_filter($win, fn ($r) => $r['status'] === 'A'));
        if (count($abs) < $p['count']) {
            return [];
        }

        return [new Finding('R1', '', [
            'Unexcused absences in the last '.count($win).' register days: '.count($abs),
            'Dates: '.implode(', ', array_map(fn ($r) => $r['date'], $abs)),
        ], $p['count'].' or more in the last '.$p['window'].' register days', 'n='.count($abs))];
    }

    /** @return list<Finding> */
    private static function ruleR2(array $p, StudentData $d): array
    {
        $n = count($d->attendance);
        if ($n === 0 || $n < $p['min_days']) {
            return [];
        }
        $present = count(array_filter($d->attendance, fn ($r) => in_array($r['status'], ['P', 'L'], true)));
        $rate = $present / $n * 100;
        if ($rate >= $p['pct']) {
            return [];
        }

        return [new Finding('R2', '', [
            "Attendance this term: {$present} of {$n} register days present or late = ".self::fmt(round($rate, 1)).'% (excused absences count as absent here)',
        ], 'below '.$p['pct'].'% (needs at least '.$p['min_days'].' register days)', 'b='.(int) (floor($rate / 5) * 5))];
    }

    /** @return array<string,list<array<string,mixed>>> */
    private static function scoredBySubject(StudentData $d, string $term): array
    {
        $by = [];
        foreach ($d->results as $r) {
            if ($r['term'] === $term && $r['status'] === 'scored' && $r['pct'] !== null) {
                $by[$r['subject']][] = $r;
            }
        }

        return $by;
    }

    private static function mean(array $xs): float
    {
        return array_sum($xs) / count($xs);
    }

    /** @return list<Finding> */
    private static function ruleR3(array $p, StudentData $d): array
    {
        $cur = self::scoredBySubject($d, 'current');
        $prev = self::scoredBySubject($d, 'previous');
        $out = [];
        ksort($cur);
        foreach ($cur as $subject => $rs) {
            if (! isset($prev[$subject])) {
                continue;
            }
            $avg = self::mean(array_column($prev[$subject], 'pct'));
            $last = end($rs);
            $drop = round($avg - $last['pct'], 1);
            if ($drop >= $p['drop']) {
                $out[] = new Finding('R3', $subject, [
                    "{$subject}: previous-term average ".self::fmt(round($avg, 1)).'% (from '.count($prev[$subject]).' results)',
                    "{$subject}: latest result ".self::fmt(round($last['pct'], 1)).'% ('.$last['name'].', '.$last['date'].')',
                    'Drop: '.self::fmt($drop).' percentage points',
                ], 'drop of '.$p['drop'].' or more percentage points', 'a='.$last['id']);
            }
        }

        return $out;
    }

    /** @return list<Finding> */
    private static function ruleR4(array $p, StudentData $d): array
    {
        $missed = array_values(array_filter($d->results, fn ($r) => $r['term'] === 'current' && in_array($r['status'], ['absent', 'missing'], true)));
        if (count($missed) < $p['count']) {
            return [];
        }

        return [new Finding('R4', '', [
            'No mark recorded (absent or missing) for '.count($missed).' assessments: '.implode('; ', array_map(fn ($r) => $r['name'].' ('.$r['date'].')', $missed)),
            'Assessments marked as excused absence are not counted',
        ], $p['count'].' or more missed this term', 'n='.count($missed))];
    }

    /** @return list<Finding> */
    private static function ruleR5(array $p, StudentData $d): array
    {
        $out = [];
        $cur = self::scoredBySubject($d, 'current');
        ksort($cur);
        foreach ($cur as $subject => $rs) {
            if (count($rs) < 2) {
                continue;
            }
            $l2 = array_slice($rs, -2);
            if ($l2[0]['pct'] < $p['cut'] && $l2[1]['pct'] < $p['cut']) {
                $out[] = new Finding('R5', $subject, [
                    "{$subject}: last two results ".self::fmt(round($l2[0]['pct'], 1)).'% ('.$l2[0]['name'].') and '.self::fmt(round($l2[1]['pct'], 1)).'% ('.$l2[1]['name'].')',
                ], 'two results in a row below '.$p['cut'].'%', 'a='.$l2[0]['id'].','.$l2[1]['id']);
            }
        }

        return $out;
    }

    /** @return list<Finding> */
    private static function ruleR6(array $p, StudentData $d): array
    {
        $cur = self::scoredBySubject($d, 'current');
        $prev = self::scoredBySubject($d, 'previous');
        $nc = array_sum(array_map('count', $cur));
        $np = array_sum(array_map('count', $prev));
        if ($nc < $p['min_results'] || $np < $p['min_results']) {
            return [];
        }
        $ov = fn (array $by) => self::mean(array_map(fn ($rs) => self::mean(array_column($rs, 'pct')), $by));
        $c = $ov($cur);
        $pr = $ov($prev);
        $delta = round($c - $pr, 1);
        if (abs($delta) < $p['delta']) {
            return [];
        }

        return [new Finding('R6', '', [
            'Previous-term overall average (mean of subject averages): '.self::fmt(round($pr, 1)).'% from '.$np.' results',
            'Current-term overall average: '.self::fmt(round($c, 1)).'% from '.$nc.' results',
            'Change: '.($delta > 0 ? '+' : '').self::fmt($delta).' percentage points ('.($delta > 0 ? 'up' : 'down').'); flagged for a teacher to look at, in either direction',
        ], 'change of '.$p['delta'].' or more percentage points', ($delta > 0 ? 'u' : 'd').(int) (floor(abs($delta) / 5) * 5))];
    }
}
