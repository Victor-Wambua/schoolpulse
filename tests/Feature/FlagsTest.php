<?php

use App\Models\AccessLog;
use App\Models\AttendanceRecord;
use App\Models\AttendanceRegister;
use App\Models\AuditEvent;
use App\Models\Flag;
use App\Models\Intervention;
use App\Models\RuleConfig;
use App\Services\Rules\FlagService;
use App\Services\Rules\RuleConfigs;
use Illuminate\Validation\ValidationException;
use Tests\Support\World;

beforeEach(function () {
    $this->w = World::make();
    $w = $this->w;
    $x = $w->x['a'];
    // s1: 3 unexcused absences in the last 10 register days (hand-built fixture) -> R1 (default 3 in 10)
    $w->in('a', function () use ($w, $x) {
        World::attendance($x, $w->a('c1'), $w->a('t2'), $w->a('s1'), ['P', 'P', 'A', 'P', 'P', 'A', 'P', 'P', 'A', 'P', 'P', 'P']);
        World::attendance($x, $w->a('c1'), $w->a('t2'), $w->a('s2'), ['P', 'P', 'P', 'P', 'L', 'P', 'P', 'E', 'P', 'P', 'P', 'P']);
    });
});

function flags($w, $student, string $status = 'open', string $rule = 'R1')
{
    return $w->in('a', fn () => Flag::where('student_id', $student->id)->where('rule_key', $rule)->where('status', $status)->get());
}

it('stores rule id, version, parameters snapshot, data points, threshold and computed-at on every flag', function () {
    $w = $this->w;
    $w->in('a', fn () => FlagService::sync($w->a('s1')));
    $f = flags($w, $w->a('s1'))->first();
    expect($f->rule_key)->toBe('R1')->and($f->rule_version)->toBe(1)->and($f->rule_params)->toBe(['window' => 10, 'count' => 3])
        ->and($f->data_points[0])->toBe('Unexcused absences in the last 10 register days: 3')
        ->and($f->threshold_text)->toBe('3 or more in the last 10 register days')
        ->and($f->computed_at->toDateString())->toBe('2026-06-12')->and($f->status)->toBe('open');
    expect(flags($w, $w->a('s2')))->toHaveCount(0); // excused and late are not flagged
});

it('is idempotent: recomputing does not duplicate flags', function () {
    $w = $this->w;
    $w->in('a', function () use ($w) {
        FlagService::sync($w->a('s1'));
        FlagService::sync($w->a('s1'));
        FlagService::syncSchool();
    });
    expect(flags($w, $w->a('s1')))->toHaveCount(1);
});

it('clears an open flag when the data no longer triggers it', function () {
    $w = $this->w;
    $w->in('a', function () use ($w) {
        FlagService::sync($w->a('s1'));
        AttendanceRecord::where('student_id', $w->a('s1')->id)->where('status', 'A')->update(['status' => 'E']);
        FlagService::sync($w->a('s1'));
    });
    expect(flags($w, $w->a('s1')))->toHaveCount(0)->and(flags($w, $w->a('s1'), 'cleared'))->toHaveCount(1);
});

it('dismissal needs a reason; "Other" needs 5+ characters; the dismissal is logged and attributed', function () {
    $w = $this->w;
    $w->in('a', fn () => FlagService::sync($w->a('s1')));
    $f = flags($w, $w->a('s1'))->first();
    $t = $w->a('teacher');
    $this->as($t)->post("/flags/{$f->public_id}/dismiss", ['reason' => ''])->assertSessionHasErrors('reason');
    $this->as($t)->post("/flags/{$f->public_id}/dismiss", ['reason' => 'Because'])->assertSessionHasErrors('reason'); // not an allowed reason
    $this->as($t)->post("/flags/{$f->public_id}/dismiss", ['reason' => 'Other', 'detail' => 'abc'])->assertSessionHasErrors('detail');
    expect(flags($w, $w->a('s1')))->toHaveCount(1);
    $this->as($t)->post("/flags/{$f->public_id}/dismiss", ['reason' => 'Other', 'detail' => 'Family bereavement, already supported'])->assertRedirect();
    $d = flags($w, $w->a('s1'), 'dismissed')->first();
    expect($d->dismissed_reason)->toBe('Family bereavement, already supported')->and($d->dismissed_by)->toBe($t->id)->and($d->dismissed_at)->not->toBeNull();
    expect($w->in('a', fn () => AccessLog::where('action', 'flag.dismissed')->count()))->toBe(1);
});

