<?php

use App\Models\AttendanceRecord;
use App\Models\AttendanceRegister;
use App\Models\AuditEvent;
use App\Models\Message;
use App\Services\AttendanceService;
use Carbon\CarbonImmutable;
use Tests\Support\World;

beforeEach(fn () => $this->w = World::make());

function post_register($t, $w, array $statuses, string $date = '2026-06-12', ?int $class = null)
{
    return $t->as($w->a('teacher'))->post('/attendance', ['class_id' => $class ?? $w->a('c1')->id, 'date' => $date, 'statuses' => $statuses]);
}

it('the class teacher submits a register: records for every enrolled learner, default present', function () {
    $w = $this->w;
    post_register($this, $w, [$w->a('s1')->id => 'A', $w->a('s2')->id => 'L', $w->a('s3')->id => 'P'])->assertRedirect();
    $rec = $w->in('a', fn () => AttendanceRecord::orderBy('student_id')->pluck('status', 'student_id')->all());
    expect($rec)->toBe([$w->a('s1')->id => 'A', $w->a('s2')->id => 'L', $w->a('s3')->id => 'P']);
    expect($w->in('a', fn () => AttendanceRegister::count()))->toBe(1);
});

it('missing learners default to present', function () {
    $w = $this->w;
    post_register($this, $w, [$w->a('s1')->id => 'A']);
    $rec = $w->in('a', fn () => AttendanceRecord::pluck('status', 'student_id')->all());
    expect($rec[$w->a('s2')->id])->toBe('P')->and(count($rec))->toBe(3);
});

it('rejects: other class\'s teacher, future date, weekend, outside any term, unknown learner, bad code', function () {
    $w = $this->w;
    $this->as($w->a('teacher2'))->post('/attendance', ['class_id' => $w->a('c1')->id, 'date' => '2026-06-12', 'statuses' => [$w->a('s1')->id => 'P']])->assertForbidden();
    post_register($this, $w, [$w->a('s1')->id => 'P'], '2026-06-15')->assertSessionHasErrors('date');   // Monday after "today"
    post_register($this, $w, [$w->a('s1')->id => 'P'], '2026-06-13')->assertSessionHasErrors('date');   // Saturday
    post_register($this, $w, [$w->a('s1')->id => 'P'], '2026-04-14')->assertSessionHasErrors('date');   // between terms
    post_register($this, $w, [$w->a('s4')->id => 'P'])->assertSessionHasErrors('statuses');             // learner of another class
    post_register($this, $w, [$w->a('s1')->id => 'Z'])->assertSessionHasErrors('statuses.'.$w->a('s1')->id);
    expect($w->in('a', fn () => AttendanceRecord::count()))->toBe(0);
});

it('a second submission corrects the same register (no duplicates) and is audited', function () {
    $w = $this->w;
    post_register($this, $w, [$w->a('s1')->id => 'A']);
    post_register($this, $w, [$w->a('s1')->id => 'P']);
    expect($w->in('a', fn () => AttendanceRegister::count()))->toBe(1);
    expect($w->in('a', fn () => AttendanceRecord::where('student_id', $w->a('s1')->id)->value('status')))->toBe('P');
    expect($w->in('a', fn () => AuditEvent::where('action', 'attendance.edited')->count()))->toBe(1);
});

it('computes term summaries exactly', function () {
    $w = $this->w;
    $x = $w->x['a'];
    $w->in('a', function () use ($w, $x) {
        World::attendance($x, $w->a('c1'), $w->a('t2'), $w->a('s1'), ['P', 'P', 'L', 'A', 'E', 'P', 'P', 'P', 'P', 'A']);
        $s = AttendanceService::summary($w->a('s1')->id, $w->a('t2')->id);
        expect($s)->toBe(['P' => 6, 'L' => 1, 'A' => 2, 'E' => 1, 'days' => 10, 'rate' => 70.0]);
        expect(AttendanceService::summary($w->a('s2')->id, $w->a('t2')->id)['rate'])->toBeNull();
    });
});

it('the register screen loads quickly and lists only the class', function () {
    $w = $this->w;
    $this->as($w->a('teacher'))->get('/attendance')->assertOk()->assertSee($w->a('s1')->first_name)->assertDontSee($w->a('s4')->first_name)->assertSee('Submit register');
    $this->as($w->a('teacher'))->get('/attendance?class='.$w->a('c2')->id)->assertOk()->assertDontSee($w->a('s4')->first_name); // not their class: falls back to own
});

// ---- guardian notifications (sandbox) -----------------------------------------------------
it('notifies only guardians who agreed, for absent or late only, with no child name or detail', function () {
    $w = $this->w;
    post_register($this, $w, [$w->a('s1')->id => 'A', $w->a('s2')->id => 'A', $w->a('s3')->id => 'P']);
    $m = $w->in('a', fn () => Message::where('kind', 'attendance_notice')->get());
    expect($m)->toHaveCount(1); // guardian of s1 agreed; guardian of s2 did not; s3 present
    $n = $m->first();
    expect($n->guardian_user_id)->toBe($w->a('guardian')->id)->and($n->channel)->toBe('email-sandbox')->and($n->status)->toBe('sent');
    foreach ([$n->body, $n->subject] as $text) {
        expect($text)->not->toContain($w->a('s1')->first_name)->not->toContain($w->a('s1')->admission_no)->not->toContain('absent')->not->toContain('Alpha');
    }
});

it('does not send a second notice the same day, and not for excused or present', function () {
    $w = $this->w;
    post_register($this, $w, [$w->a('s1')->id => 'A']);
    post_register($this, $w, [$w->a('s1')->id => 'A']);
    expect($w->in('a', fn () => Message::where('kind', 'attendance_notice')->count()))->toBe(1);
    $w->in('a', fn () => Message::query()->delete());
    post_register($this, $w, [$w->a('s1')->id => 'E']);
    expect($w->in('a', fn () => Message::count()))->toBe(0);
});

it('SMS is an adapter interface only: with consent the notice is recorded as blocked, nothing is sent', function () {
    $w = $this->w;
    $w->in('a', fn () => \App\Models\GuardianLink::where('user_id', $w->a('guardian')->id)->update(['consent_sms' => true]));
    post_register($this, $w, [$w->a('s1')->id => 'L']);
    $sms = $w->in('a', fn () => Message::where('channel', 'sms-sandbox')->first());
    expect($sms->status)->toBe('blocked')->and($sms->blocked_reason)->toContain('No SMS provider configured');
});

it('notices are written in the guardian\'s language', function () {
    $w = $this->w;
    $w->a('guardian')->forceFill(['locale' => 'sw'])->save();
    post_register($this, $w, [$w->a('s1')->id => 'A']);
    expect($w->in('a', fn () => Message::first()->body))->toContain('SchoolPulse')->toContain('mahudhurio');
});

it('submitting a register recomputes flags (repeated absence appears)', function () {
    $w = $this->w;
    $x = $w->x['a'];
    $w->in('a', fn () => World::attendance($x, $w->a('c1'), $w->a('t2'), $w->a('s1'), ['P', 'A', 'P', 'A', 'P', 'P', 'P', 'P', 'P'], '2026-06-11'));
    post_register($this, $w, [$w->a('s1')->id => 'A']); // third unexcused absence in the last 10 register days
    $f = $w->in('a', fn () => \App\Models\Flag::where('student_id', $w->a('s1')->id)->where('rule_key', 'R1')->first());
    expect($f)->not->toBeNull()->and($f->status)->toBe('open');
});
