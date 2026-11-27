<?php

use App\Models\AccessLog;
use App\Models\AttendanceRecord;
use App\Models\AuditEvent;
use App\Models\DataRequest;
use App\Models\Document;
use App\Models\Flag;
use App\Models\GuardianLink;
use App\Models\Intervention;
use App\Models\Mark;
use App\Models\Message;
use App\Models\RetentionPolicy;
use App\Models\Student;
use App\Models\StudentNote;
use App\Services\Privacy\DocumentService;
use App\Services\Privacy\Retention;
use App\Services\Privacy\StudentDeletion;
use App\Services\Privacy\StudentExport;
use App\Services\Rules\FlagService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\Support\World;

beforeEach(function () {
    $this->w = World::make();
    Storage::fake('local');
});

function approve($w, string $type, int $years): void
{
    $w->in('a', function () use ($type, $years) {
        Retention::ensureDefaults();
        RetentionPolicy::where('data_type', $type)->update(['years' => $years, 'approved_at' => now(), 'approved_by' => 1]);
    });
}

// ---- retention -----------------------------------------------------------------------------
it('does not enforce placeholder (unapproved) policies', function () {
    $w = $this->w;
    $w->in('a', function () use ($w) {
        Retention::ensureDefaults();
        AccessLog::create(['school_id' => $w->a->id, 'user_id' => 1, 'user_role' => 'teacher', 'action' => 'x', 'created_at' => now()->subYears(20)]);
        expect(Retention::run(null, false))->toBe([])->and(AccessLog::count())->toBe(1);
    });
});

it('purges approved categories past their period and keeps recent data; dry run deletes nothing', function () {
    $w = $this->w;
    approve($w, 'messages', 1);
    approve($w, 'access_logs', 1);
    approve($w, 'attendance', 2);
    $x = $w->x['a'];
    $w->in('a', function () use ($w, $x) {
        Message::create(['student_id' => $w->a('s1')->id, 'direction' => 'out', 'channel' => 'portal', 'body' => 'old', 'status' => 'sent', 'created_at' => now()->subMonths(14)]);
        Message::create(['student_id' => $w->a('s1')->id, 'direction' => 'out', 'channel' => 'portal', 'body' => 'new', 'status' => 'sent']);
        AccessLog::create(['school_id' => $w->a->id, 'user_id' => 1, 'user_role' => 'teacher', 'action' => 'old', 'created_at' => now()->subMonths(13)]);
        AccessLog::create(['school_id' => $w->a->id, 'user_id' => 1, 'user_role' => 'teacher', 'action' => 'new']);
        World::attendance($x, $w->a('c1'), $w->a('t1'), $w->a('s1'), ['P'], '2023-03-10');
        World::attendance($x, $w->a('c1'), $w->a('t2'), $w->a('s1'), ['P'], '2026-06-10');
        $dry = Retention::run(null, true);
        expect($dry)->toEqual(['messages' => 1, 'access_logs' => 1, 'attendance' => 1])->and(Message::count())->toBe(2)->and(AttendanceRecord::count())->toBe(2);
        $real = Retention::run(null, false);
        expect($real)->toEqual(['messages' => 1, 'access_logs' => 1, 'attendance' => 1]);
        expect(Message::pluck('body')->all())->toBe(['new'])->and(AccessLog::pluck('action')->all())->toBe(['new'])->and(AttendanceRecord::count())->toBe(1);
        expect(AuditEvent::where('action', 'retention.purged')->count())->toBe(1);
    });
});

it('never purges a learner under legal hold, and removes documents with their files', function () {
    $w = $this->w;
    approve($w, 'notes', 1);
    approve($w, 'documents', 1);
    $w->in('a', function () use ($w) {
        StudentNote::create(['student_id' => $w->a('s1')->id, 'author_id' => $w->a('teacher')->id, 'kind' => 'observation', 'body' => 'held note', 'restricted' => false, 'created_at' => now()->subYears(3)]);
        StudentNote::create(['student_id' => $w->a('s2')->id, 'author_id' => $w->a('teacher')->id, 'kind' => 'observation', 'body' => 'old note', 'restricted' => false, 'created_at' => now()->subYears(3)]);
        $w->a('s1')->update(['legal_hold' => true, 'legal_hold_note' => 'Case ref 123']);
        $img = imagecreatetruecolor(4, 4);
        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        $doc = DocumentService::store($w->a('teacher'), $w->a('s2'), UploadedFile::fake()->createWithContent('a.png', $png), 'old');
        Document::whereKey($doc->id)->update(['created_at' => now()->subYears(3)]);
        $path = $doc->path;
        Retention::run(null, false);
        expect(StudentNote::pluck('body')->all())->toBe(['held note'])->and(Document::count())->toBe(0)->and(Storage::disk('local')->exists($path))->toBeFalse();
    });
});

