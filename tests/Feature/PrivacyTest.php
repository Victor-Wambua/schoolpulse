<?php

use App\Models\AccessLog;
use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\Flag;
use App\Models\ImportRun;
use App\Models\Intervention;
use App\Models\InterventionAction;
use App\Models\Message;
use App\Models\Student;
use App\Models\StudentNote;
use App\Services\Ai\DraftService;
use App\Services\Privacy\DocumentService;
use App\Services\Rules\FlagService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Support\World;

beforeEach(function () {
    $this->w = World::make();
    Storage::fake('local');
});

function png(): string
{
    $im = imagecreatetruecolor(8, 8);
    ob_start();
    imagepng($im);

    return (string) ob_get_clean();
}

function upload($t, $w, string $content, string $name = 'doc.png', string $who = 'teacher', string $title = 'Letter')
{
    return $t->as($w->a($who))->post('/students/'.$w->a('s1')->public_id.'/documents', ['title' => $title, 'file' => UploadedFile::fake()->createWithContent($name, $content)]);
}

// ---- access-log completeness ----------------------------------------------------------------
it('every route that touches a learner or learner-owned object writes an access-log entry', function () {
    $w = $this->w;
    $x = $w->x['a'];
    $s1 = $w->a('s1');
    $teacher = $w->a('teacher');
    // fixtures
    $w->in('a', function () use ($w, $x) {
        World::attendance($x, $w->a('c1'), $w->a('t2'), $w->a('s1'), ['P', 'A', 'A', 'A', 'P', 'P', 'P', 'P', 'P', 'P', 'P', 'P']);
        FlagService::sync($w->a('s1'));
    });
    $flag = $w->in('a', fn () => Flag::where('student_id', $s1->id)->first());
    $case = $w->in('a', fn () => Intervention::create(['student_id' => $s1->id, 'title' => 'T', 'goal' => 'Goal goal goal', 'owner_id' => $teacher->id, 'opened_by' => $teacher->id, 'review_on' => '2026-06-30']));
    $draft = $w->in('a', fn () => DraftService::generate($teacher, $s1, 'teacher_summary'));
    $draft2 = $w->in('a', fn () => DraftService::generate($teacher, $s1, 'teacher_summary'));
    $gDraft = $w->in('a', fn () => DraftService::generate($teacher, $s1, 'guardian_message'));
    $msg = $w->in('a', fn () => DraftService::accept($teacher, $gDraft, 'Dear parent, we would like to talk. Please reply.'));
    $inbound = $w->in('a', fn () => Message::create(['student_id' => $s1->id, 'guardian_user_id' => $w->a('guardian')->id, 'direction' => 'in', 'channel' => 'portal', 'body' => 'hello school', 'status' => 'received']));
    $doc = $w->in('a', fn () => DocumentService::store($teacher, $s1, UploadedFile::fake()->createWithContent('a.png', png()), 'Doc'));
    $w->in('a', fn () => AccessLog::query()->delete());

    $sid = $s1->public_id;
    // route name => [user, method, uri, data, expected action]
    $map = [
        'students.show' => ['teacher', 'get', "/students/$sid", [], 'student.viewed'],
        'students.break_glass' => ['teacher2', 'post', "/students/$sid/break-glass", ['scope' => 'record', 'reason' => 'Urgent safeguarding concern about this learner'], 'break_glass.record'],
        'students.note' => ['teacher', 'post', "/students/$sid/notes", ['kind' => 'observation', 'body' => 'A short observation'], 'note.created'],
        'students.case' => ['teacher', 'post', "/students/$sid/cases", ['title' => 'N', 'goal' => 'A goal that is long enough', 'review_on' => '2026-06-30'], 'case.opened'],
        'students.draft' => ['teacher', 'post', "/students/$sid/drafts", ['kind' => 'teacher_summary'], 'ai_draft.generated:teacher_summary'],
        'students.upload' => ['teacher', 'post', "/students/$sid/documents", ['title' => 'X', 'file' => UploadedFile::fake()->createWithContent('b.png', png())], 'document.uploaded'],
        'reports.student' => ['teacher', 'get', "/reports/student/$sid", [], 'report.student_form'],
        'documents.download' => ['teacher', 'get', "/documents/{$doc->public_id}", [], 'document.viewed'],
        'drafts.show' => ['teacher', 'get', "/drafts/{$draft->public_id}", [], 'ai_draft.viewed'],
        'drafts.accept' => ['teacher', 'post', "/drafts/{$draft->public_id}/accept", ['body' => 'Accepted draft text that is long enough'], 'ai_draft.accepted:teacher_summary'],
        'drafts.discard' => ['teacher', 'post', "/drafts/{$draft2->public_id}/discard", [], 'ai_draft.discarded'],
        'cases.show' => ['teacher', 'get', "/cases/{$case->public_id}", [], 'case.viewed'],
        'cases.action' => ['teacher', 'post', "/cases/{$case->public_id}/actions", ['body' => 'Did something useful'], 'case.action_added'],
        'cases.update' => ['teacher', 'patch', "/cases/{$case->public_id}", ['owner_id' => $teacher->id, 'review_on' => '2026-07-02'], 'case.updated'],
        'cases.close' => ['teacher', 'post', "/cases/{$case->public_id}/close", ['outcome' => 'improved', 'closure_reason' => 'Everything is fine again now'], 'case.closed'],
        'flags.dismiss' => ['teacher', 'post', "/flags/{$flag->public_id}/dismiss", ['reason' => 'Data error'], 'flag.dismissed'],
        'flags.case' => ['teacher', 'post', "/flags/{$flag->public_id}/case", ['title' => 'F', 'goal' => 'Goal from flag long enough', 'review_on' => '2026-06-30'], 'case.opened'],
        'messages.send' => ['teacher', 'post', "/messages/{$msg->id}/send", [], 'message.sent'],
        'messages.reply' => ['teacher', 'post', "/inbox/{$inbound->id}/reply", ['body' => 'Thanks for writing'], 'message.replied'],
    ];
    $learnerRoutes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => preg_match('/\{(student|document|draft|intervention|flag|message)\}/', $r->uri()) && in_array('web', $r->gatherMiddleware()))->map(fn ($r) => $r->getName())->filter()->sort()->values()->all();
    $unmapped = array_diff($learnerRoutes, array_keys($map));
    expect($unmapped)->toBe([], 'new learner-touching routes must be added to the access-log completeness map: '.implode(', ', $unmapped));
    foreach ($map as $name => [$who, $method, $uri, $data, $action]) {
        $before = $w->in('a', fn () => AccessLog::where('action', $action)->count());
        $res = $this->as($w->a($who))->{$method}($uri, $data);
        expect($res->status())->toBeLessThan(400, "$name returned {$res->status()}");
        $after = $w->in('a', fn () => AccessLog::where('action', $action)->count());
        expect($after)->toBe($before + 1, "route $name did not write access-log action $action");
    }
});

