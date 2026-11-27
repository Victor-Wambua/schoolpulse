<?php

use App\Services\GradingScheme;
use Illuminate\Validation\ValidationException;

$example = [
    ['label' => 'Band 4', 'min' => 75, 'weight' => 4], ['label' => 'Band 3', 'min' => 50, 'weight' => 3],
    ['label' => 'Band 2', 'min' => 30, 'weight' => 2], ['label' => 'Band 1', 'min' => 0, 'weight' => 1],
];

it('maps percentages to bands at the boundaries', function () use ($example) {
    foreach ([[100, 'Band 4'], [75, 'Band 4'], [74.9, 'Band 3'], [50, 'Band 3'], [49.9, 'Band 2'], [30, 'Band 2'], [29.9, 'Band 1'], [0, 'Band 1']] as [$p, $l]) {
        expect(GradingScheme::bandFor($example, $p)['label'])->toBe($l);
    }
});

it('is fully configurable: a different scheme (8 levels, other labels) maps differently', function () {
    $eight = [];
    foreach ([['Exceeding 1', 90, 8], ['Exceeding 2', 75, 7], ['Meeting 1', 58, 6], ['Meeting 2', 41, 5], ['Approaching 1', 31, 4], ['Approaching 2', 21, 3], ['Below 1', 11, 2], ['Below 2', 0, 1]] as [$l, $m, $w]) {
        $eight[] = ['label' => $l, 'min' => $m, 'weight' => $w];
    }
    $clean = GradingScheme::validate($eight);
    expect($clean)->toHaveCount(8)->and($clean[0]['label'])->toBe('Exceeding 1')
        ->and(GradingScheme::bandFor($clean, 60)['label'])->toBe('Meeting 1')
        ->and(GradingScheme::bandFor($clean, 20.9)['label'])->toBe('Below 1')
        ->and(GradingScheme::bandFor($clean, 20.9)['weight'])->toBe(2.0);
});

it('sorts unordered input and keeps weights', function () use ($example) {
    $clean = GradingScheme::validate(array_reverse($example));
    expect(array_column($clean, 'min'))->toBe([75.0, 50.0, 30.0, 0.0])->and(array_column($clean, 'weight'))->toBe([4.0, 3.0, 2.0, 1.0]);
});

it('rejects overlapping (duplicate lower bound), missing zero band, bad numbers and bad labels', function () use ($example) {
    $bad = [
        'overlap' => [['label' => 'A', 'min' => 50, 'weight' => 1], ['label' => 'B', 'min' => 50, 'weight' => 2], ['label' => 'C', 'min' => 0, 'weight' => 0]],
        'no zero' => [['label' => 'A', 'min' => 50, 'weight' => 1], ['label' => 'B', 'min' => 20, 'weight' => 2]],
        'range' => [['label' => 'A', 'min' => 120, 'weight' => 1], ['label' => 'B', 'min' => 0, 'weight' => 2]],
        'label' => [['label' => '', 'min' => 50, 'weight' => 1], ['label' => 'B', 'min' => 0, 'weight' => 2]],
        'weight' => [['label' => 'A', 'min' => 50, 'weight' => 'x'], ['label' => 'B', 'min' => 0, 'weight' => 2]],
        'single' => [['label' => 'A', 'min' => 0, 'weight' => 1]],
    ];
    foreach ($bad as $name => $b) {
        expect(fn () => GradingScheme::validate($b))->toThrow(ValidationException::class, '', "case: $name");
    }
});

it('ships an example scheme that is labelled as not official', function () {
    $cfg = require __DIR__.'/../../config/schoolpulse.php';
    expect($cfg['example_scheme']['name'])->toContain('verify against official KNEC/KICD documents before use');
});
