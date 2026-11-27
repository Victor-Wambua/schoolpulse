<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\BreakGlassGrant;
use App\Models\ClassTeacher;
use App\Models\GuardianLink;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentNote;
use App\Models\SubjectAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Object-level authorisation for student data. Every student-data read goes through here. */
final class StudentAccess
{
    /** @return list<int> */
    public static function teacherClassIds(User $u): array
    {
        return array_values(array_unique(array_merge(
            ClassTeacher::where('user_id', $u->id)->pluck('school_class_id')->all(),
            SubjectAssignment::where('user_id', $u->id)->pluck('school_class_id')->all(),
        )));
    }

    public static function isClassTeacherOf(User $u, int $classId): bool
    {
        return ClassTeacher::where('user_id', $u->id)->where('school_class_id', $classId)->exists();
    }

    public static function classId(Student $s): ?int
    {
        return $s->currentEnrolment?->school_class_id;
    }

    /** Students this user may open WITHOUT break-glass. */
    public static function visible(User $u): Builder
    {
        $q = Student::query()->where('students.school_id', $u->school_id)->where('students.status', 'active');
        if ($u->isRole('head', 'deputy', 'case_manager')) {
            return $q;
        }
        if ($u->isRole('teacher')) {
            return $q->whereHas('currentEnrolment', fn ($e) => $e->whereIn('school_class_id', self::teacherClassIds($u)));
        }
        if ($u->isRole('guardian')) {
            return $q->whereIn('students.id', GuardianLink::where('user_id', $u->id)->whereNotNull('verified_at')->pluck('student_id'));
        }

        return $q->whereRaw('1 = 0');
    }

    public static function direct(User $u, Student $s): bool
    {
        if (! $u->active || $u->school_id === null || (int) $u->school_id !== (int) $s->school_id) {
            return false;
        }

        return self::visible($u)->whereKey($s->id)->exists() || ($s->status !== 'active' && $u->isLeader());
    }

    public static function hasBreakGlass(User $u, Student $s, string $scope): bool
    {
        return BreakGlassGrant::where('user_id', $u->id)->where('student_id', $s->id)->where('scope', $scope)->where('expires_at', '>', now())->exists();
    }

    /** Teachers/leaders may open another class's record only with break-glass; guardians never. */
    public static function canViewRecord(User $u, Student $s): bool
    {
        if (self::direct($u, $s)) {
            return true;
        }

        return $u->isRole('teacher') && (int) $u->school_id === (int) $s->school_id && self::hasBreakGlass($u, $s, 'record');
    }

    public static function canTakeAttendance(User $u, int $classId): bool
    {
        return $u->isLeader() || ($u->isRole('teacher') && self::isClassTeacherOf($u, $classId));
    }

    public static function canEnterMarks(User $u, int $classId, int $subjectId): bool
    {
        if ($u->isLeader()) {
            return true;
        }

        return $u->isRole('teacher') && (
            self::isClassTeacherOf($u, $classId)
            || SubjectAssignment::where('user_id', $u->id)->where('school_class_id', $classId)->where('subject_id', $subjectId)->exists()
        );
    }

    /** null = all subjects; otherwise the subject ids this user may see marks for. */
    public static function markSubjectIds(User $u, Student $s): ?array
    {
        if (! $u->isRole('teacher')) {
            return null;
        }
        $cid = self::classId($s);
        if ($cid && self::isClassTeacherOf($u, $cid)) {
            return null;
        }

        return SubjectAssignment::where('user_id', $u->id)->where('school_class_id', $cid)->pluck('subject_id')->all();
    }

    public static function canSeeRestrictedNotes(User $u, Student $s, ?StudentNote $note = null): bool
    {
        if ((int) $u->school_id !== (int) $s->school_id || ! $u->active) {
            return false;
        }
        if ($u->isRole('case_manager', 'school_admin')) {
            return true;
        }
        if ($note && (int) $note->author_id === $u->id) {
            return true;
        }

        return self::hasBreakGlass($u, $s, 'notes');
    }

    public static function canWriteNotes(User $u, Student $s): bool
    {
        return $u->isRole('teacher', 'head', 'deputy', 'case_manager') && self::canViewRecord($u, $s);
    }

    /** Guardian link row if the guardian may see this child. */
    public static function guardianLink(User $u, Student $s): ?GuardianLink
    {
        if (! $u->isRole('guardian') || ! $u->active) {
            return null;
        }

        return GuardianLink::where('user_id', $u->id)->where('student_id', $s->id)->whereNotNull('verified_at')->first();
    }

    /** Assessments this user may enter marks for. */
    public static function assessmentsFor(User $u): Builder
    {
        $q = Assessment::query();
        if ($u->isLeader()) {
            return $q;
        }
        if (! $u->isRole('teacher')) {
            return $q->whereRaw('1 = 0');
        }
        $ct = ClassTeacher::where('user_id', $u->id)->pluck('school_class_id');
        $pairs = SubjectAssignment::where('user_id', $u->id)->get(['school_class_id', 'subject_id']);

        return $q->where(function ($w) use ($ct, $pairs) {
            $w->whereIn('school_class_id', $ct);
            foreach ($pairs as $p) {
                $w->orWhere(fn ($x) => $x->where('school_class_id', $p->school_class_id)->where('subject_id', $p->subject_id));
            }
        });
    }

    /** Classes this user may take the register for. */
    public static function registerClasses(User $u): Collection
    {
        $q = SchoolClass::orderBy('grade')->orderBy('name');
        if ($u->isLeader()) {
            return $q->get();
        }
        if ($u->isRole('teacher')) {
            return $q->whereIn('id', ClassTeacher::where('user_id', $u->id)->pluck('school_class_id'))->get();
        }

        return collect();
    }
}