it('removes learners who left longer ago than the approved period, unless held or with an open case', function () {
    $w = $this->w;
    approve($w, 'marks', 5);
    $w->in('a', function () use ($w) {
        foreach (['s1', 's2', 's3'] as $k) {
            $w->a($k)->update(['status' => 'left', 'left_on' => '2019-07-01']);
        }
        $w->a('s2')->update(['legal_hold' => true]);
        Intervention::create(['student_id' => $w->a('s3')->id, 'title' => 'open', 'goal' => 'goal goal goal', 'owner_id' => $w->a('teacher')->id, 'opened_by' => $w->a('teacher')->id, 'review_on' => '2026-07-01']);
        $r = Retention::run(null, false);
        expect($r['left_learners'])->toBe(1);
        expect(Student::pluck('admission_no')->sort()->values()->all())->toBe(['SA2', 'SA3', 'SA4', 'SA5']);
    });
});

it('the school admin sets and approves periods; the purge needs explicit confirmation', function () {
    $w = $this->w;
    $a = $w->a('admin');
    $this->as($a)->get('/retention')->assertOk()->assertSee('placeholders')->assertSee('not legal advice');
    $p = $w->in('a', fn () => RetentionPolicy::where('data_type', 'messages')->first());
    $this->as($a)->put("/retention/{$p->id}", ['years' => 0])->assertSessionHasErrors('years');
    $this->as($a)->put("/retention/{$p->id}", ['years' => 3, 'approve' => 1])->assertRedirect();
    $p = $w->in('a', fn () => RetentionPolicy::find($p->id));
    expect($p->years)->toBe(3)->and($p->approved_at)->not->toBeNull()->and($p->approved_by)->toBe($a->id);
    $w->in('a', fn () => Message::create(['student_id' => $w->a('s1')->id, 'direction' => 'out', 'channel' => 'portal', 'body' => 'old', 'status' => 'sent', 'created_at' => now()->subYears(5)]));
    $this->as($a)->post('/retention/purge', ['mode' => 'purge'])->assertSessionHas('purge_preview.dry', true); // no confirm => preview only
    expect($w->in('a', fn () => Message::count()))->toBe(1);
    $this->as($a)->post('/retention/purge', ['mode' => 'purge', 'confirm' => 1]);
    expect($w->in('a', fn () => Message::count()))->toBe(0);
    foreach (['teacher', 'head', 'guardian', 'auditor'] as $who) {
        $this->as($w->a($who))->get('/retention')->assertForbidden();
    }
    $this->as($w->b('admin'))->put("/retention/{$p->id}", ['years' => 1])->assertNotFound();
});

it('the purge command is dry-run capable and scoped per school', function () {
    $w = $this->w;
    approve($w, 'messages', 1);
    $w->in('a', fn () => Message::create(['student_id' => $w->a('s1')->id, 'direction' => 'out', 'channel' => 'portal', 'body' => 'old', 'status' => 'sent', 'created_at' => now()->subYears(5)]));
    Artisan::call('schoolpulse:purge', ['--dry-run' => true]);
    expect(Artisan::output())->toContain('alpha')->toContain('(dry run)')->and($w->in('a', fn () => Message::count()))->toBe(1);
    Artisan::call('schoolpulse:purge');
    expect($w->in('a', fn () => Message::count()))->toBe(0);
});

// ---- export and deletion workflows ---------------------------------------------------------
function request_as($t, $w, string $who, string $type, string $child = 's1')
{
    return $t->as($w->a($who))->post('/family/requests?child='.$w->a($child)->public_id, ['type' => $type]);
}

