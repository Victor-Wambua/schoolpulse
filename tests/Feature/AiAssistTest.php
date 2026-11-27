<?php

use App\Models\AccessLog;
use App\Models\AiDraft;
use App\Models\GuardianLink;
use App\Models\Message;
use App\Models\StudentNote;
use App\Services\Ai\DraftGenerator;
use App\Services\Ai\LlmAdapter;
use App\Services\Ai\LlmDraftGenerator;
use App\Services\Ai\OutputGuard;
use App\Services\Rules\FlagService;
use Tests\Support\World;

beforeEach(function () {
    $this->w = World::make();
    $w = $this->w;
    $x = $w->x['a'];
    $w->in('a', function () use ($w, $x) {
        World::attendance($x, $w->a('c1'), $w->a('t2'), $w->a('s1'), ['P', 'P', 'A', 'P', 'P', 'A', 'P', 'P', 'A', 'P', 'P', 'P']);
        World::assessment($x, 'T1', $w->a('mat'), $w->a('c1'), $w->a('t1'), '2026-02-10', 50, [$w->a('s1')->id => 40]);
        World::assessment($x, 'T2', $w->a('mat'), $w->a('c1'), $w->a('t2'), '2026-06-01', 50, [$w->a('s1')->id => 25]);
        FlagService::sync($w->a('s1'));
    });
});

function gen($t, $w, string $kind, $who = 'teacher')
{
    return $t->as($w->a($who))->post('/students/'.$w->a('s1')->public_id.'/drafts', ['kind' => $kind]);
}

it('the teacher summary is deterministic, lists every source and states the facts with hand-checked numbers', function () {
    $w = $this->w;
    $a = $w->in('a', fn () => DraftGenerator::teacherSummary($w->a('s1'), $w->a('teacher')));
    $b = $w->in('a', fn () => DraftGenerator::teacherSummary($w->a('s1'), $w->a('teacher')));
    expect($a)->toBe($b);
    // attendance: 12 days, 9 present => 75%; Maths T2 25/50 = 50%, T1 40/50 = 80% => -30
    expect($a['body'])->toContain('Draft for teacher review')->toContain('present 9, late 0, absent unexcused 3, absent excused 0 over 12 register days (present or late: 75%)')
        ->toContain('Mathematics: current term average 50% (Band 3), from 1 result(s); previous term 80% (-30 points)')
        ->toContain('Rule R1 (version 1)')->toContain('may want to look at');
    expect($a['sources'])->toContain('Class registers, Term 2: 12 days')->toContain('Recorded assessment results: 1 this term');
    expect(collect($a['sources'])->contains(fn ($s) => str_starts_with($s, 'Rule R1 v1')))->toBeTrue();
});

it('never ranks, labels or recommends sanctions', function () {
    $w = $this->w;
    $a = $w->in('a', fn () => DraftGenerator::teacherSummary($w->a('s1'), $w->a('teacher')));
    expect(OutputGuard::violations($a['body']))->toBeEmpty();
    $g = $w->in('a', fn () => DraftGenerator::guardianMessage($w->a('s1'), $w->a('teacher')));
    expect(OutputGuard::violations($g['body']))->toBeEmpty()->and($g['body'])->not->toContain('R1')->not->toContain('rule');
});

it('creating a draft stores it as a draft with sources, logs it, and does NOT create a note or message', function () {
    $w = $this->w;
    gen($this, $w, 'teacher_summary')->assertRedirect();
    $d = $w->in('a', fn () => AiDraft::first());
    expect($d->status)->toBe('draft')->and($d->generator)->toBe('deterministic')->and($d->sources)->not->toBeEmpty()->and($d->user_id)->toBe($w->a('teacher')->id);
    expect($w->in('a', fn () => StudentNote::count() + Message::count()))->toBe(0);
    expect($w->in('a', fn () => AccessLog::where('action', 'ai_draft.generated:teacher_summary')->count()))->toBe(1);
    $this->as($w->a('teacher'))->get('/drafts/'.$d->public_id)->assertOk()->assertSee('Draft for teacher review')->assertSee('Sources used')->assertSee('Class registers');
});

it('only the author with access can open, accept or discard a draft; accepting saves it as the teacher\'s own note', function () {
    $w = $this->w;
    gen($this, $w, 'teacher_summary');
    $d = $w->in('a', fn () => AiDraft::first());
    $this->as($w->a('head'))->get('/drafts/'.$d->public_id)->assertForbidden();
    $this->as($w->a('teacher2'))->post('/drafts/'.$d->public_id.'/accept', ['body' => 'Edited text of at least ten characters'])->assertForbidden();
    $this->as($w->a('teacher'))->post('/drafts/'.$d->public_id.'/accept', ['body' => 'Edited by the teacher: attendance dipped; will talk to the family.'])->assertRedirect();
    $n = $w->in('a', fn () => StudentNote::first());
    expect($n->body)->toContain('Edited by the teacher')->and($n->author_id)->toBe($w->a('teacher')->id)->and($w->in('a', fn () => AiDraft::first()->status))->toBe('accepted');
    $this->as($w->a('teacher'))->post('/drafts/'.$d->public_id.'/accept', ['body' => 'Again, ten or more characters'])->assertForbidden(); // cannot accept twice
});

