<?php

use App\Models\Assessment;
use App\Models\AttendanceRecord;
use App\Models\Student;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\Support\World;

beforeEach(fn () => $this->w = World::make());

/** @return array<string,class-string> table => model for every model in app/Models */
function modelsByTable(): array
{
    $out = [];
    foreach (File::files(app_path('Models')) as $f) {
        $class = 'App\\Models\\'.$f->getFilenameWithoutExtension();
        if (class_exists($class) && is_subclass_of($class, Illuminate\Database\Eloquent\Model::class)) {
            $out[(new $class)->getTable()] = $class;
        }
    }

    return $out;
}

it('every table with a school_id column belongs to a model that uses the single tenant scope (except users)', function () {
    $models = modelsByTable();
    foreach (Schema::getTables() as $t) {
        $name = $t['name'];
        if (! Schema::hasColumn($name, 'school_id') || in_array($name, ['users', 'sessions'], true)) {
            continue;
        }
        expect(isset($models[$name]))->toBeTrue("table $name has school_id but no model");
        expect(in_array(App\Models\Concerns\BelongsToSchool::class, class_uses_recursive($models[$name]), true))->toBeTrue("model for $name lacks the tenant scope");
    }
});

it('fails closed: with no tenant every tenant model returns nothing', function () {
    foreach (modelsByTable() as $table => $class) {
        if (in_array(App\Models\Concerns\BelongsToSchool::class, class_uses_recursive($class), true)) {
            Tenant::set(null);
            expect($class::count())->toBe(0, "$class leaked rows without a tenant");
        }
    }
});

it('returns only the current school\'s rows for every tenant model, in both directions', function () {
    $w = $this->w;
    foreach (modelsByTable() as $table => $class) {
        if (! in_array(App\Models\Concerns\BelongsToSchool::class, class_uses_recursive($class), true)) {
            continue;
        }
        $rawA = \DB::table($table)->where('school_id', $w->a->id)->count();
        $rawB = \DB::table($table)->where('school_id', $w->b->id)->count();
        expect(Tenant::run($w->a->id, fn () => $class::count()))->toBe($rawA, "$class (A)");
        expect(Tenant::run($w->b->id, fn () => $class::count()))->toBe($rawB, "$class (B)");
    }
});

it('refuses to write across tenants and refuses writes with no tenant', function () {
    $w = $this->w;
    expect(fn () => Tenant::run($w->a->id, fn () => Student::create(['school_id' => $w->b->id, 'admission_no' => 'X1', 'first_name' => 'A', 'last_name' => 'B'])))->toThrow(LogicException::class);
    expect(fn () => Student::create(['admission_no' => 'X2', 'first_name' => 'A', 'last_name' => 'B']))->toThrow(LogicException::class);
});

it('returns 404 when a school A user asks for a school B learner by id', function () {
    $bStudent = $this->w->b('s1');
    foreach (['a.teacher', 'a.head', 'a.counsellor'] as $who) {
        $u = User::where('email', $who.'@t.test')->first();
        $this->as($u)->get('/students/'.$bStudent->public_id)->assertNotFound();
        $this->as($u)->post('/students/'.$bStudent->public_id.'/notes', ['kind' => 'observation', 'body' => 'cross school write'])->assertNotFound();
        $this->as($u)->post('/students/'.$bStudent->public_id.'/break-glass', ['scope' => 'record', 'reason' => 'trying to cross schools now'])->assertNotFound();
        $this->as($u)->get('/reports/student/'.$bStudent->public_id)->assertNotFound();
    }
});

it('does not let a user act on another school\'s classes, assessments, cases or requests', function () {
    $w = $this->w;
    $bClass = $w->b('c1');
    $this->as($w->a('head'))->post('/attendance', ['class_id' => $bClass->id, 'date' => '2026-06-12', 'statuses' => [1 => 'P']])->assertNotFound();
    $bAssess = $w->in('b', fn () => World::assessment($w->x['b'], 'B test', $w->b('mat'), $bClass, $w->b('t2'), '2026-06-01', 40, [$w->b('s1')->id => 30]));
    $this->as($w->a('head'))->get('/marks/'.$bAssess->id)->assertNotFound();
});

it('keeps guardians within their own school and child', function () {
    $w = $this->w;
    $this->as($w->a('guardian'))->get('/family/home?child='.$w->b('s1')->public_id)->assertNotFound();
});

it('keeps rule configuration and grading scheme per school', function () {
    $w = $this->w;
    $w->in('a', fn () => \App\Services\Rules\RuleConfigs::update($w->a('head'), 'R2', ['pct' => 80, 'min_days' => 5], true));
    $a = $w->in('a', fn () => \App\Services\Rules\RuleConfigs::current()['R2']['params']['pct']);
    $b = $w->in('b', fn () => \App\Services\Rules\RuleConfigs::current()['R2']['params']['pct']);
    expect($a)->toBe(80)->and($b)->toBe(90);
});

it('does not let the platform admin read any learner data', function () {
    $w = $this->w;
    $p = $w->x['platform'];
    expect($p->school_id)->toBeNull();
    $this->as($p)->get('/students/'.$w->a('s1')->public_id)->assertForbidden();
    $this->as($p)->get('/students')->assertForbidden();
    $this->as($p)->get('/review')->assertForbidden();
    $this->as($p)->get('/reports')->assertForbidden();
    $this->as($p)->get('/privacy/log')->assertForbidden();
    $this->as($p)->get('/platform/schools')->assertOk();
    expect(Student::count())->toBe(0); // no tenant context
});
