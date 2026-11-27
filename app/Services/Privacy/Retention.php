<?php

namespace App\Services\Privacy;

use App\Models\AccessLog;
use App\Models\AttendanceRecord;
use App\Models\Document;
use App\Models\Flag;
use App\Models\Mark;
use App\Models\Message;
use App\Models\RetentionPolicy;
use App\Models\Student;
use App\Models\StudentNote;
use App\Models\User;

/**
 * Retention purge. Only policies that have been APPROVED by the school admin/DPO are enforced (shipped periods are unapproved placeholders).
 * Learners under legal hold are never touched. Dry-run reports counts without deleting.
 */
final class Retention
{
    public static function ensureDefaults(): void
    {
        foreach (config('schoolpulse.retention_defaults') as $type => $years) {
            RetentionPolicy::firstOrCreate(['data_type' => $type], ['years' => $years]);
        }
    }

    /** @return array<string,int> */
    public static function run(?User $by, bool $dryRun = true): array
    {
        $out = [];
        $held = Student::where('legal_hold', true)->pluck('id')->all();
        foreach (RetentionPolicy::whereNotNull('approved_at')->get() as $p) {
            $cut = now()->subYears($p->years);
            $n = 0;
            switch ($p->data_type) {
                case 'access_logs':
                    $q = AccessLog::where('created_at', '<', $cut);
                    $n = $dryRun ? $q->count() : $q->delete();
                    break;
                case 'messages':
                    $q = Message::where('created_at', '<', $cut)->whereNotIn('student_id', $held);
                    $n = $dryRun ? $q->count() : $q->delete();
                    break;
                case 'flags':
                    $q = Flag::whereIn('status', ['dismissed', 'cleared'])->where('computed_at', '<', $cut)->whereNotIn('student_id', $held);
                    $n = $dryRun ? $q->count() : $q->delete();
                    break;
                case 'attendance':
                    $q = AttendanceRecord::where('date', '<', $cut->toDateString())->whereNotIn('student_id', $held);
                    $n = $dryRun ? $q->count() : $q->delete();
                    break;
                case 'marks':
                    $q = Mark::whereHas('assessment', fn ($a) => $a->where('held_on', '<', $cut->toDateString()))->whereNotIn('student_id', $held);
                    $n = $dryRun ? $q->count() : $q->delete();
                    break;
                case 'notes':
                    $q = StudentNote::where('created_at', '<', $cut)->whereNotIn('student_id', $held);
                    $n = $dryRun ? $q->count() : $q->delete();
                    break;
                case 'documents':
                    $q = Document::where('created_at', '<', $cut)->whereNotIn('student_id', $held);
                    $n = $q->count();
                    if (! $dryRun) {
                        foreach ($q->get() as $d) {
                            DocumentService::delete($d);
                        }
                    }
                    break;
            }
            $out[$p->data_type] = $n;
        }
        // learners who left more than the longest approved period ago (and have no hold or open case) are removed
        $left = RetentionPolicy::whereNotNull('approved_at')->where('data_type', 'marks')->first();
        if ($left) {
            $q = Student::where('status', 'left')->where('legal_hold', false)->where('left_on', '<', now()->subYears($left->years)->toDateString());
            $out['left_learners'] = 0;
            foreach ($q->get() as $s) {
                if (StudentDeletion::blockers($s)) {
                    continue;
                }
                $out['left_learners']++;
                if (! $dryRun) {
                    StudentDeletion::execute($s, $by);
                }
            }
        }
        if (! $dryRun) {
            AccessLogger::audit($by, 'retention.purged', null, $out);
        }

        return $out;
    }
}
