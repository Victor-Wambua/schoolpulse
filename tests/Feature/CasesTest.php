<?php

use App\Models\AccessLog;
use App\Models\Intervention;
use App\Models\InterventionAction;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\World;

beforeEach(function () {
    $this->w = World::make();
    $w = $this->w;
    $this->case = $w->in('a', fn () => Intervention::create(['student_id' => $w->a('s1')->id, 'title' => 'Check-in', 'goal' => 'Understand what is going on', 'owner_id' => $w->a('teacher')->id, 'opened_by' => $w->a('teacher')->id, 'review_on' => '2026-06-20']));
});

it('opens a case from the learner page with owner = creator, an initial timeline entry, and logs it', function () {
    $w = $this->w;
    $this->as($w->a('teacher'))->post('/students/'.$w->a('s2')->public_id.'/cases', ['title' => 'Reading help', 'goal' => 'Weekly reading practice with a buddy', 'review_on' => '2026-06-30'])->assertRedirect();
    $c = $w->in('a', fn () => Intervention::where('title', 'Reading help')->first());
    expect($c->owner_id)->toBe($w->a('teacher')->id)->and($w->in('a', fn () => InterventionAction::where('intervention_id', $c->id)->count()))->toBe(1);
    expect($w->in('a', fn () => AccessLog::where('action', 'case.opened')->count()))->toBe(1);
});

it('only staff who can see the learner can open or view a case', function () {
    $w = $this->w;
    $this->as($w->a('teacher2'))->get('/cases/'.$this->case->public_id)->assertForbidden();
    expect($w->in('a', fn () => AccessLog::where('action', 'case.denied')->where('denied', true)->count()))->toBe(1);
    $this->as($w->a('teacher2'))->post('/students/'.$w->a('s1')->public_id.'/cases', ['title' => 'x', 'goal' => 'A goal that is long enough', 'review_on' => '2026-06-30'])->assertForbidden();
    foreach (['teacher', 'head', 'deputy', 'counsellor'] as $who) {
        $this->as($w->a($who))->get('/cases/'.$this->case->public_id)->assertOk();
    }
    foreach (['guardian', 'admin', 'auditor'] as $who) {
        $this->as($w->a($who))->get('/cases/'.$this->case->public_id)->assertForbidden();
    }
});

it('records actions on the timeline, changes owner and review date with a trail', function () {
    $w = $this->w;
    $t = $w->a('teacher');
    $this->as($t)->post('/cases/'.$this->case->public_id.'/actions', ['body' => 'Spoke with learner after class'])->assertRedirect();
    $this->as($t)->post('/cases/'.$this->case->public_id.'/actions', ['body' => 'x'])->assertSessionHasErrors('body');
    $this->as($t)->patch('/cases/'.$this->case->public_id, ['owner_id' => $w->a('counsellor')->id, 'review_on' => '2026-07-01'])->assertRedirect();
    $c = $w->in('a', fn () => Intervention::find($this->case->id));
    expect($c->owner_id)->toBe($w->a('counsellor')->id)->and($c->review_on->toDateString())->toBe('2026-07-01');
    $kinds = $w->in('a', fn () => InterventionAction::where('intervention_id', $c->id)->pluck('kind')->all());
    expect($kinds)->toContain('action', 'owner_change');
    $this->as($t)->patch('/cases/'.$this->case->public_id, ['owner_id' => $w->b('teacher')->id, 'review_on' => '2026-07-01'])->assertNotFound(); // cannot assign to another school's user
    $this->as($t)->patch('/cases/'.$this->case->public_id, ['owner_id' => $w->a('guardian')->id, 'review_on' => '2026-07-01'])->assertNotFound();
});

it('closing needs an outcome and a reason of at least 15 characters; closed cases are read-only', function () {
    $w = $this->w;
    $t = $w->a('teacher');
    $url = '/cases/'.$this->case->public_id;
    $this->as($t)->post("$url/close", ['outcome' => 'improved', 'closure_reason' => 'too short'])->assertSessionHasErrors('closure_reason');
    $this->as($t)->post("$url/close", ['outcome' => 'bogus', 'closure_reason' => 'Attendance is back to normal levels'])->assertSessionHasErrors('outcome');
    $this->as($t)->post("$url/close", ['outcome' => 'improved', 'closure_reason' => 'Attendance is back to normal levels'])->assertRedirect($url);
    $c = $w->in('a', fn () => Intervention::find($this->case->id));
    expect($c->status)->toBe('closed')->and($c->outcome)->toBe('improved')->and($c->closure_reason)->toBe('Attendance is back to normal levels')->and($c->closed_at)->not->toBeNull();
    $this->as($t)->get($url)->assertOk()->assertSee('Attendance is back to normal levels')->assertSee('Closed');
    $this->as($t)->post("$url/actions", ['body' => 'cannot add to closed'])->assertStatus(409);
    $this->as($t)->post("$url/close", ['outcome' => 'improved', 'closure_reason' => 'Attendance is back to normal levels'])->assertStatus(409);
    $this->as($t)->get('/cases?tab=closed')->assertSee('Check-in');
});

it('flags overdue reviews and sends one reminder per day with no learner details', function () {
    $w = $this->w;
    $w->in('a', fn () => Intervention::whereKey($this->case->id)->update(['review_on' => '2026-06-05']));
    $this->as($w->a('teacher'))->get('/cases')->assertSee('Review overdue');
    Artisan::call('schoolpulse:remind-overdue');
    Artisan::call('schoolpulse:remind-overdue'); // same day: no duplicate
    $notes = User::find($w->a('teacher')->id)->notifications;
    expect($notes)->toHaveCount(1);
    $data = json_encode($notes->first()->data);
    expect($data)->not->toContain($w->a('s1')->first_name)->not->toContain($w->a('s1')->admission_no)->not->toContain('Check-in');
    $this->as($w->a('teacher'))->get('/today')->assertSee('A support case review is overdue.');
    $this->travel(1)->days();
    Artisan::call('schoolpulse:remind-overdue');
    expect(User::find($w->a('teacher')->id)->notifications()->count())->toBe(2);
});

it('closed cases are not reminded', function () {
    $w = $this->w;
    $w->in('a', fn () => Intervention::whereKey($this->case->id)->update(['review_on' => '2026-06-05', 'status' => 'closed']));
    Artisan::call('schoolpulse:remind-overdue');
    expect(User::find($w->a('teacher')->id)->notifications()->count())->toBe(0);
});

it('a learner outside the teacher\'s classes does not appear in their case list', function () {
    $w = $this->w;
    $this->as($w->a('teacher2'))->get('/cases')->assertDontSee('Check-in');
    $this->as($w->a('counsellor'))->get('/cases')->assertSee('Check-in');
});