it('access-log rows carry user, role, learner and time but no learner name, and are visible to the DPO', function () {
    $w = $this->w;
    $this->as($w->a('teacher'))->get('/students/'.$w->a('s1')->public_id);
    $row = $w->in('a', fn () => AccessLog::first());
    expect($row->user_role)->toBe('teacher')->and($row->student_id)->toBe($w->a('s1')->id)->and($row->created_at)->not->toBeNull();
    $this->as($w->a('admin'))->get('/privacy/log')->assertOk()->assertSee('student.viewed')->assertSee($w->a('s1')->admission_no)->assertDontSee($w->a('s1')->first_name);
    $this->as($w->a('teacher'))->get('/privacy/log')->assertForbidden();
});

it('only the DPO can mark log entries reviewed', function () {
    $w = $this->w;
    $this->as($w->a('teacher2'))->get('/students/'.$w->a('s1')->public_id);
    $l = $w->in('a', fn () => AccessLog::where('denied', true)->first());
    $this->as($w->a('head'))->post("/privacy/log/{$l->id}/review")->assertForbidden();
    $this->as($w->a('admin'))->post("/privacy/log/{$l->id}/review")->assertRedirect();
    expect($w->in('a', fn () => AccessLog::find($l->id)->reviewed_by))->toBe($w->a('admin')->id);
    $this->as($w->a('admin'))->get('/privacy/log?f=denied')->assertSee('reviewed');
});

// ---- no PII in URLs, titles, logs, notifications --------------------------------------------
it('page titles never contain a learner name or admission number', function () {
    $w = $this->w;
    $s = $w->a('s1');
    $case = $w->in('a', fn () => Intervention::create(['student_id' => $s->id, 'title' => 'Plan', 'goal' => 'Goal goal goal', 'owner_id' => $w->a('teacher')->id, 'opened_by' => $w->a('teacher')->id, 'review_on' => '2026-06-30']));
    $draft = $w->in('a', fn () => DraftService::generate($w->a('teacher'), $s, 'teacher_summary'));
    foreach (['/today', '/students', '/students/'.$s->public_id, '/cases', '/cases/'.$case->public_id, '/review', '/drafts/'.$draft->public_id, '/reports/student/'.$s->public_id, '/attendance', '/inbox'] as $url) {
        $html = $this->as($w->a('teacher'))->get($url)->assertOk()->getContent();
        preg_match('#<title>(.*?)</title>#s', $html, $m);
        expect($m[1])->not->toContain($s->first_name)->not->toContain($s->last_name)->not->toContain($s->admission_no, "title leaks on $url");
    }
    $html = $this->as($w->a('guardian'))->get('/family/home')->getContent();
    preg_match('#<title>(.*?)</title>#s', $html, $m);
    expect($m[1])->not->toContain($s->first_name);
});

