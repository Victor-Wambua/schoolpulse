<?php

use App\Models\Assessment;
use App\Models\AuditEvent;
use App\Models\Flag;
use App\Models\Mark;
use App\Services\MarksService;
use Tests\Support\World;

beforeEach(function () {
    $this->w = World::make();
    $w = $this->w;
    $this->a = $w->in('a', fn () => Assessment::create(['term_id' => $w->a('t2')->id, 'school_class_id' => $w->a('c1')->id, 'subject_id' => $w->a('mat')->id, 'name' => 'Maths CAT', 'max_score' => 40, 'held_on' => '2026-06-01']));
});

function grid($t, $w, $a, array $cells, string $action = 'submit', $who = 'teacher')
{
    return $t->as($w->a($who))->post("/marks/{$a->id}", ['cells' => $cells, 'action' => $action]);
}

it('creates an assessment inside the term, only for allowed subject/class', function () {
    $w = $this->w;
    $base = ['class_id' => $w->a('c1')->id, 'subject_id' => $w->a('mat')->id, 'term_id' => $w->a('t2')->id, 'name' => 'New', 'max_score' => 50, 'held_on' => '2026-06-05'];
    $this->as($w->a('teacher'))->post('/marks', $base)->assertRedirect();
    $this->as($w->a('teacher'))->post('/marks', array_merge($base, ['held_on' => '2026-02-01']))->assertSessionHasErrors('held_on'); // not in Term 2
    $this->as($w->a('teacher'))->post('/marks', array_merge($base, ['max_score' => 0]))->assertSessionHasErrors('max_score');
    $this->as($w->a('subject'))->post('/marks', array_merge($base, ['subject_id' => $w->a('eng')->id]))->assertForbidden();
    $this->as($w->a('teacher2'))->post('/marks', $base)->assertForbidden();
});

it('saves a draft with empty rows without submitting', function () {
    $w = $this->w;
    grid($this, $w, $this->a, [$w->a('s1')->id => '30', $w->a('s2')->id => '', $w->a('s3')->id => ''], 'draft')->assertRedirect();
    expect($w->in('a', fn () => Mark::count()))->toBe(1)->and($w->in('a', fn () => Assessment::find($this->a->id)->submitted_at))->toBeNull();
});

it('blocks submission while any learner row is empty, and saves nothing', function () {
    $w = $this->w;
    grid($this, $w, $this->a, [$w->a('s1')->id => '30', $w->a('s2')->id => '', $w->a('s3')->id => 'ABS'])->assertSessionHasErrors('grid');
    expect($w->in('a', fn () => Mark::count()))->toBe(0)->and($w->in('a', fn () => Assessment::find($this->a->id)->submitted_at))->toBeNull();
});

it('rejects out-of-range, malformed and over-precise marks per row', function () {
    $w = $this->w;
    foreach (['41', '40.1', '-3', 'abc', '3.55', '1e2', '12x'] as $bad) {
        grid($this, $w, $this->a, [$w->a('s1')->id => $bad, $w->a('s2')->id => '10', $w->a('s3')->id => '11'])->assertSessionHas('grid_errors');
        expect($w->in('a', fn () => Mark::count()))->toBe(0, "bad value $bad saved something");
    }
});

it('accepts boundary values 0 and the maximum, ABS, EXC and comma decimals', function () {
    $w = $this->w;
    grid($this, $w, $this->a, [$w->a('s1')->id => '0', $w->a('s2')->id => '40', $w->a('s3')->id => 'abs'])->assertRedirect();
    grid($this, $w, $this->a, [$w->a('s1')->id => '12,5', $w->a('s2')->id => 'EXC', $w->a('s3')->id => '40'], 'submit');
    $m = $w->in('a', fn () => Mark::orderBy('student_id')->get()->keyBy('student_id'));
    expect($m[$w->a('s1')->id]->score)->toBe(12.5)->and($m[$w->a('s2')->id]->status)->toBe('excused')->and($m[$w->a('s3')->id]->score)->toBe(40.0);
});