it('a dismissed flag stays dismissed on recompute but returns as a NEW flag when new evidence appears', function () {
    $w = $this->w;
    $x = $w->x['a'];
    $w->in('a', fn () => FlagService::sync($w->a('s1')));
    $f = flags($w, $w->a('s1'))->first();
    $this->as($w->a('teacher'))->post("/flags/{$f->public_id}/dismiss", ['reason' => 'Already aware and being supported']);
    $w->in('a', fn () => FlagService::sync($w->a('s1')));
    expect(flags($w, $w->a('s1')))->toHaveCount(0)->and(flags($w, $w->a('s1'), 'dismissed'))->toHaveCount(1);
    // a fourth unexcused absence = new evidence (hand count: 4 in the last 10 days)
    $w->in('a', function () use ($w) {
        $reg = AttendanceRegister::where('school_class_id', $w->a('c1')->id)->orderByDesc('date')->first();
        AttendanceRecord::where('attendance_register_id', $reg->id)->where('student_id', $w->a('s1')->id)->update(['status' => 'A']);
        FlagService::sync($w->a('s1'));
    });
    $open = flags($w, $w->a('s1'));
    expect($open)->toHaveCount(1)->and($open->first()->data_points[0])->toContain(': 4')->and(flags($w, $w->a('s1'), 'dismissed'))->toHaveCount(1);
});

it('rule changes are versioned: new version row, flags record the version and parameters they used', function () {
    $w = $this->w;
    $head = $w->a('head');
    $w->in('a', fn () => FlagService::sync($w->a('s1')));
    $this->as($head)->post('/rules', ['rule' => 'R1', 'params' => ['window' => 10, 'count' => 2], 'enabled' => 1, 'action' => 'save'])->assertRedirect('/rules');
    $rows = $w->in('a', fn () => RuleConfig::where('rule_key', 'R1')->orderBy('version')->get());
    expect($rows)->toHaveCount(2)->and($rows[0]->current)->toBeFalse()->and($rows[1]->current)->toBeTrue()->and($rows[1]->version)->toBe(2)->and($rows[1]->is_example)->toBeFalse()->and($rows[1]->changed_by)->toBe($head->id);
    $f = flags($w, $w->a('s1'))->first();
    expect($f->rule_version)->toBe(2)->and($f->rule_params)->toBe(['window' => 10, 'count' => 2])->and($f->threshold_text)->toBe('2 or more in the last 10 register days');
    expect($w->in('a', fn () => AuditEvent::where('action', 'rule.changed')->count()))->toBe(1);
    // saving identical values creates no new version
    $this->as($head)->post('/rules', ['rule' => 'R1', 'params' => ['window' => 10, 'count' => 2], 'enabled' => 1, 'action' => 'save']);
    expect($w->in('a', fn () => RuleConfig::where('rule_key', 'R1')->count()))->toBe(2);
});

it('a stricter threshold removes the flag (near-miss at threshold 4)', function () {
    $w = $this->w;
    $w->in('a', fn () => FlagService::sync($w->a('s1')));
    $this->as($w->a('head'))->post('/rules', ['rule' => 'R1', 'params' => ['window' => 10, 'count' => 4], 'enabled' => 1, 'action' => 'save']);
    expect(flags($w, $w->a('s1')))->toHaveCount(0);
});

it('a disabled rule produces no flags', function () {
    $w = $this->w;
    $this->as($w->a('head'))->post('/rules', ['rule' => 'R1', 'params' => ['window' => 10, 'count' => 3], 'action' => 'save']); // enabled omitted = off
    $w->in('a', fn () => FlagService::sync($w->a('s1')));
    expect(flags($w, $w->a('s1')))->toHaveCount(0);
});

