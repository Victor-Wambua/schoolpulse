<?php

use App\Models\Assessment;
use App\Models\Intervention;
use App\Models\Student;
use App\Models\User;
use App\Support\Tenant;
use Database\Seeders\DemoSeeder;
use Illuminate\Routing\Middleware\ThrottleRequests;

/** Renders every screen for every role against the seeded synthetic school; any template or query error fails here. */
beforeEach(function () {
    $this->seed(DemoSeeder::class);
    Tenant::set(1);
    $this->sid = Student::where('admission_no', 'S-0404')->first()->public_id;
    $this->cid = Intervention::first()->public_id;
    $this->aid = Assessment::first()->id;
    Tenant::set(null);
});

function who(string $email): User
{
    return User::where('email', $email)->firstOrFail();
}

it('renders the screens for each role', function () {
    $plan = [
        'mwangi@kilele.test' => ['/today', '/attendance', '/marks', "/marks/{$this->aid}", '/review', '/cases', "/cases/{$this->cid}", '/students', "/students/{$this->sid}", '/reports', "/reports/student/{$this->sid}", '/settings', '/inbox'],
        'head@kilele.test' => ['/dashboard', '/dashboard?tab=classes', '/dashboard?tab=subjects', '/dashboard?tab=cohorts', '/review', '/cases', '/reports', '/import', '/rules', '/setup', '/privacy/log', "/students/{$this->sid}", '/attendance'],
        'counsellor@kilele.test' => ['/review', '/cases', '/students', "/students/{$this->sid}", '/reports', '/privacy/log'],
        'admin@kilele.test' => ['/privacy/log', '/requests', '/retention', '/users', '/setup'],
        'auditor@kilele.test' => ['/privacy/log', '/reports'],
        'guardian1@kilele.test' => ['/family/home', '/family/progress', '/family/plan', '/family/messages', '/family/permissions'],
        'platform@schoolpulse.test' => ['/platform/schools'],
    ];
    foreach ($plan as $email => $urls) {
        foreach ($urls as $url) {
            $this->as(who($email))->get($url)->assertOk();
        }
    }
});

it('renders reports of every type and CSV', function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    $head = who('head@kilele.test');
    foreach (['class&class_id=1', 'subject&subject_id=1', 'cohort', 'attendance', 'intervention&purpose=Termly+review'] as $q) {
        $this->as($head)->get("/reports/run?type={$q}")->assertOk();
        $this->as($head)->get("/reports/run?type={$q}&format=csv")->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
    $this->as($head)->get("/reports/run?type=student&student={$this->sid}&purpose=Guardian+meeting")->assertOk();
});

it('serves the health endpoint without personal data', function () {
    $r = $this->getJson('/health')->assertOk()->assertJson(['status' => 'ok', 'database' => 'ok']);
    expect(json_encode($r->json()))->not->toContain('Kilele');
});
