<?php

use App\Models\AccessLog;
use App\Models\BreakGlassGrant;
use App\Models\Flag;
use App\Models\GuardianLink;
use App\Models\Intervention;
use App\Models\StudentNote;
use App\Services\Rules\FlagService;
use App\Services\StudentAccess;
use Tests\Support\World;

beforeEach(fn () => $this->w = World::make());

it('applies the object-level matrix on the learner page (s1 is in Grade 8 East)', function () {
    $w = $this->w;
    $s1 = $w->a('s1');
    $expect = [
        'teacher' => 200,    // class teacher of 8E
        'subject' => 200,    // teaches Mathematics in 8E (partial view)
        'head' => 200, 'deputy' => 200, 'counsellor' => 200,
        'teacher2' => 403,   // class teacher of 8W only
        'admin' => 403,      // school admin / DPO: no learner records by default
        'auditor' => 403,    // read-only auditor: logs and aggregates only
        'guardian' => 403,   // guardians use the family portal, not the staff record
        'guardian2' => 403,
    ];
    foreach ($expect as $who => $code) {
        $this->as($w->a($who))->get('/students/'.$s1->public_id)->assertStatus($code);
    }
});

it('a teacher sees only own classes in the learner list and search', function () {
    $w = $this->w;
    $r = $this->as($w->a('teacher'))->get('/students');
    $r->assertSee('SA1')->assertSee($w->a('s1')->first_name)->assertDontSee($w->a('s4')->first_name);
    $this->as($w->a('teacher'))->get('/students?q='.$w->a('s4')->first_name)->assertDontSee($w->a('s4')->admission_no);
    $this->as($w->a('head'))->get('/students')->assertSee($w->a('s4')->first_name);
});

it('a subject teacher sees marks for their own subject only', function () {
    $w = $this->w;
    $x = $w->x['a'];
    $w->in('a', function () use ($w, $x) {
        World::assessment($x, 'Maths T', $w->a('mat'), $w->a('c1'), $w->a('t2'), '2026-06-01', 40, [$w->a('s1')->id => 36]);
        World::assessment($x, 'English T', $w->a('eng'), $w->a('c1'), $w->a('t2'), '2026-06-02', 40, [$w->a('s1')->id => 12]);
    });
    $sub = $this->as($w->a('subject'))->get('/students/'.$w->a('s1')->public_id)->assertOk();
    $sub->assertSee('Mathematics')->assertDontSee('English')->assertSee('subjects you teach only');
    $cls = $this->as($w->a('teacher'))->get('/students/'.$w->a('s1')->public_id)->assertOk();
    $cls->assertSee('Mathematics')->assertSee('English');
});

it('subject teachers can enter marks only for their subject and class; class teachers for all subjects of their class', function () {
    $w = $this->w;
    $x = $w->x['a'];
    [$mat, $eng, $c1ID] = $w->in('a', fn () => [
        World::assessment($x, 'M', $w->a('mat'), $w->a('c1'), $w->a('t2'), '2026-06-01', 40, [], false),
        World::assessment($x, 'E', $w->a('eng'), $w->a('c1'), $w->a('t2'), '2026-06-01', 40, [], false), 0,
    ]);
    $this->as($w->a('subject'))->get("/marks/{$mat->id}")->assertOk();
    $this->as($w->a('subject'))->get("/marks/{$eng->id}")->assertForbidden();
    $this->as($w->a('teacher'))->get("/marks/{$eng->id}")->assertOk();
    $this->as($w->a('teacher2'))->get("/marks/{$mat->id}")->assertForbidden();
    $this->as($w->a('counsellor'))->get("/marks/{$mat->id}")->assertForbidden();
    $this->as($w->a('subject'))->post("/marks/{$eng->id}", ['cells' => [$w->a('s1')->id => '10'], 'action' => 'draft'])->assertForbidden();
});

it('logs denied attempts on another class\'s learner', function () {
    $w = $this->w;
    $this->as($w->a('teacher2'))->get('/students/'.$w->a('s1')->public_id)->assertForbidden();
    $log = $w->in('a', fn () => AccessLog::where('action', 'student.denied')->first());
    expect($log)->not->toBeNull()->and($log->denied)->toBeTrue()->and($log->user_id)->toBe($w->a('teacher2')->id)->and($log->unusual)->toBeTrue();
});

it('denied page does not reveal the learner\'s name', function () {
    $w = $this->w;
    $this->as($w->a('teacher2'))->get('/students/'.$w->a('s1')->public_id)->assertForbidden()->assertDontSee($w->a('s1')->first_name)->assertDontSee($w->a('s1')->admission_no);
});

