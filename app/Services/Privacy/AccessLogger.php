<?php

namespace App\Services\Privacy;

use App\Models\AccessLog;
use App\Models\Student;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;

final class AccessLogger
{
    public static function record(User $u, ?Student $s, string $action, ?string $reason = null, bool $breakGlass = false, bool $denied = false): AccessLog
    {
        return AccessLog::create([
            'school_id' => $u->school_id,
            'user_id' => $u->id,
            'user_role' => $u->role,
            'student_id' => $s?->id,
            'action' => $action,
            'reason' => $reason,
            'break_glass' => $breakGlass,
            'denied' => $denied,
            'unusual' => $breakGlass || $denied,
        ]);
    }

    /** Non-student audit trail (configuration, exports, retention). Never stores child names. */
    public static function audit(?User $u, string $action, ?string $subject = null, array $meta = []): void
    {
        DB::table('audit_events')->insert([
            'school_id' => $u?->school_id ?? Tenant::id(), 'user_id' => $u?->id, 'action' => $action, 'subject' => $subject,
            'meta' => json_encode($meta), 'created_at' => now(),
        ]);
    }
}
