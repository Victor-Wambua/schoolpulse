<?php

use App\Services\Rules\Finding;
use App\Services\Rules\RuleEngine;
use App\Services\Rules\StudentData;
use Carbon\CarbonImmutable;

/** Golden tests: every expected value below was computed by hand from the fixture, not copied from program output. */
function att(array $codes, string $end = '2026-06-12'): array
{
    $d = CarbonImmutable::parse($end);
    $days = [];
    while (count($days) < count($codes)) {
        if (! $d->isWeekend()) {
            array_unshift($days, $d->toDateString());
        }
        $d = $d->subDay();
    }

    return array_map(fn ($date, $c) => ['date' => $date, 'status' => $c], $days, $codes);
}

function res(int $id, string $subject, string $term, ?float $pct, string $status = 'scored', ?string $date = null): array
{
    return ['id' => $id, 'subject' => $subject, 'name' => "$subject #$id", 'date' => $date ?? '2026-05-'.str_pad((string) (($id % 28) + 1), 2, '0', STR_PAD_LEFT), 'term' => $term, 'pct' => $pct, 'status' => $status];
}

function run(string $rule, array $params, StudentData $d): array
{
    return RuleEngine::evaluate([$rule => ['params' => $params, 'enabled' => true]], $d);
}

// ---- R1 repeated unexcused absence --------------------------------------------------------
// 12 days: P P A P P A P P A P P P  -> absences on day 3, 6, 9. Last 10 days = days 3..12 contains all 3.
$r1 = ['window' => 10, 'count' => 3];
$pattern = ['P', 'P', 'A', 'P', 'P', 'A', 'P', 'P', 'A', 'P', 'P', 'P'];

it('R1 triggers at exactly the threshold and explains with data', function () use ($r1, $pattern) {
    $f = run('R1', $r1, new StudentData(att($pattern)));
    expect($f)->toHaveCount(1);
    expect($f[0]->points[0])->toBe('Unexcused absences in the last 10 register days: 3');
    expect($f[0]->threshold)->toBe('3 or more in the last 10 register days');
});

it('R1 near-miss: a smaller window drops the oldest absence (day 3 is outside last 9 days)', function () use ($pattern) {
    expect(run('R1', ['window' => 9, 'count' => 3], new StudentData(att($pattern))))->toBe([]);
});

it('R1 near-miss: threshold of 4 is not met by 3', function () use ($pattern) {
    expect(run('R1', ['window' => 10, 'count' => 4], new StudentData(att($pattern))))->toBe([]);
});

it('R1 does not count excused absences or lates', function () use ($r1) {
    $codes = ['P', 'P', 'E', 'P', 'P', 'L', 'P', 'P', 'A', 'P', 'P', 'P']; // only 1 unexcused
    expect(run('R1', $r1, new StudentData(att($codes))))->toBe([]);
});

it('R1 evidence changes with the number of absences (so a dismissal does not hide new evidence)', function () use ($r1, $pattern) {
    $a = run('R1', $r1, new StudentData(att($pattern)))[0];
    $more = ['A', 'P', 'A', 'P', 'P', 'A', 'P', 'P', 'A', 'P', 'P', 'A'];
    $b = run('R1', $r1, new StudentData(att($more)))[0];
    expect($a->hash())->not->toBe($b->hash());
});

// ---- R2 low attendance ----------------------------------------------------------------------
// 20 days: 16 P, 1 L, 2 A, 1 E -> present or late = 17 -> 17/20 = 85%
it('R2 triggers below the threshold with the exact fraction', function () {
    $codes = array_merge(array_fill(0, 16, 'P'), ['L', 'A', 'A', 'E']);
    $f = run('R2', ['pct' => 90, 'min_days' => 10], new StudentData(att($codes)));
    expect($f)->toHaveCount(1)->and($f[0]->points[0])->toContain('17 of 20')->toContain('85%');
});

it('R2 near-miss: exactly 90% is not below 90%', function () { // 18 of 20
    $codes = array_merge(array_fill(0, 17, 'P'), ['L', 'A', 'A']);
    expect(run('R2', ['pct' => 90, 'min_days' => 10], new StudentData(att($codes))))->toBe([]);
});

