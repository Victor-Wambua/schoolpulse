<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\AttendanceRegister;
use App\Models\Enrolment;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\User;
use App\Services\Notify\AttendanceNotifier;
use App\Services\Privacy\AccessLogger;
use App\Services\Rules\FlagService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AttendanceService
{
    public const CODES = ['P', 'L', 'A', 'E'];

    /** @param array<int|string,string> $statuses student_id => code (missing = P) */
    public static function submit(User $u, SchoolClass $class, CarbonImmutable $date, array $statuses): AttendanceRegister
    {
        if (! StudentAccess::canTakeAttendance($u, $class->id)) {
            abort(403);
        }
        if ($date->isFuture() && ! $date->isToday()) {
            throw ValidationException::withMessages(['date' => 'The register date cannot be in the future.']);
        }
        if ($date->isWeekend()) {
            throw ValidationException::withMessages(['date' => 'School days are Monday to Friday.']);
        }
        $term = SchoolContext::term($date);
        if (! $term || ! $date->between($term->starts_on, $term->ends_on)) {
            throw ValidationException::withMessages(['date' => 'That date is outside every term.']);
        }
        $enrolled = Enrolment::where('school_class_id', $class->id)->whereHas('student', fn ($q) => $q->where('status', 'active'))->pluck('student_id')->all();
        foreach ($statuses as $sid => $code) {
            if (! in_array((int) $sid, $enrolled, true)) {
                throw ValidationException::withMessages(['statuses' => 'A learner is not in this class.']);
            }
            if (! in_array($code, self::CODES, true)) {
                throw ValidationException::withMessages(['statuses' => 'Unknown attendance status.']);
            }
        }

        return DB::transaction(function () use ($u, $class, $date, $statuses, $enrolled, $term) {
            $register = AttendanceRegister::where('school_class_id', $class->id)->where('date', $date->toDateString())->first();
            $edit = $register !== null;
            $register ??= new AttendanceRegister(['school_class_id' => $class->id, 'date' => $date->toDateString()]);
            $register->fill(['term_id' => $term->id, 'taken_by' => $u->id, 'submitted_at' => now()])->save();
            foreach ($enrolled as $sid) {
                AttendanceRecord::updateOrCreate(
                    ['attendance_register_id' => $register->id, 'student_id' => $sid],
                    ['status' => $statuses[$sid] ?? 'P', 'date' => $date->toDateString()],
                );
            }
            AccessLogger::audit($u, $edit ? 'attendance.edited' : 'attendance.submitted', (string) $class->id, ['date' => $date->toDateString()]);
            FlagService::syncClass($class->id, $date);
            AttendanceNotifier::notifyRegister($register);

            return $register;
        });
    }

    /** @return array{P:int,L:int,A:int,E:int,days:int,rate:?float} */
    public static function summary(int $studentId, ?int $termId = null): array
    {
        $q = AttendanceRecord::where('student_id', $studentId);
        if ($termId) {
            $t = Term::find($termId);
            $q->whereBetween('date', [$t->starts_on->toDateString(), $t->ends_on->toDateString()]);
        }
        $c = $q->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status')->all();
        $out = ['P' => (int) ($c['P'] ?? 0), 'L' => (int) ($c['L'] ?? 0), 'A' => (int) ($c['A'] ?? 0), 'E' => (int) ($c['E'] ?? 0)];
        $days = array_sum($out);

        return $out + ['days' => $days, 'rate' => $days ? round(($out['P'] + $out['L']) / $days * 100, 1) : null];
    }
}
