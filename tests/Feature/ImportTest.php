<?php

use App\Models\GuardianLink;
use App\Models\ImportRun;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Tests\Support\World;

beforeEach(fn () => $this->w = World::make());

function csvFile(string $content, string $name = 'learners.csv'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

const HEAD = "admission_no,first_name,last_name,class,upi,guardian_name,guardian_email,guardian_relationship\n";

it('produces a line-by-line validation report: accepted, rejected, skipped', function () {
    $w = $this->w;
    $csv = HEAD
        ."N-1,Ayo,K.,Grade 8 East,,Mama Ayo,ayo.guardian@new.test,Mother\n"      // line 2 ok
        ."N-2,Bee,L.,Grade 8 West,,,,\n"                                         // line 3 ok
        ."N-1,Dup,M.,Grade 8 East,,,,\n"                                         // line 4 duplicate in file
        ."SA1,Exists,N.,Grade 8 East,,,,\n"                                      // line 5 already in school
        ."N-5,Cy,O.,Grade 12 Nowhere,,,,\n"                                      // line 6 unknown class
        .",NoAdm,P.,Grade 8 East,,,,\n"                                          // line 7 missing admission no
        ."N-7,Di,Q.,Grade 8 East,,Bad Mail,not-an-email,Aunt\n"                  // line 8 bad email
        ."N-8,Ed<script>,R.,Grade 8 East,,,,\n"                                  // line 9 unsafe characters
        ."bad id!,Fy,S.,Grade 8 East,,,,\n";                                     // line 10 bad admission no
    $r = $this->as($w->a('head'))->post('/import', ['file' => csvFile($csv)])->assertOk();
    $run = $w->in('a', fn () => ImportRun::first());
    $by = collect($run->report['lines'])->keyBy('line');
    expect($run->accepted)->toBe(2)->and($run->rejected)->toBe(6)->and($run->total)->toBe(9);
    expect($by[2]['status'])->toBe('accepted')->and($by[3]['status'])->toBe('accepted')
        ->and($by[4]['status'])->toBe('rejected')->and($by[4]['message'])->toContain('duplicate')
        ->and($by[5]['status'])->toBe('skipped')->and($by[6]['message'])->toContain('does not exist')
        ->and($by[7]['message'])->toContain('admission_no is empty')->and($by[8]['message'])->toContain('guardian_email')
        ->and($by[9]['message'])->toContain('first_name is invalid')->and($by[10]['message'])->toContain('admission_no may only');
    $r->assertSee('Validation report')->assertSee('Import 2 learner(s)');
    expect($w->in('a', fn () => Student::where('admission_no', 'N-1')->count()))->toBe(0); // nothing created until confirmed
});

it('applies only after confirmation: creates learners, enrolments and UNVERIFIED guardian links', function () {
    $w = $this->w;
    $this->as($w->a('head'))->post('/import', ['file' => csvFile(HEAD."N-1,Ayo,K.,Grade 8 East,UPI123,Mama Ayo,ayo.guardian@new.test,Mother\nN-2,Bee,L.,Grade 8 West,,,,\n")]);
    $run = $w->in('a', fn () => ImportRun::first());
    $this->as($w->a('head'))->post('/import/'.$run->id.'/apply')->assertRedirect('/import');
    $s = $w->in('a', fn () => Student::where('admission_no', 'N-1')->first());
    expect($s->upi_ref)->toBe('UPI123')->and($w->in('a', fn () => $s->currentEnrolment->schoolClass->name))->toBe('Grade 8 East');
    $g = User::where('email', 'ayo.guardian@new.test')->first();
    expect($g->role)->toBe('guardian')->and($g->school_id)->toBe($w->a->id)->and($g->must_change_password)->toBeTrue();
    expect($w->in('a', fn () => GuardianLink::where('user_id', $g->id)->first()->verified_at))->toBeNull();
    $g->forceFill(['must_change_password' => false])->save();
    $this->as($g)->get('/family/home')->assertForbidden(); // sees nothing until the school verifies
    // learner details are dropped from the stored report after apply, and applying twice is refused
    expect($w->in('a', fn () => ImportRun::first()->report['rows']))->toBe([]);
    $this->as($w->a('head'))->post('/import/'.$run->id.'/apply')->assertStatus(409);
});

it('never attaches a guardian account that belongs to another school', function () {
    $w = $this->w;
    $this->as($w->a('head'))->post('/import', ['file' => csvFile(HEAD."N-1,Ayo,K.,Grade 8 East,,Someone,b.guardian@t.test,Mother\n")]);
    $run = $w->in('a', fn () => ImportRun::first());
    $this->as($w->a('head'))->post('/import/'.$run->id.'/apply');
    expect(GuardianLink::withoutGlobalScopes()->where('user_id', $w->b('guardian')->id)->where('school_id', $w->a->id)->count())->toBe(0);
});

it('rejects bad files: missing columns, too large, binary, too many rows, wrong type', function () {
    $w = $this->w;
    $h = $this->as($w->a('head'));
    $h->post('/import', ['file' => csvFile("admission_no,first_name\nN-1,Ayo\n")])->assertSessionHasErrors('file');
    $h->post('/import', ['file' => csvFile(HEAD.str_repeat('x', 1_100_000))])->assertSessionHasErrors('file');
    $h->post('/import', ['file' => csvFile(HEAD."N-1,\xFF\xFE,K.,Grade 8 East,,,,\n")])->assertSessionHasErrors('file');
    $h->post('/import', ['file' => csvFile(HEAD.str_repeat("N-1,A,B,Grade 8 East,,,,\n", 2001))])->assertSessionHasErrors('file');
    $h->post('/import', ['file' => UploadedFile::fake()->create('x.png', 5, 'image/png')])->assertSessionHasErrors('file');
    expect($w->in('a', fn () => ImportRun::count()))->toBe(0);
});

it('handles a UTF-8 BOM and CRLF line endings', function () {
    $w = $this->w;
    $this->as($w->a('head'))->post('/import', ['file' => csvFile("\xEF\xBB\xBF".str_replace("\n", "\r\n", HEAD."N-1,Ayo,K.,grade 8 east,,,,\n"))])->assertOk();
    expect($w->in('a', fn () => ImportRun::first()->accepted))->toBe(1); // class match is case-insensitive
});

it('only leaders and school admin can import; teachers and guardians cannot', function () {
    $w = $this->w;
    foreach (['teacher', 'guardian', 'counsellor', 'auditor'] as $who) {
        $this->as($w->a($who))->post('/import', ['file' => csvFile(HEAD."N-1,Ayo,K.,Grade 8 East,,,,\n")])->assertForbidden();
        $this->as($w->a($who))->get('/import')->assertForbidden();
    }
    $this->as($w->a('admin'))->get('/import')->assertOk();
});

it('ships a downloadable synthetic sample that imports cleanly', function () {
    $w = $this->w;
    $sample = $this->as($w->a('head'))->get('/import/sample.csv')->assertOk()->getContent();
    $w->in('a', fn () => SchoolClass::where('name', 'Grade 8 East')->update(['name' => 'Grade 7 East']));
    $this->as($w->a('head'))->post('/import', ['file' => csvFile($sample)])->assertOk();
    expect($w->in('a', fn () => ImportRun::first()->rejected))->toBe(0);
});