it('break-glass: needs a real reason, is time limited, logged, and opens the record', function () {
    $w = $this->w;
    $t = $w->a('teacher2');
    $url = '/students/'.$w->a('s1')->public_id;
    $this->as($t)->post($url.'/break-glass', ['scope' => 'record', 'reason' => 'short'])->assertSessionHasErrors('reason');
    $this->as($t)->get($url)->assertForbidden();
    $this->as($t)->post($url.'/break-glass', ['scope' => 'record', 'reason' => 'Safeguarding concern raised in the corridor, consulting the record'])->assertRedirect($url);
    $this->as($t)->get($url)->assertOk();
    $log = $w->in('a', fn () => AccessLog::where('break_glass', true)->orderByDesc('id')->get());
    expect($log->pluck('action')->all())->toContain('break_glass.record', 'student.viewed');
    expect($log->firstWhere('action', 'break_glass.record')->reason)->toContain('Safeguarding concern');
    $this->travel(config('schoolpulse.break_glass_minutes') + 1)->minutes();
    $this->as($t)->get($url)->assertForbidden();
});

it('break-glass for the record is only for teachers; guardians, admin and auditors cannot use it', function () {
    $w = $this->w;
    foreach (['guardian', 'admin', 'auditor', 'counsellor'] as $who) {
        $this->as($w->a($who))->post('/students/'.$w->a('s1')->public_id.'/break-glass', ['scope' => 'record', 'reason' => 'I would like to see this record please'])->assertForbidden();
    }
});

it('restricted (safeguarding) notes: author, counsellor and DPO directly; others only via logged break-glass', function () {
    $w = $this->w;
    $s1 = $w->a('s1');
    $w->in('a', fn () => StudentNote::create(['student_id' => $s1->id, 'author_id' => $w->a('counsellor')->id, 'kind' => 'safeguarding', 'body' => 'SENSITIVE-TEXT-XYZ', 'restricted' => true]));
    $url = '/students/'.$s1->public_id;
    $this->as($w->a('counsellor'))->get($url)->assertSee('SENSITIVE-TEXT-XYZ');
    foreach (['teacher', 'head', 'deputy', 'subject'] as $who) {
        $this->as($w->a($who))->get($url)->assertDontSee('SENSITIVE-TEXT-XYZ')->assertSee('Restricted note');
    }
    expect(StudentAccess::canSeeRestrictedNotes($w->a('admin'), $s1))->toBeTrue(); // DPO
    $h = $w->a('head');
    $this->as($h)->post($url.'/break-glass', ['scope' => 'notes', 'reason' => 'Preparing a guardian meeting with the counsellor'])->assertRedirect();
    $this->as($h)->get($url)->assertSee('SENSITIVE-TEXT-XYZ');
    $row = $w->in('a', fn () => AccessLog::where('action', 'note.restricted_viewed')->where('user_id', $h->id)->first());
    expect($row)->not->toBeNull()->and($row->break_glass)->toBeTrue();
    expect($w->in('a', fn () => BreakGlassGrant::where('scope', 'notes')->count()))->toBe(1);
});

it('a restricted note keeps its author access even without a role grant', function () {
    $w = $this->w;
    $s1 = $w->a('s1');
    $n = $w->in('a', fn () => StudentNote::create(['student_id' => $s1->id, 'author_id' => $w->a('teacher')->id, 'kind' => 'observation', 'body' => 'my private observation', 'restricted' => true]));
    $this->as($w->a('teacher'))->get('/students/'.$s1->public_id)->assertSee('my private observation');
    $this->as($w->a('deputy'))->get('/students/'.$s1->public_id)->assertDontSee('my private observation');
});

it('safeguarding notes are always restricted even if the box is unticked', function () {
    $w = $this->w;
    $this->as($w->a('teacher'))->post('/students/'.$w->a('s1')->public_id.'/notes', ['kind' => 'safeguarding', 'body' => 'a sensitive concern noted'])->assertRedirect();
    expect($w->in('a', fn () => StudentNote::first()->restricted))->toBeTrue();
});

it('teachers cannot write notes about learners outside their classes', function () {
    $w = $this->w;
    $this->as($w->a('teacher2'))->post('/students/'.$w->a('s1')->public_id.'/notes', ['kind' => 'observation', 'body' => 'should not be allowed'])->assertForbidden();
});