it('no link or form action contains a learner name or admission number (opaque ids only)', function () {
    $w = $this->w;
    $x = $w->x['a'];
    $w->in('a', function () use ($w, $x) {
        World::attendance($x, $w->a('c1'), $w->a('t2'), $w->a('s1'), ['P', 'A', 'A', 'A', 'P', 'P', 'P', 'P', 'P', 'P', 'P', 'P']);
        FlagService::sync($w->a('s1'));
        Intervention::create(['student_id' => $w->a('s1')->id, 'title' => 'Plan', 'goal' => 'Goal goal goal', 'owner_id' => $w->a('teacher')->id, 'opened_by' => $w->a('teacher')->id, 'review_on' => '2026-06-30']);
    });
    $names = [$w->a('s1')->first_name, $w->a('s1')->last_name, $w->a('s1')->admission_no, $w->a('s2')->first_name, strtolower($w->a('s1')->admission_no)];
    foreach (['/students', '/students/'.$w->a('s1')->public_id, '/review', '/cases', '/today', '/attendance', '/reports/student/'.$w->a('s1')->public_id, '/dashboard?tab=classes'] as $url) {
        $html = $this->as($w->a('head'))->get($url)->getContent();
        preg_match_all('#(?:href|action|src)="([^"]*)"#', $html, $m);
        foreach ($m[1] as $u) {
            foreach ($names as $n) {
                expect(stripos(urldecode($u), $n))->toBeFalse("PII '$n' in URL $u on $url");
            }
        }
    }
    expect($w->a('s1')->public_id)->toMatch('/^[0-9A-HJKMNP-TV-Z]{26}$/'); // ULID, not sequential
    // learner search uses POST-free GET query on the admin's own screen only; reports use opaque ids
});

it('hidden-names mode shows admission numbers instead of names on lists', function () {
    $w = $this->w;
    $w->a('teacher')->forceFill(['hide_names' => true])->save();
    $this->as($w->a('teacher'))->get('/students')->assertDontSee($w->a('s1')->first_name)->assertSee($w->a('s1')->admission_no);
    $this->as($w->a('teacher'))->get('/attendance')->assertDontSee($w->a('s1')->first_name)->assertSee($w->a('s1')->admission_no);
});

it('application logs and audit tables contain no learner names after a busy session', function () {
    $w = $this->w;
    @unlink(storage_path('logs/laravel.log'));
    $x = $w->x['a'];
    $t = $w->a('teacher');
    $this->as($t)->post('/attendance', ['class_id' => $w->a('c1')->id, 'date' => '2026-06-12', 'statuses' => [$w->a('s1')->id => 'A']]);
    $this->as($t)->get('/students/'.$w->a('s1')->public_id);
    $this->as($t)->post('/students/'.$w->a('s1')->public_id.'/notes', ['kind' => 'observation', 'body' => 'plain note']);
    $this->as($w->a('teacher2'))->get('/students/'.$w->a('s1')->public_id);
    $this->as($w->a('teacher2'))->post('/students/'.$w->a('s1')->public_id.'/break-glass', ['scope' => 'record', 'reason' => 'Urgent safeguarding concern about this learner']);
    $dump = json_encode(AuditEvent::withoutGlobalScopes()->get()->toArray()).json_encode(AccessLog::withoutGlobalScopes()->get()->toArray());
    $log = file_exists(storage_path('logs/laravel.log')) ? file_get_contents(storage_path('logs/laravel.log')) : '';
    foreach ($w->x['a'] as $k => $v) {
        if ($v instanceof Student) {
            expect($dump.$log)->not->toContain($v->first_name)->not->toContain($v->last_name.' ');
        }
    }
});

