<?php

use App\Models\AcademicYear;
use App\Models\ClassTeacher;
use App\Models\GradingScheme as SchemeModel;
use App\Models\GuardianLink;
use App\Models\RetentionPolicy;
use App\Models\RuleConfig;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use App\Services\Totp;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Process\Process;
use Tests\Support\World;

beforeEach(fn () => $this->w = World::make());

it('platform admin registers a school with its first admin and starter configuration', function () {
    $w = $this->w;
    $p = $w->x['platform'];
    $this->as($p)->post('/platform/schools', ['name' => 'Charlie School', 'code' => 'charlie', 'admin_name' => 'Chief', 'admin_email' => 'chief@c.test'])->assertRedirect('/platform/schools')->assertSessionHas('temp');
    $s = School::where('code', 'charlie')->first();
    $u = User::where('email', 'chief@c.test')->first();
    expect($s)->not->toBeNull()->and($u->role)->toBe('school_admin')->and($u->school_id)->toBe($s->id)->and($u->must_change_password)->toBeTrue()->and($u->password)->toStartWith('$argon2id$');
    expect(RuleConfig::withoutGlobalScopes()->where('school_id', $s->id)->count())->toBe(6)->and(SchemeModel::withoutGlobalScopes()->where('school_id', $s->id)->count())->toBe(1)
        ->and(RetentionPolicy::withoutGlobalScopes()->where('school_id', $s->id)->where('approved_at', '!=', null)->count())->toBe(0);
    $this->as($p)->post('/platform/schools', ['name' => 'Dup', 'code' => 'charlie', 'admin_name' => 'x', 'admin_email' => 'x@c.test'])->assertSessionHasErrors('code');
    $this->as($p)->post('/platform/schools', ['name' => 'Dup', 'code' => 'dup', 'admin_name' => 'x', 'admin_email' => 'chief@c.test'])->assertSessionHasErrors('admin_email');
    foreach (['admin', 'head', 'teacher', 'guardian'] as $who) {
        $this->as($w->a($who))->post('/platform/schools', ['name' => 'Evil', 'code' => 'evil', 'admin_name' => 'x', 'admin_email' => 'evil@c.test'])->assertForbidden();
    }
});

it('school admin manages staff accounts: one-time password, role limits, deactivation, MFA reset', function () {
    $w = $this->w;
    $a = $w->a('admin');
    $r = $this->as($a)->post('/users', ['name' => 'New Teacher', 'email' => 'new@a.test', 'role' => 'teacher'])->assertRedirect('/users')->assertSessionHas('temp');
    $u = User::where('email', 'new@a.test')->first();
    expect($u->school_id)->toBe($w->a->id)->and($u->must_change_password)->toBeTrue()->and($u->hasMfa())->toBeFalse();
    $this->as($a)->post('/users', ['name' => 'X', 'email' => 'x@a.test', 'role' => 'platform_admin'])->assertSessionHasErrors('role');
    $this->as($a)->post('/users', ['name' => 'X', 'email' => 'x@a.test', 'role' => 'guardian'])->assertSessionHasErrors('role');
    $this->as($a)->post('/users', ['name' => 'X', 'email' => 'new@a.test', 'role' => 'teacher'])->assertSessionHasErrors('email');
    $this->as($a)->patch("/users/{$u->id}", ['action' => 'deactivate'])->assertRedirect();
    expect($u->fresh()->active)->toBeFalse();
    auth()->logout();
    $this->post('/login', ['email' => 'new@a.test', 'password' => 'whatever'])->assertSessionHasErrors('email');
    $t = $w->a('teacher');
    $this->as($a)->patch("/users/{$t->id}", ['action' => 'reset_mfa'])->assertRedirect();
    expect($t->fresh()->hasMfa())->toBeFalse();
    $this->as($a)->patch("/users/{$a->id}", ['action' => 'deactivate'])->assertStatus(422); // not yourself
    $this->as($a)->patch('/users/'.$w->b('teacher')->id, ['action' => 'deactivate'])->assertForbidden(); // other school
    $this->as($w->a('head'))->get('/users')->assertForbidden();
});