// ---- guardian ↔ child links -----------------------------------------------------------------
it('a guardian sees only their own verified child; another child is 404, even by guessing the id', function () {
    $w = $this->w;
    $g = $w->a('guardian');
    $this->as($g)->get('/family/home')->assertOk()->assertSee($w->a('s1')->first_name);
    $this->as($g)->get('/family/home?child='.$w->a('s2')->public_id)->assertNotFound();
    $this->as($g)->get('/family/progress?child='.$w->a('s2')->public_id)->assertNotFound();
    $this->as($g)->get('/family/permissions?child='.$w->a('s2')->public_id)->assertNotFound();
    $this->as($g)->post('/family/permissions?child='.$w->a('s2')->public_id, ['consent_plan' => 1])->assertNotFound();
    $this->as($g)->post('/family/requests?child='.$w->a('s2')->public_id, ['type' => 'export'])->assertNotFound();
    $this->as($g)->post('/family/messages?child='.$w->a('s2')->public_id, ['body' => 'hello there school'])->assertNotFound();
    $this->as($w->a('guardian2'))->get('/family/home')->assertSee($w->a('s2')->first_name)->assertDontSee($w->a('s1')->first_name);
});

it('an unverified link shows nothing', function () {
    $w = $this->w;
    $w->in('a', fn () => GuardianLink::where('user_id', $w->a('guardian')->id)->update(['verified_at' => null]));
    $this->as($w->a('guardian'))->get('/family/home')->assertForbidden();
});

it('a guardian cannot reach any staff page', function () {
    $w = $this->w;
    foreach (['/today', '/students', '/students/'.$w->a('s1')->public_id, '/review', '/cases', '/attendance', '/marks', '/reports', '/privacy/log', '/dashboard', '/rules', '/setup', '/import', '/users', '/requests', '/retention'] as $url) {
        $this->as($w->a('guardian'))->get($url)->assertForbidden();
    }
});

it('a staff member cannot use the guardian portal', function () {
    $w = $this->w;
    foreach (['teacher', 'head', 'admin'] as $who) {
        $this->as($w->a($who))->get('/family/home')->assertForbidden();
    }
});

it('guardian pages never show rule flags, rule ids or other children\'s data', function () {
    $w = $this->w;
    $x = $w->x['a'];
    $w->in('a', function () use ($w, $x) {
        World::attendance($x, $w->a('c1'), $w->a('t2'), $w->a('s1'), ['P', 'A', 'A', 'A', 'P', 'P', 'P', 'P', 'P', 'P', 'P', 'P']);
        FlagService::sync($w->a('s1'));
    });
    expect($w->in('a', fn () => Flag::where('student_id', $w->a('s1')->id)->count()))->toBeGreaterThan(0);
    foreach (['home', 'progress', 'plan', 'messages', 'permissions'] as $p) {
        $this->as($w->a('guardian'))->get("/family/$p")->assertOk()->assertDontSee('May need support')->assertDontSee('R1')->assertDontSee('rule')->assertDontSee($w->a('s2')->first_name);
    }
});

it('results and plans are shown only with the guardian\'s consent', function () {
    $w = $this->w;
    $x = $w->x['a'];
    $w->in('a', fn () => World::assessment($x, 'M', $w->a('mat'), $w->a('c1'), $w->a('t2'), '2026-06-01', 40, [$w->a('s1')->id => 36]));
    $this->as($w->a('guardian'))->get('/family/progress')->assertSee('Mathematics');
    $w->in('a', fn () => GuardianLink::where('user_id', $w->a('guardian')->id)->update(['consent_results' => false]));
    $this->as($w->a('guardian'))->get('/family/progress')->assertDontSee('Mathematics')->assertSee('chosen not to see results');
    $w->in('a', function () use ($w) {
        Intervention::create(['student_id' => $w->a('s1')->id, 'title' => 'Plan for X', 'goal' => 'A shared goal text here', 'owner_id' => $w->a('teacher')->id, 'opened_by' => $w->a('teacher')->id, 'review_on' => '2026-07-01', 'share_with_guardian' => true]);
    });
    $this->as($w->a('guardian'))->get('/family/plan')->assertSee('Plan for X');
    $w->in('a', fn () => GuardianLink::where('user_id', $w->a('guardian')->id)->update(['consent_plan' => false]));
    $this->as($w->a('guardian'))->get('/family/plan')->assertDontSee('Plan for X');
});

it('guardian views are access-logged with the guardian role', function () {
    $w = $this->w;
    $this->as($w->a('guardian'))->get('/family/home');
    $l = $w->in('a', fn () => AccessLog::where('user_role', 'guardian')->first());
    expect($l)->not->toBeNull()->and($l->student_id)->toBe($w->a('s1')->id);
});

it('Kiswahili text is flagged as a draft needing native review', function () {
    $w = $this->w;
    $this->as($w->a('guardian'))->post('/family/language', ['locale' => 'sw'])->assertRedirect();
    $this->as($w->a('guardian'))->get('/family/home')->assertSee('inahitaji ukaguzi')->assertSee('Mahudhurio');
});
