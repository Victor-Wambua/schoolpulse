<?php

namespace App\Services\Notify;

use App\Models\AttendanceRegister;
use App\Models\GuardianLink;
use App\Models\Message;

/**
 * Guardian attendance notices. Sandbox only: messages are written to the message log (channel "email-sandbox"), nothing leaves the system.
 * Notices never contain the child's name or any attendance detail; they only say there is an update to view after sign-in.
 */
final class AttendanceNotifier
{
    public static function notifyRegister(AttendanceRegister $reg): void
    {
        $flagged = $reg->records()->whereIn('status', ['A', 'L'])->pluck('student_id');
        foreach (GuardianLink::with('guardian')->whereIn('student_id', $flagged)->whereNotNull('verified_at')->get() as $link) {
            $g = $link->guardian;
            if (! $g || ! $g->active) {
                continue;
            }
            $exists = Message::where('kind', 'attendance_notice')->where('student_id', $link->student_id)->where('guardian_user_id', $g->id)->whereDate('created_at', today())->exists();
            if ($exists) {
                continue;
            }
            $lang = $g->locale === 'sw' ? 'sw' : 'en';
            $body = __('guardian.notice_body', [], $lang);
            if ($link->consent_notify) {
                Message::create(['student_id' => $link->student_id, 'guardian_user_id' => $g->id, 'direction' => 'out', 'channel' => 'email-sandbox', 'kind' => 'attendance_notice',
                    'subject' => __('guardian.notice_subject', [], $lang), 'body' => $body, 'locale' => $lang, 'status' => 'sent', 'sent_at' => now()]);
            }
            if ($link->consent_sms) {
                $status = 'sent';
                $why = null;
                try {
                    app(SmsGateway::class)->send('guardian:'.$g->id, $body);
                } catch (\Throwable $e) {
                    $status = 'blocked';
                    $why = $e->getMessage();
                }
                Message::create(['student_id' => $link->student_id, 'guardian_user_id' => $g->id, 'direction' => 'out', 'channel' => 'sms-sandbox', 'kind' => 'attendance_notice',
                    'subject' => null, 'body' => $body, 'locale' => $lang, 'status' => $status, 'blocked_reason' => $why, 'sent_at' => $status === 'sent' ? now() : null]);
            }
        }
    }
}
