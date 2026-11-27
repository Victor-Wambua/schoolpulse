<?php

namespace App\Services\Ai;

use App\Models\AiDraft;
use App\Models\GuardianLink;
use App\Models\Message;
use App\Models\Student;
use App\Models\StudentNote;
use App\Models\User;
use App\Services\Privacy\AccessLogger;
use App\Services\StudentAccess;

/** Human-in-the-loop workflow: generate (draft) -> teacher edits and accepts -> (separately) approve & send. Everything is logged. */
final class DraftService
{
    public static function generate(User $by, Student $s, string $kind, bool $llm = false): AiDraft
    {
        abort_unless(StudentAccess::canViewRecord($by, $s), 403);
        if ($kind === 'guardian_message') {
            $r = DraftGenerator::guardianMessage($s, $by, $by->locale === 'sw' ? 'sw' : 'en');
        } else {
            $r = $llm ? LlmDraftGenerator::generate($s, $by) : DraftGenerator::teacherSummary($s, $by);
        }
        $draft = AiDraft::create(['student_id' => $s->id, 'user_id' => $by->id, 'kind' => $kind, 'generator' => $llm ? 'llm' : 'deterministic', 'body' => $r['body'], 'sources' => $r['sources'], 'status' => 'draft']);
        AccessLogger::record($by, $s, 'ai_draft.generated:'.$kind);

        return $draft;
    }

    /** Teacher accepts (optionally edited) text. Teacher summaries become a normal note; guardian messages become an UNSENT draft message. */
    public static function accept(User $by, AiDraft $d, string $finalText): StudentNote|Message
    {
        abort_unless($d->user_id === $by->id && $d->status === 'draft', 403);
        $text = OutputGuard::assertClean(trim($finalText));
        if (mb_strlen($text) < 10) {
            throw new \InvalidArgumentException('Draft text is too short.');
        }
        $d->update(['status' => 'accepted', 'accepted_by' => $by->id, 'accepted_at' => now()]);
        AccessLogger::record($by, $d->student, 'ai_draft.accepted:'.$d->kind);
        if ($d->kind === 'teacher_summary') {
            return StudentNote::create(['student_id' => $d->student_id, 'author_id' => $by->id, 'kind' => 'observation', 'body' => $text, 'restricted' => false]);
        }
        $link = GuardianLink::where('student_id', $d->student_id)->whereNotNull('verified_at')->orderBy('id')->first();

        return Message::create([
            'student_id' => $d->student_id, 'guardian_user_id' => $link?->user_id, 'direction' => 'out', 'channel' => 'email-sandbox', 'kind' => 'ai_draft',
            'subject' => __('guardian.notice_subject'), 'body' => $text, 'locale' => $by->locale === 'sw' ? 'sw' : 'en', 'status' => 'draft', 'created_by' => $by->id, 'ai_draft_id' => $d->id,
        ]);
    }

    public static function discard(User $by, AiDraft $d): void
    {
        abort_unless($d->user_id === $by->id && $d->status === 'draft', 403);
        $d->update(['status' => 'discarded']);
        AccessLogger::record($by, $d->student, 'ai_draft.discarded');
    }

    /** Explicit second step. Blocked without guardian consent. */
    public static function approveAndSend(User $by, Message $m): Message
    {
        abort_unless($m->status === 'draft' && $m->direction === 'out', 403);
        $student = Student::findOrFail($m->student_id);
        abort_unless(StudentAccess::canViewRecord($by, $student), 403);
        $link = GuardianLink::where('student_id', $m->student_id)->where('user_id', $m->guardian_user_id)->whereNotNull('verified_at')->first();
        if (! $link || ! $link->consent_notify) {
            $m->update(['status' => 'blocked', 'blocked_reason' => 'Guardian has not agreed to receive messages.']);

            return $m;
        }
        $m->update(['status' => 'sent', 'approved_by' => $by->id, 'sent_at' => now()]);
        AccessLogger::record($by, $student, 'message.sent');

        return $m;
    }
}