it('R2 stays silent below the minimum number of register days', function () {
    expect(run('R2', ['pct' => 90, 'min_days' => 10], new StudentData(att(['A', 'A', 'P', 'A', 'P', 'P', 'A', 'A', 'P']))))->toBe([]); // 9 days
});

// ---- R3 falling marks -----------------------------------------------------------------------
// previous term Mathematics: 80, 60 -> average 70
$prevMaths = [res(1, 'Mathematics', 'previous', 80), res(2, 'Mathematics', 'previous', 60)];

it('R3 triggers when the latest result is 20+ points under the previous-term average (70 - 49 = 21)', function () use ($prevMaths) {
    $d = new StudentData([], array_merge($prevMaths, [res(3, 'Mathematics', 'current', 65, 'scored', '2026-05-04'), res(4, 'Mathematics', 'current', 49, 'scored', '2026-05-18')]));
    $f = run('R3', ['drop' => 20], $d);
    expect($f)->toHaveCount(1)->and($f[0]->sub)->toBe('Mathematics')
        ->and($f[0]->points)->toBe(['Mathematics: previous-term average 70% (from 2 results)', 'Mathematics: latest result 49% (Mathematics #4, 2026-05-18)', 'Drop: 21 percentage points']);
});

it('R3 near-miss: a drop of 19 does not trigger', function () use ($prevMaths) {
    $d = new StudentData([], array_merge($prevMaths, [res(4, 'Mathematics', 'current', 51)]));
    expect(run('R3', ['drop' => 20], $d))->toBe([]);
});

it('R3 uses the latest result only: an early low result followed by recovery does not trigger', function () use ($prevMaths) {
    $d = new StudentData([], array_merge($prevMaths, [res(3, 'Mathematics', 'current', 40, 'scored', '2026-05-04'), res(4, 'Mathematics', 'current', 70, 'scored', '2026-05-18')]));
    expect(run('R3', ['drop' => 20], $d))->toBe([]);
});

it('R3 needs previous-term data in that subject', function () {
    expect(run('R3', ['drop' => 20], new StudentData([], [res(4, 'Mathematics', 'current', 10)])))->toBe([]);
});

// ---- R4 missed assessments ------------------------------------------------------------------
it('R4 counts absent and missing but not excused (2 missed of 4)', function () {
    $d = new StudentData([], [res(1, 'Mathematics', 'current', null, 'absent'), res(2, 'English', 'current', null, 'missing'), res(3, 'English', 'current', 50), res(4, 'English', 'current', null, 'excused')]);
    $f = run('R4', ['count' => 2], $d);
    expect($f)->toHaveCount(1)->and($f[0]->points[0])->toContain('2 assessments');
});

it('R4 near-miss: one missed plus one excused is only 1', function () {
    $d = new StudentData([], [res(1, 'Mathematics', 'current', null, 'absent'), res(4, 'English', 'current', null, 'excused')]);
    expect(run('R4', ['count' => 2], $d))->toBe([]);
});

it('R4 ignores previous-term misses', function () {
    $d = new StudentData([], [res(1, 'Mathematics', 'previous', null, 'absent'), res(2, 'English', 'previous', null, 'missing')]);
    expect(run('R4', ['count' => 2], $d))->toBe([]);
});

// ---- R5 repeated low results ----------------------------------------------------------------
it('R5 triggers on two consecutive results below the cut-off (34 and 30 vs 35)', function () {
    $d = new StudentData([], [res(1, 'Mathematics', 'current', 40, 'scored', '2026-05-04'), res(2, 'Mathematics', 'current', 34, 'scored', '2026-05-11'), res(3, 'Mathematics', 'current', 30, 'scored', '2026-05-18')]);
    $f = run('R5', ['cut' => 35], $d);
    expect($f)->toHaveCount(1)->and($f[0]->points[0])->toContain('34%')->toContain('30%');
});

