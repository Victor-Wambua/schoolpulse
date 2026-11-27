<?php

namespace App\Providers;

use App\Services\Notify\NullSmsGateway;
use App\Services\Notify\SmsGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public const GATE_LABELS = [
        'legal_review' => 'Legal review completed (Data Protection Act 2019 and education/child-protection law)',
        'guardian_consent_process' => 'Guardian consent process designed and approved',
        'dpo_appointed' => 'Data protection officer appointed',
        'retention_approved' => 'Retention policy approved',
        'pentest' => 'Independent penetration test completed',
    ];

    public function register(): void
    {
        $this->app->bind(SmsGateway::class, NullSmsGateway::class);
    }

    public function boot(): void
    {
        self::assertGoLiveGate(config('schoolpulse.mode'), config('schoolpulse.go_live_gate'));

        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('mfa', fn (Request $r) => Limit::perMinute(5)->by(($r->user()?->id ?? 'g').'|'.$r->ip()));
        RateLimiter::for('exports', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?? $r->ip()));
        RateLimiter::for('uploads', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?? $r->ip()));
    }

    /** Refuse to start in 'production' mode until every go-live gate item has been confirmed. */
    public static function assertGoLiveGate(string $mode, array $gate): void
    {
        if ($mode !== 'production') {
            return;
        }
        $missing = array_keys(array_filter($gate, fn ($v) => ! filter_var($v, FILTER_VALIDATE_BOOLEAN)));
        if ($missing) {
            throw new \RuntimeException("Refusing to start in production mode. Go-live gate not satisfied: ".implode(', ', $missing).'. See docs/GO-LIVE-GATE.md.');
        }
    }
}