// ---- encryption at rest --------------------------------------------------------------------
it('sensitive text is encrypted at rest and readable through the model', function () {
    $w = $this->w;
    $s = $w->a('s1');
    $n = $w->in('a', fn () => StudentNote::create(['student_id' => $s->id, 'author_id' => $w->a('counsellor')->id, 'kind' => 'safeguarding', 'body' => 'PLAINTEXT-SAFEGUARDING-MARKER', 'restricted' => true]));
    $i = $w->in('a', fn () => Intervention::create(['student_id' => $s->id, 'title' => 'T', 'goal' => 'Goal goal goal', 'owner_id' => $w->a('teacher')->id, 'opened_by' => $w->a('teacher')->id, 'review_on' => '2026-06-30']));
    $w->in('a', fn () => InterventionAction::create(['intervention_id' => $i->id, 'user_id' => $w->a('teacher')->id, 'body' => 'PLAINTEXT-ACTION-MARKER']));
    $this->as($w->a('head'))->post('/import', ['file' => UploadedFile::fake()->createWithContent('i.csv', "admission_no,first_name,last_name,class\nZ-1,PLAINTEXT-IMPORT-NAME,K.,Grade 8 East\n")]);
    foreach ([['student_notes', 'PLAINTEXT-SAFEGUARDING-MARKER'], ['intervention_actions', 'PLAINTEXT-ACTION-MARKER'], ['import_runs', 'PLAINTEXT-IMPORT-NAME']] as [$table, $marker]) {
        $raw = collect(DB::table($table)->get())->map(fn ($r) => json_encode($r))->join('');
        expect($raw)->not->toContain($marker, "$table stores plaintext")->and($raw)->toContain('eyJ');
    }
    expect($w->in('a', fn () => StudentNote::find($n->id)->body))->toBe('PLAINTEXT-SAFEGUARDING-MARKER');
    expect($w->in('a', fn () => ImportRun::first()->report['lines'][0]['status']))->toBe('accepted');
});

it('documents are stored encrypted on the private disk, never web-reachable, and round-trip exactly', function () {
    $w = $this->w;
    $bytes = png();
    upload($this, $w, $bytes)->assertRedirect();
    $d = $w->in('a', fn () => Document::first());
    $stored = Storage::disk('local')->get($d->path);
    expect($stored)->not->toContain("\x89PNG")->and(Storage::disk('public')->exists($d->path))->toBeFalse()->and($d->path)->not->toContain('doc.png');
    $back = $w->in('a', fn () => DocumentService::read($d));
    expect(substr($back, 0, 4))->toBe("\x89PNG")->and($d->sha256)->toBe(hash('sha256', $back))->and($d->mime)->toBe('image/png');
    $this->get('/storage/'.$d->path)->assertNotFound();
});

it('validates uploads by magic bytes, size and re-encodes images', function () {
    $w = $this->w;
    $before = fn () => $w->in('a', fn () => Document::count());
    upload($this, $w, "MZ\x90\x00 fake exe", 'invoice.pdf')->assertSessionHasErrors('file');           // executable renamed .pdf
    upload($this, $w, '<?php system($_GET["c"]);', 'shell.png')->assertSessionHasErrors('file');        // script renamed .png
    upload($this, $w, "just text\n", 'notes.pdf')->assertSessionHasErrors('file');
    upload($this, $w, "%PDF-1.4\n".str_repeat('a', 5 * 1024 * 1024), 'big.pdf')->assertSessionHasErrors('file'); // over 5 MB
    upload($this, $w, '', 'empty.pdf')->assertSessionHasErrors('file');
    expect($before())->toBe(0);
    upload($this, $w, "%PDF-1.4\n%%EOF", 'ok.pdf')->assertSessionHasNoErrors();
    expect($before())->toBe(1);
    // appended payload after a valid PNG does not survive re-encoding
    upload($this, $w, png().'<?php evil();', 'sneaky.png')->assertSessionHasNoErrors();
    $d = $w->in('a', fn () => Document::orderByDesc('id')->first());
    expect($w->in('a', fn () => DocumentService::read($d)))->not->toContain('evil');
});

it('documents are served only to authorised users, as attachments, with every access logged', function () {
    $w = $this->w;
    upload($this, $w, png());
    $d = $w->in('a', fn () => Document::first());
    $r = $this->as($w->a('teacher'))->get('/documents/'.$d->public_id)->assertOk();
    expect($r->headers->get('Content-Disposition'))->toContain('attachment')->and($r->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    $this->as($w->a('counsellor'))->get('/documents/'.$d->public_id)->assertOk();
    foreach (['teacher2', 'subject', 'head', 'deputy'] as $who) {
        $this->as($w->a($who))->get('/documents/'.$d->public_id)->assertForbidden(); // restricted: uploader, counsellor or DPO only
    }
    foreach (['guardian', 'auditor', 'admin'] as $who) { // not staff-record roles
        $this->as($w->a($who))->get('/documents/'.$d->public_id)->assertForbidden();
    }
    $this->as($w->b('head'))->get('/documents/'.$d->public_id)->assertNotFound();
    expect($w->in('a', fn () => AccessLog::where('action', 'document.denied')->count()))->toBeGreaterThanOrEqual(1);
    expect($w->in('a', fn () => AccessLog::where('action', 'document.viewed')->count()))->toBe(2);
});