it('R5 near-miss: 35 is not below 35', function () {
    $d = new StudentData([], [res(1, 'Mathematics', 'current', 34, 'scored', '2026-05-04'), res(2, 'Mathematics', 'current', 35, 'scored', '2026-05-11')]);
    expect(run('R5', ['cut' => 35], $d))->toBe([]);
});

it('R5 needs two results', function () {
    expect(run('R5', ['cut' => 35], new StudentData([], [res(1, 'Mathematics', 'current', 5)])))->toBe([]);
});

// ---- R6 change in overall average -----------------------------------------------------------
// previous: Maths 60, 80 (avg 70); English 50 -> overall mean(70, 50) = 60
$prev6 = [res(1, 'Mathematics', 'previous', 60), res(2, 'Mathematics', 'previous', 80), res(3, 'English', 'previous', 50)];

it('R6 triggers on a fall of 20 (current: Maths 40, 50 -> 45; English 35; overall 40; 40 - 60 = -20)', function () use ($prev6) {
    $d = new StudentData([], array_merge($prev6, [res(4, 'Mathematics', 'current', 40), res(5, 'Mathematics', 'current', 50), res(6, 'English', 'current', 35)]));
    $f = run('R6', ['delta' => 15, 'min_results' => 3], $d);
    expect($f)->toHaveCount(1)->and($f[0]->points[2])->toContain('-20')->toContain('down');
});

it('R6 near-miss: a fall of 14.5 does not trigger (Maths 52, 50 -> 51; English 40; overall 45.5)', function () use ($prev6) {
    $d = new StudentData([], array_merge($prev6, [res(4, 'Mathematics', 'current', 52), res(5, 'Mathematics', 'current', 50), res(6, 'English', 'current', 40)]));
    expect(run('R6', ['delta' => 15, 'min_results' => 3], $d))->toBe([]);
});

it('R6 also flags a large rise for teacher review (Maths 90, 90; English 80 -> overall 85; +25)', function () use ($prev6) {
    $d = new StudentData([], array_merge($prev6, [res(4, 'Mathematics', 'current', 90), res(5, 'Mathematics', 'current', 90), res(6, 'English', 'current', 80)]));
    $f = run('R6', ['delta' => 15, 'min_results' => 3], $d);
    expect($f)->toHaveCount(1)->and($f[0]->points[2])->toContain('+25')->toContain('up');
});

it('R6 needs enough results in both terms', function () use ($prev6) {
    $d = new StudentData([], array_merge($prev6, [res(4, 'Mathematics', 'current', 10), res(5, 'English', 'current', 10)])); // only 2 current
    expect(run('R6', ['delta' => 15, 'min_results' => 3], $d))->toBe([]);
});

// ---- engine-level ---------------------------------------------------------------------------
it('does not run disabled rules and is deterministic', function () use ($pattern) {
    $d = new StudentData(att($pattern));
    $on = RuleEngine::evaluate(['R1' => ['params' => ['window' => 10, 'count' => 3], 'enabled' => true]], $d);
    $off = RuleEngine::evaluate(['R1' => ['params' => ['window' => 10, 'count' => 3], 'enabled' => false]], $d);
    $again = RuleEngine::evaluate(['R1' => ['params' => ['window' => 10, 'count' => 3], 'enabled' => true]], $d);
    expect($on)->toHaveCount(1)->and($off)->toBe([])->and($again[0]->hash())->toBe($on[0]->hash());
});

it('never outputs a score, rank or label: findings only carry rule, explanation and threshold', function () {
    $f = new Finding('R1', '', ['x'], 't', 'e');
    expect(array_keys(get_object_vars($f)))->toBe(['rule', 'sub', 'points', 'threshold', 'evidence']);
});

it('declares valid ranges for every shipped rule', function () {
    $cfg = require __DIR__.'/../../config/schoolpulse.php';
    foreach ($cfg['rule_defaults'] as $k => $def) {
        foreach ($def['params'] as $p => $v) {
            [$min, $max] = RuleEngine::RANGES[$k][$p];
            expect($v)->toBeGreaterThanOrEqual($min)->toBeLessThanOrEqual($max);
        }
    }
});