it('submit sets submitted_at once; later edits are corrections and are audited with old and new values', function () {
    $w = $this->w;
    $all = fn ($a, $b, $c) => [$w->a('s1')->id => $a, $w->a('s2')->id => $b, $w->a('s3')->id => $c];
    grid($this, $w, $this->a, $all('20', '25', '30'));
    $first = $w->in('a', fn () => Assessment::find($this->a->id)->submitted_at);
    expect($first)->not->toBeNull();
    $this->travel(2)->hours();
    grid($this, $w, $this->a, $all('22', '25', '30'));
    expect($w->in('a', fn () => Assessment::find($this->a->id)->submitted_at->equalTo($first)))->toBeTrue();
    $e = $w->in('a', fn () => AuditEvent::where('action', 'marks.corrected')->get());
    expect($e)->toHaveCount(1)->and($e[0]->meta['from'])->toEqual([20, 'scored'])->and($e[0]->meta['to'])->toEqual([22, 'scored']);
});

it('historical marks of earlier terms stay and are listed with their term', function () {
    $w = $this->w;
    $x = $w->x['a'];
    $w->in('a', fn () => World::assessment($x, 'Old', $w->a('mat'), $w->a('c1'), $w->a('t1'), '2026-02-10', 50, [$w->a('s1')->id => 25]));
    $this->as($w->a('teacher'))->get('/marks')->assertSee('Old')->assertSee('Maths CAT');
    $this->as($w->a('teacher'))->get('/students/'.$w->a('s1')->public_id)->assertSee('Term 1')->assertSee('Term 2');
});

it('computes assessment stats (entered, absent, empty, mean %)', function () {
    $w = $this->w;
    grid($this, $w, $this->a, [$w->a('s1')->id => '30', $w->a('s2')->id => '20', $w->a('s3')->id => 'ABS']);
    $s = $w->in('a', fn () => MarksService::stats(Assessment::find($this->a->id)));
    expect($s)->toBe(['entered' => 3, 'absent' => 1, 'empty' => 0, 'mean' => 62.5]); // (30+20)/2 = 25 of 40 = 62.5%
});

it('missed assessments: a submitted assessment with an absent learner raises R4 once two are missed', function () {
    $w = $this->w;
    $x = $w->x['a'];
    $w->in('a', function () use ($w, $x) {
        World::assessment($x, 'E1', $w->a('eng'), $w->a('c1'), $w->a('t2'), '2026-05-05', 30, [$w->a('s1')->id => 'absent', $w->a('s2')->id => 20, $w->a('s3')->id => 20]);
    });
    grid($this, $w, $this->a, [$w->a('s1')->id => 'ABS', $w->a('s2')->id => '30', $w->a('s3')->id => '30']);
    $f = $w->in('a', fn () => Flag::where('student_id', $w->a('s1')->id)->where('rule_key', 'R4')->first());
    expect($f)->not->toBeNull()->and($f->data_points[0])->toContain('2 assessments');
    expect($w->in('a', fn () => Flag::where('student_id', $w->a('s2')->id)->count()))->toBe(0);
});

it('draft (unsubmitted) assessments never feed the rules', function () {
    $w = $this->w;
    grid($this, $w, $this->a, [$w->a('s1')->id => 'ABS', $w->a('s2')->id => '', $w->a('s3')->id => ''], 'draft');
    expect($w->in('a', fn () => Flag::count()))->toBe(0);
});

it('marks grid access is logged and never lists learners of other classes', function () {
    $w = $this->w;
    $this->as($w->a('teacher'))->get("/marks/{$this->a->id}")->assertOk()->assertSee($w->a('s1')->first_name)->assertDontSee($w->a('s4')->first_name);
});

it('never shows ranks anywhere on class or learner marks screens', function () {
    $w = $this->w;
    grid($this, $w, $this->a, [$w->a('s1')->id => '30', $w->a('s2')->id => '20', $w->a('s3')->id => '10']);
    foreach (["/marks/{$this->a->id}", '/students/'.$w->a('s1')->public_id, '/reports/run?type=class&class_id='.$w->a('c1')->id] as $u) {
        $html = strtolower($this->as($w->a('head'))->get($u)->getContent());
        $html = str_replace(['not ranks', 'no ranking', 'never rank', 'does not rank', 'not a ranking'], '', $html); // explicit disclaimers are fine
        expect($html)->not->toContain('rank')->not->toContain('position in class')->not->toContain('top of the class');
    }
});
