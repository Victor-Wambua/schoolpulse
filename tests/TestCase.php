<?php

namespace Tests;

use App\Support\Tenant;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Tenant::set(null);
        Carbon::setTestNow('2026-06-12 09:00:00'); // a Friday, inside Term 2 of the test calendar
        CarbonImmutable::setTestNow('2026-06-12 09:00:00');
    }

    protected function tearDown(): void
    {
        Tenant::set(null);
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    /** Act as a user who has passed password and two-step sign-in. */
    protected function as($user): static
    {
        return $this->actingAs($user)->withSession(['mfa_ok' => true, 'last_activity' => time()]);
    }
}