it('setup: structure, assignments, learners, guardian verification (with validation)', function () {
    $w = $this->w;
    $h = $w->a('head');
    $this->as($h)->post('/setup/year', ['name' => '2027', 'current' => 1])->assertRedirect();
    expect($w->in('a', fn () => AcademicYear::where('current', true)->count()))->toBe(1)->and($w->in('a', fn () => AcademicYear::where('current', true)->first()->name))->toBe('2027');
    $y = $w->in('a', fn () => AcademicYear::where('name', '2027')->first());
    $this->as($h)->post('/setup/term', ['academic_year_id' => $y->id, 'name' => 'Term 1', 'seq' => 1, 'starts_on' => '2027-01-04', 'ends_on' => '2027-01-01'])->assertSessionHasErrors('ends_on');
    $this->as($h)->post('/setup/term', ['academic_year_id' => $y->id, 'name' => 'Term 1', 'seq' => 1, 'starts_on' => '2027-01-04', 'ends_on' => '2027-04-02'])->assertRedirect();
    $this->as($h)->post('/setup/class', ['academic_year_id' => $y->id, 'grade' => 9, 'stream' => 'North'])->assertRedirect();
    expect($w->in('a', fn () => SchoolClass::where('name', 'Grade 9 North')->exists()))->toBeTrue();
    $this->as($h)->post('/setup/subject', ['code' => 'sci', 'name' => 'Science'])->assertRedirect();
    $this->as($h)->post('/setup/subject', ['code' => 'SCI', 'name' => 'Again'])->assertSessionHasErrors('code');
    $c = $w->in('a', fn () => SchoolClass::where('name', 'Grade 9 North')->first());
    $this->as($h)->post('/setup/class-teacher', ['school_class_id' => $c->id, 'user_id' => $w->a('teacher')->id])->assertRedirect();
    expect($w->in('a', fn () => ClassTeacher::where('school_class_id', $c->id)->exists()))->toBeTrue();
    $this->as($h)->post('/setup/class-teacher', ['school_class_id' => $c->id, 'user_id' => $w->b('teacher')->id])->assertNotFound(); // other school's staff
    $this->as($h)->post('/setup/class-teacher', ['school_class_id' => $w->b('c1')->id, 'user_id' => $w->a('teacher')->id])->assertNotFound();
    $this->as($h)->post('/setup/class-teacher', ['school_class_id' => $c->id, 'user_id' => $w->a('guardian')->id])->assertNotFound(); // not a teacher
    // learners
    $this->as($h)->post('/setup/student', ['admission_no' => 'N-77', 'first_name' => 'New', 'last_name' => 'L.', 'class_id' => $c->id, 'guardian_name' => 'Parent', 'guardian_email' => 'parent@a.test', 'relationship' => 'Father'])->assertRedirect();
    $this->as($h)->post('/setup/student', ['admission_no' => 'N-77', 'first_name' => 'Dup', 'last_name' => 'L.', 'class_id' => $c->id])->assertSessionHasErrors('admission_no');
    $this->as($h)->post('/setup/student', ['admission_no' => 'N-78', 'first_name' => 'A', 'last_name' => 'B', 'class_id' => $c->id, 'guardian_email' => 'b.guardian@t.test', 'guardian_name' => 'Imp'])->assertSessionHasErrors('guardian_email'); // belongs to school B
    $link = $w->in('a', fn () => GuardianLink::whereHas('student', fn ($q) => $q->where('admission_no', 'N-77'))->first());
    expect($link->verified_at)->toBeNull();
    $this->as($h)->post("/setup/guardian-links/{$link->id}/verify")->assertRedirect();
    expect($w->in('a', fn () => GuardianLink::find($link->id)->verified_by))->toBe($h->id);
    foreach (['teacher', 'guardian', 'counsellor', 'auditor'] as $who) {
        $this->as($w->a($who))->get('/setup')->assertForbidden();
        $this->as($w->a($who))->post('/setup/subject', ['code' => 'ZZ', 'name' => 'z'])->assertForbidden();
    }
    $this->as($w->a('admin'))->get('/setup')->assertOk(); // school admin may manage structure
});