it('a guardian can request a copy of their own child\'s data; the DPO moves it through the stages and downloads the export', function () {
    $w = $this->w;
    $s1 = $w->a('s1');
    $w->in('a', function () use ($w, $s1) {
        StudentNote::create(['student_id' => $s1->id, 'author_id' => $w->a('teacher')->id, 'kind' => 'observation', 'body' => 'PUBLIC-NOTE-TEXT', 'restricted' => false]);
        StudentNote::create(['student_id' => $s1->id, 'author_id' => $w->a('counsellor')->id, 'kind' => 'safeguarding', 'body' => 'SECRET-NOTE-TEXT', 'restricted' => true]);
        World::assessment($w->x['a'], 'M', $w->a('mat'), $w->a('c1'), $w->a('t2'), '2026-06-01', 40, [$s1->id => 33]);
        World::attendance($w->x['a'], $w->a('c1'), $w->a('t2'), $s1, ['P', 'A']);
    });
    request_as($this, $w, 'guardian', 'export')->assertRedirect();
    $req = $w->in('a', fn () => DataRequest::first());
    expect($req->stage)->toBe('received')->and($req->requested_by)->toBe($w->a('guardian')->id);
    $admin = $w->a('admin');
    $this->as($admin)->get("/requests/{$req->id}/export")->assertForbidden(); // not prepared yet
    $this->as($admin)->post("/requests/{$req->id}", ['action' => 'advance']);
    $this->as($admin)->post("/requests/{$req->id}", ['action' => 'advance']);
    $res = $this->as($admin)->get("/requests/{$req->id}/export")->assertOk();
    $json = json_decode($res->getContent(), true);
    expect($json['learner']['admission_no'])->toBe('SA1')->and($json['marks'][0]['score'])->toEqual(33)->and($json['attendance'])->toHaveCount(2)
        ->and($res->getContent())->toContain('PUBLIC-NOTE-TEXT')->not->toContain('SECRET-NOTE-TEXT')->and($json['restricted_notes_withheld_count'])->toBe(1)
        ->and($json['data_origin'])->toBe('synthetic test data');
    expect($w->in('a', fn () => AccessLog::where('action', 'export.generated')->count()))->toBe(1);
    $this->as($w->a('guardian'))->get('/family/permissions')->assertSee('prepared');
    $this->as($w->a('teacher'))->get("/requests/{$req->id}/export")->assertForbidden();
});

it('guardians can only raise requests for their own child; other roles cannot see request pages', function () {
    $w = $this->w;
    request_as($this, $w, 'guardian', 'export', 's2')->assertNotFound();
    request_as($this, $w, 'guardian', 'bogus')->assertSessionHasErrors('type');
    foreach (['teacher', 'head', 'guardian', 'auditor', 'counsellor'] as $who) {
        $this->as($w->a($who))->get('/requests')->assertForbidden();
    }
    request_as($this, $w, 'guardian', 'export');
    $req = $w->in('a', fn () => DataRequest::first());
    $this->as($w->b('admin'))->post("/requests/{$req->id}", ['action' => 'advance'])->assertNotFound();
});

it('refusing needs a reason', function () {
    $w = $this->w;
    request_as($this, $w, 'guardian', 'export');
    $req = $w->in('a', fn () => DataRequest::first());
    $this->as($w->a('admin'))->post("/requests/{$req->id}", ['action' => 'refuse'])->assertStatus(422);
    $this->as($w->a('admin'))->post("/requests/{$req->id}", ['action' => 'refuse', 'note' => 'Identity could not be verified'])->assertRedirect();
    expect($w->in('a', fn () => DataRequest::first()->stage))->toBe('refused');
    $this->as($w->a('admin'))->post("/requests/{$req->id}", ['action' => 'advance'])->assertStatus(409);
});

