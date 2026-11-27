<?php

use App\Providers\AppServiceProvider;
use App\Services\Ai\OutputGuard;
use App\Services\MarksService;
use App\Services\Reports\Csv;

it('parses marks cells', function () {
    expect(MarksService::parse('', 40))->toBe([null, null, null])
        ->and(MarksService::parse('abs', 40))->toBe([null, 'absent', null])
        ->and(MarksService::parse('EXC', 40))->toBe([null, 'excused', null])
        ->and(MarksService::parse('35.5', 40))->toBe([35.5, 'scored', null])
        ->and(MarksService::parse('35,5', 40))->toBe([35.5, 'scored', null])
        ->and(MarksService::parse('40', 40)[0])->toBe(40.0)
        ->and(MarksService::parse('0', 40))->toBe([0.0, 'scored', null]);
    foreach (['40.1', '41', '-1', '1e3', 'abc', '3.55', ' 12 x'] as $bad) {
        expect(MarksService::parse($bad, 40)[2])->not->toBeNull("bad: $bad");
    }
});

it('output guard rejects ranking, labelling and punishment language', function () {
    foreach (['This learner is ranked 3rd', 'Is at risk of dropping out', 'should be suspended', 'the worst in class', 'a failing student', 'we predict failure', 'consider detention'] as $t) {
        expect(OutputGuard::violations($t))->not->toBeEmpty("should reject: $t");
    }
    expect(OutputGuard::violations('Attendance is 91%. Maths average moved from 70% to 62%. A conversation may help.'))->toBeEmpty();
});

it('neutralises spreadsheet formula injection in CSV', function () {
    expect(Csv::cell('=HYPERLINK("x")'))->toBe('"\'=HYPERLINK(""x"")"')
        ->and(Csv::cell('+1+1'))->toBe('"\'+1+1"')
        ->and(Csv::cell('@SUM(A1)'))->toBe('"\'@SUM(A1)"')
        ->and(Csv::cell('-5'))->toBe('"-5"') // plain numbers stay numbers
        ->and(Csv::cell('normal'))->toBe('"normal"');
});

it('go-live gate refuses production start unless every item is confirmed', function () {
    $ok = ['legal_review' => true, 'guardian_consent_process' => 'true', 'dpo_appointed' => '1', 'retention_approved' => true, 'pentest' => true];
    AppServiceProvider::assertGoLiveGate('production', $ok);
    AppServiceProvider::assertGoLiveGate('staging', ['legal_review' => false]); // only production is gated
    foreach (array_keys($ok) as $k) {
        $bad = [$k => false] + $ok;
        expect(fn () => AppServiceProvider::assertGoLiveGate('production', $bad))->toThrow(RuntimeException::class, $k);
    }
    expect(fn () => AppServiceProvider::assertGoLiveGate('production', ['legal_review' => 'false'] + $ok))->toThrow(RuntimeException::class);
});
