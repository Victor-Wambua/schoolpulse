<?php

namespace App\Services\Privacy;

use App\Models\Document;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class StudentDeletion
{
    /** @return list<string> reasons deletion is blocked (legal hold, open case) */
    public static function blockers(Student $s): array
    {
        $b = [];
        if ($s->legal_hold) {
            $b[] = 'Legal hold: '.($s->legal_hold_note ?: 'no note recorded');
        }
        if ($s->interventions()->where('status', 'open')->exists()) {
            $b[] = 'An open support case exists; close it first.';
        }

        return $b;
    }

    /** Hard-deletes the learner and dependent rows. Access-log rows are kept (they hold no names). */
    public static function execute(Student $s, ?User $by): void
    {
        if ($b = self::blockers($s)) {
            throw new \DomainException(implode(' ', $b));
        }
        DB::transaction(function () use ($s, $by) {
            foreach (Document::where('student_id', $s->id)->get() as $d) {
                DocumentService::delete($d);
            }
            $counts = ['marks' => $s->marks()->count(), 'attendance' => $s->attendanceRecords()->count(), 'notes' => $s->notes()->count()];
            $id = $s->id;
            $s->delete();
            AccessLogger::audit($by, 'student.deleted', (string) $id, $counts);
        });
    }
}