it('grading scheme is editable per school via the UI, versioned, validated and never shown as official', function () {
    $w = $this->w;
    $h = $w->a('head');
    $this->as($h)->get('/setup')->assertSee('EXAMPLE scheme')->assertSee('Verify against official KNEC/KICD documents before use');
    $bad = ['name' => 'X', 'bands' => [['label' => 'A', 'min' => '50', 'weight' => '2'], ['label' => 'B', 'min' => '50', 'weight' => '1'], ['label' => 'C', 'min' => '0', 'weight' => '0']]];
    $this->as($h)->post('/setup/grading', $bad)->assertSessionHasErrors('bands.1.min');
    $good = ['name' => 'Our school scheme', 'bands' => [['label' => 'Exceeds', 'min' => '70', 'weight' => '3', 'description' => 'd'], ['label' => 'Meets', 'min' => '40', 'weight' => '2'], ['label' => 'Below', 'min' => '0', 'weight' => '1'], ['label' => '', 'min' => '', 'weight' => '']]];
    $good['bands'] = array_slice($good['bands'], 0, 3);
    $this->as($h)->post('/setup/grading', $good)->assertRedirect();
    $cur = $w->in('a', fn () => SchemeModel::where('current', true)->first());
    expect($cur->version)->toBe(2)->and($cur->is_example)->toBeFalse()->and(array_column($cur->bands, 'label'))->toBe(['Exceeds', 'Meets', 'Below']);
    expect($w->in('b', fn () => SchemeModel::where('current', true)->count()))->toBe(0); // B has not even created one: no leakage
    $this->as($h)->get('/setup')->assertSee('School-defined scheme')->assertDontSee('EXAMPLE scheme');
    $this->as($w->a('teacher'))->post('/setup/grading', $good)->assertForbidden();
});

it('refuses to start in production mode unless every go-live gate item is confirmed (real process, real boot)', function () {
    $env = fn (array $o) => array_merge(['APP_MODE' => 'production', 'APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:'], $o);
    $run = function (array $o) use ($env) {
        $p = new Process(['php', 'artisan', 'schoolpulse:demo-code', 'nobody@x.test'], base_path(), $env($o));
        $p->run();

        return [$p->getExitCode(), $p->getOutput().$p->getErrorOutput()];
    };
    [$code, $out] = $run([]);
    expect($code)->not->toBe(0)->and($out)->toContain('Refusing to start in production mode')->toContain('legal_review')->toContain('pentest');
    [$code, $out] = $run(['GOLIVE_LEGAL_REVIEW' => 'true', 'GOLIVE_GUARDIAN_CONSENT_PROCESS' => 'true', 'GOLIVE_DPO_APPOINTED' => 'true', 'GOLIVE_RETENTION_APPROVED' => 'true', 'GOLIVE_PENTEST' => 'false']);
    expect($out)->toContain('Refusing to start')->toContain('pentest')->not->toContain('legal_review');
    [$code, $out] = $run(['GOLIVE_LEGAL_REVIEW' => 'true', 'GOLIVE_GUARDIAN_CONSENT_PROCESS' => 'true', 'GOLIVE_DPO_APPOINTED' => 'true', 'GOLIVE_RETENTION_APPROVED' => 'true', 'GOLIVE_PENTEST' => 'true']);
    expect($out)->not->toContain('Refusing to start')->toContain('Disabled in production mode'); // boots; the demo helper is disabled in production
});

it('the demo seeder refuses to run in production mode', function () {
    config(['schoolpulse.mode' => 'production']);
    expect(fn () => (new Database\Seeders\DemoSeeder)->run())->toThrow(RuntimeException::class, 'never runs in production');
});

it('platform admins and all staff are required to use two-step', function () {
    expect(config('schoolpulse.mfa_roles'))->toContain('platform_admin', 'school_admin', 'head', 'deputy', 'teacher', 'case_manager', 'auditor')->not->toContain('guardian');
});