it('the accept step refuses text that ranks or sanctions, even if the teacher typed it', function () {
    $w = $this->w;
    gen($this, $w, 'teacher_summary');
    $d = $w->in('a', fn () => AiDraft::first());
    $this->as($w->a('teacher'))->post('/drafts/'.$d->public_id.'/accept', ['body' => 'This learner is the worst in the class and should be suspended'])->assertSessionHasErrors('body');
    expect($w->in('a', fn () => StudentNote::count()))->toBe(0);
});

it('a guardian message draft is NEVER auto-sent: accepting creates an unsent draft; sending is a separate approval', function () {
    $w = $this->w;
    gen($this, $w, 'guardian_message');
    $d = $w->in('a', fn () => AiDraft::first());
    $this->as($w->a('teacher'))->post('/drafts/'.$d->public_id.'/accept', ['body' => "Dear parent,\nWe would like to talk about attendance. Please reply to arrange a time."])->assertRedirect('/today');
    $m = $w->in('a', fn () => Message::where('kind', 'ai_draft')->first());
    expect($m->status)->toBe('draft')->and($m->sent_at)->toBeNull()->and($m->approved_by)->toBeNull();
    $this->as($w->a('teacher'))->get('/today')->assertSee('Approve &amp; send', false);
    $this->as($w->a('guardian'))->get('/family/messages')->assertDontSee('talk about attendance'); // drafts are invisible to guardians
    $this->as($w->a('teacher2'))->post("/messages/{$m->id}/send")->assertForbidden();
    $this->as($w->a('teacher'))->post("/messages/{$m->id}/send")->assertRedirect('/today');
    $m = $w->in('a', fn () => Message::find($m->id));
    expect($m->status)->toBe('sent')->and($m->approved_by)->toBe($w->a('teacher')->id)->and($m->sent_at)->not->toBeNull();
    $this->as($w->a('guardian'))->get('/family/messages')->assertSee('talk about attendance');
});

it('sending is blocked when the guardian has not agreed to messages', function () {
    $w = $this->w;
    $w->in('a', fn () => GuardianLink::where('user_id', $w->a('guardian')->id)->update(['consent_notify' => false]));
    gen($this, $w, 'guardian_message');
    $d = $w->in('a', fn () => AiDraft::first());
    $this->as($w->a('teacher'))->post('/drafts/'.$d->public_id.'/accept', ['body' => 'Dear parent, we would like to talk. Please reply.']);
    $m = $w->in('a', fn () => Message::where('kind', 'ai_draft')->first());
    $this->as($w->a('teacher'))->post("/messages/{$m->id}/send")->assertRedirect('/today')->assertSessionHas('warning');
    $m = $w->in('a', fn () => Message::find($m->id));
    expect($m->status)->toBe('blocked')->and($m->blocked_reason)->toContain('not agreed')->and($m->sent_at)->toBeNull();
});

it('the Swahili guardian draft is marked as a draft for review and passes the guard', function () {
    $w = $this->w;
    $w->a('teacher')->forceFill(['locale' => 'sw'])->save();
    $g = $w->in('a', fn () => DraftGenerator::guardianMessage($w->a('s1'), $w->a('teacher'), 'sw'));
    expect($g['body'])->toContain('Rasimu kwa ukaguzi wa mwalimu')->and(OutputGuard::violations($g['body']))->toBeEmpty();
});

// ---- optional LLM adapter: default off, de-identified prompt, guarded output ------------------
class FakeLlm implements LlmAdapter
{
    public static array $prompts = [];

    public static string $reply = 'Attendance and Mathematics results changed this term; a conversation may help.';

    public function complete(string $prompt): string
    {
        self::$prompts[] = $prompt;

        return self::$reply;
    }
}

it('the LLM path is off by default and never called', function () {
    $w = $this->w;
    FakeLlm::$prompts = [];
    expect(LlmDraftGenerator::enabled())->toBeFalse()->and(config('schoolpulse.llm.enabled'))->toBeFalse()->and(config('schoolpulse.llm.adapter'))->toBeNull();
    expect(fn () => $w->in('a', fn () => LlmDraftGenerator::generate($w->a('s1'), $w->a('teacher'))))->toThrow(DomainException::class);
    $this->as($w->a('teacher'))->post('/students/'.$w->a('s1')->public_id.'/drafts', ['kind' => 'teacher_summary', 'llm' => 1])->assertRedirect();
    expect(FakeLlm::$prompts)->toBe([])->and($w->in('a', fn () => AiDraft::first()->generator))->toBe('deterministic'); // request cannot switch it on
});

it('when explicitly enabled the prompt is de-identified and output is still guarded', function () {
    $w = $this->w;
    config(['schoolpulse.llm.enabled' => true, 'schoolpulse.llm.adapter' => FakeLlm::class]);
    FakeLlm::$prompts = [];
    $out = $w->in('a', fn () => LlmDraftGenerator::generate($w->a('s1'), $w->a('teacher')));
    $prompt = FakeLlm::$prompts[0];
    expect($prompt)->toContain('Learner A')->toContain('Mathematics')
        ->not->toContain($w->a('s1')->first_name)->not->toContain($w->a('s1')->last_name)->not->toContain($w->a('s1')->admission_no)
        ->not->toContain('Alpha')->not->toContain($w->a('guardian')->email)->not->toContain('2026-');
    expect($out['body'])->toContain('Draft for teacher review (language-model generated)');
    FakeLlm::$reply = 'This learner is ranked last and should be suspended.';
    expect(fn () => $w->in('a', fn () => LlmDraftGenerator::generate($w->a('s1'), $w->a('teacher'))))->toThrow(DomainException::class, 'output guard');
    FakeLlm::$reply = 'ok';
});