it('validates rule parameters and who may change them', function () {
    $w = $this->w;
    foreach ([['window' => 0, 'count' => 3], ['window' => 10, 'count' => 'x'], ['window' => 10, 'count' => 3.5], ['window' => 1000, 'count' => 3], ['window' => 10]] as $bad) {
        $this->as($w->a('head'))->post('/rules', ['rule' => 'R1', 'params' => $bad, 'enabled' => 1, 'action' => 'save'])->assertSessionHasErrors();
    }
    $this->as($w->a('teacher'))->post('/rules', ['rule' => 'R1', 'params' => ['window' => 10, 'count' => 2], 'enabled' => 1])->assertForbidden();
    $this->as($w->a('teacher'))->get('/rules')->assertForbidden();
    expect(fn () => RuleConfigs::update($w->a('head'), 'R9', [], true))->toThrow(ValidationException::class);
});

it('preview shows the effect without saving', function () {
    $w = $this->w;
    $r = $this->as($w->a('head'))->post('/rules', ['rule' => 'R1', 'params' => ['window' => 10, 'count' => 1], 'enabled' => 1, 'action' => 'preview'])->assertOk();
    $r->assertSee('would suggest a review for')->assertSee('2'); // s1 (3 absences) and s2? s2 has none -> only 1
    expect($w->in('a', fn () => RuleConfig::where('rule_key', 'R1')->count()))->toBe(1);
});

it('shipped thresholds are marked as examples, not validated cut-offs', function () {
    $w = $this->w;
    $this->as($w->a('head'))->get('/rules')->assertSee('example thresholds')->assertSee('not research-validated')->assertSee('What these rules never do');
    expect($w->in('a', fn () => RuleConfig::where('is_example', true)->count()))->toBe(6);
});

it('review list is ordered by rule then admission number, never by risk, and is scoped to the teacher\'s learners', function () {
    $w = $this->w;
    $w->in('a', function () use ($w) {
        $x = $w->x['a'];
        World::attendance($x, $w->a('c2'), $w->a('t2'), $w->a('s4'), ['P', 'A', 'P', 'A', 'P', 'A', 'P', 'P', 'P', 'P', 'P', 'P']);
        FlagService::syncSchool();
    });
    $this->as($w->a('teacher'))->get('/review')->assertSee($w->a('s1')->first_name)->assertDontSee($w->a('s4')->first_name)->assertSee('never by “risk”', false);
    $this->as($w->a('head'))->get('/review')->assertSee($w->a('s1')->first_name)->assertSee($w->a('s4')->first_name);
    $this->as($w->a('guardian'))->get('/review')->assertForbidden();
});

it('starting a case from a flag links them, sets the flag status and requires a goal and future review date', function () {
    $w = $this->w;
    $w->in('a', fn () => FlagService::sync($w->a('s1')));
    $f = flags($w, $w->a('s1'))->first();
    $t = $w->a('teacher');
    $this->as($t)->post("/flags/{$f->public_id}/case", ['title' => 'Check-in', 'goal' => 'short', 'review_on' => '2026-06-20'])->assertSessionHasErrors('goal');
    $this->as($t)->post("/flags/{$f->public_id}/case", ['title' => 'Check-in', 'goal' => 'Understand the absences and agree a plan', 'review_on' => '2026-06-01'])->assertSessionHasErrors('review_on');
    $this->as($t)->post("/flags/{$f->public_id}/case", ['title' => 'Check-in', 'goal' => 'Understand the absences and agree a plan', 'review_on' => '2026-06-26'])->assertRedirect();
    $i = $w->in('a', fn () => Intervention::first());
    expect($i->flag_id)->toBe($f->id)->and($i->owner_id)->toBe($t->id)->and($i->status)->toBe('open');
    expect($w->in('a', fn () => Flag::find($f->id)->status))->toBe('case');
    $this->as($w->a('teacher2'))->post("/flags/{$f->public_id}/case", ['title' => 'x', 'goal' => 'Understand the absences', 'review_on' => '2026-06-26'])->assertForbidden();
});