it('deletion is blocked by a legal hold or an open case, then carries out a full removal', function () {
    $w = $this->w;
    $s1 = $w->a('s1');
    $teacher = $w->a('teacher');
    $x = $w->x['a'];
    $path = null;
    $w->in('a', function () use ($w, $s1, $teacher, $x, &$path) {
        World::attendance($x, $w->a('c1'), $w->a('t2'), $s1, ['P', 'A', 'A', 'A', 'P', 'P', 'P', 'P', 'P', 'P', 'P', 'P']);
        World::assessment($x, 'M', $w->a('mat'), $w->a('c1'), $w->a('t2'), '2026-06-01', 40, [$s1->id => 20]);
        FlagService::sync($s1);
        StudentNote::create(['student_id' => $s1->id, 'author_id' => $teacher->id, 'kind' => 'observation', 'body' => 'x note', 'restricted' => false]);
        Message::create(['student_id' => $s1->id, 'direction' => 'out', 'channel' => 'portal', 'body' => 'hi', 'status' => 'sent']);
        $img = imagecreatetruecolor(4, 4);
        ob_start();
        imagepng($img);
        $doc = DocumentService::store($teacher, $s1, UploadedFile::fake()->createWithContent('a.png', ob_get_clean()), 'Doc');
        $path = $doc->path;
        Intervention::create(['student_id' => $s1->id, 'title' => 'open case', 'goal' => 'goal goal goal', 'owner_id' => $teacher->id, 'opened_by' => $teacher->id, 'review_on' => '2026-07-01']);
        AccessLog::create(['school_id' => $w->a->id, 'user_id' => $teacher->id, 'user_role' => 'teacher', 'student_id' => $s1->id, 'action' => 'student.viewed']);
    });
    request_as($this, $w, 'guardian', 'deletion');
    $req = $w->in('a', fn () => DataRequest::first());
    $admin = $w->a('admin');
    $adv = fn () => $this->as($admin)->post("/requests/{$req->id}", ['action' => 'advance']);
    $adv();
    $adv();
    $adv()->assertSessionHasErrors('deletion'); // open case blocks
    expect($w->in('a', fn () => Student::find($s1->id)))->not->toBeNull();
    $w->in('a', fn () => Intervention::query()->update(['status' => 'closed']));
    $this->as($admin)->post('/requests/hold', ['admission_no' => 'SA1', 'on' => 1, 'note' => 'Court order ref 77'])->assertRedirect();
    $this->as($admin)->get('/requests')->assertSee('Legal hold: Court order ref 77');
    $adv()->assertSessionHasErrors('deletion'); // hold blocks
    $this->as($admin)->post('/requests/hold', ['admission_no' => 'SA1', 'on' => 0])->assertRedirect();
    $adv()->assertSessionHasNoErrors();
    $w->in('a', function () use ($s1, $path) {
        expect(Student::find($s1->id))->toBeNull()->and(Mark::where('student_id', $s1->id)->count())->toBe(0)->and(AttendanceRecord::where('student_id', $s1->id)->count())->toBe(0)
            ->and(StudentNote::where('student_id', $s1->id)->count())->toBe(0)->and(Flag::where('student_id', $s1->id)->count())->toBe(0)->and(Message::where('student_id', $s1->id)->count())->toBe(0)
            ->and(Intervention::where('student_id', $s1->id)->count())->toBe(0)->and(Document::where('student_id', $s1->id)->count())->toBe(0)->and(GuardianLink::where('student_id', $s1->id)->count())->toBe(0)
            ->and(Storage::disk('local')->exists($path))->toBeFalse()->and(AuditEvent::where('action', 'student.deleted')->count())->toBe(1);
        expect(AccessLog::where('student_id', $s1->id)->count())->toBeGreaterThan(0); // audit trail kept, holds no names
    });
    expect($w->in('a', fn () => DataRequest::first()->stage))->toBe('completed');
    expect(Student::withoutGlobalScopes()->where('school_id', $w->b->id)->count())->toBe(5); // other school untouched
});

it('deletion refuses directly when blockers exist', function () {
    $w = $this->w;
    $w->in('a', function () use ($w) {
        $w->a('s1')->update(['legal_hold' => true, 'legal_hold_note' => 'hold']);
        expect(fn () => StudentDeletion::execute($w->a('s1'), null))->toThrow(DomainException::class, 'Legal hold');
        expect(StudentDeletion::blockers($w->a('s2')))->toBe([]);
    });
});

it('the guardian sees "who viewed my child\'s record" only after the DPO completes that request, with roles and times only', function () {
    $w = $this->w;
    $this->as($w->a('teacher'))->get('/students/'.$w->a('s1')->public_id);
    $this->as($w->a('guardian'))->get('/family/permissions')->assertDontSee('Who viewed');
    request_as($this, $w, 'guardian', 'access_log');
    $req = $w->in('a', fn () => DataRequest::first());
    $this->as($w->a('guardian'))->get('/family/permissions')->assertDontSee('Who viewed your child');
    foreach (range(1, 3) as $i) {
        $this->as($w->a('admin'))->post("/requests/{$req->id}", ['action' => 'advance']);
    }
    $page = $this->as($w->a('guardian'))->get('/family/permissions')->assertSee('Who viewed your child')->assertSee('student.viewed')->assertSee('teacher');
    $page->assertDontSee($w->a('teacher')->name)->assertDontSee($w->a('teacher')->email);
});

it('guardian consent choices apply immediately and are audited; opting out stops notices', function () {
    $w = $this->w;
    $g = $w->a('guardian');
    $this->as($g)->post('/family/permissions', ['consent_results' => 1])->assertRedirect();
    $l = $w->in('a', fn () => GuardianLink::where('user_id', $g->id)->first());
    expect($l->consent_notify)->toBeFalse()->and($l->consent_results)->toBeTrue()->and($l->consent_plan)->toBeFalse();
    expect($w->in('a', fn () => AuditEvent::where('action', 'guardian.permissions_changed')->count()))->toBe(1);
    $this->as($w->a('teacher'))->post('/attendance', ['class_id' => $w->a('c1')->id, 'date' => '2026-06-12', 'statuses' => [$w->a('s1')->id => 'A']]);
    expect($w->in('a', fn () => Message::where('kind', 'attendance_notice')->count()))->toBe(0);
});

it('export builder is complete for a learner with no data', function () {
    $w = $this->w;
    $e = $w->in('a', fn () => StudentExport::build($w->a('s3')));
    expect($e['attendance'])->toBe([])->and($e['marks'])->toBe([])->and($e['learner']['admission_no'])->toBe('SA3');
});
