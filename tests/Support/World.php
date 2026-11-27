<?php

namespace Tests\Support;

use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AttendanceRecord;
use App\Models\AttendanceRegister;
use App\Models\ClassTeacher;
use App\Models\Enrolment;
use App\Models\GuardianLink;
use App\Models\Mark;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\Term;
use App\Models\User;
use App\Services\Totp;
use App\Support\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Hash;

/** Small, fully synthetic two-school world for tests. Dates assume "now" = Friday 2026-06-12. */
final class World
{
    public School $a;

    public School $b;

    /** @var array<string,mixed> */
    public array $x = [];

    public static function make(): self
    {
        $w = new self;
        $w->a = School::create(['name' => 'Alpha Test School', 'code' => 'alpha']);
        $w->b = School::create(['name' => 'Bravo Test School', 'code' => 'bravo']);
        $w->x['platform'] = self::user(null, 'platform_admin', 'platform');
        $w->school($w->a, 'a');
        $w->school($w->b, 'b');

        return $w;
    }

    public static function user(?int $school, string $role, string $key, ?string $name = null): User
    {
        $u = User::forceCreate(['school_id' => $school, 'name' => $name ?? ucfirst($key).' User', 'email' => $key.'@t.test', 'password' => Hash::make('Correct-horse-battery-9'), 'role' => $role]);
        if ($role !== 'guardian') {
            $u->forceFill(['mfa_secret' => Totp::generateSecret(), 'mfa_confirmed_at' => now()])->save();
        }

        return $u;
    }

    private function school(School $s, string $p): void
    {
        Tenant::run($s->id, function () use ($s, $p) {
            $year = AcademicYear::create(['name' => '2026', 'current' => true]);
            $t1 = Term::create(['academic_year_id' => $year->id, 'name' => 'Term 1', 'seq' => 1, 'starts_on' => '2026-01-05', 'ends_on' => '2026-04-03']);
            $t2 = Term::create(['academic_year_id' => $year->id, 'name' => 'Term 2', 'seq' => 2, 'starts_on' => '2026-04-27', 'ends_on' => '2026-08-07']);
            $c1 = SchoolClass::create(['academic_year_id' => $year->id, 'grade' => 8, 'stream' => 'East', 'name' => 'Grade 8 East']);
            $c2 = SchoolClass::create(['academic_year_id' => $year->id, 'grade' => 8, 'stream' => 'West', 'name' => 'Grade 8 West']);
            $mat = Subject::create(['code' => 'MAT', 'name' => 'Mathematics']);
            $eng = Subject::create(['code' => 'ENG', 'name' => 'English']);
            $u = fn ($role, $k) => self::user($s->id, $role, $p.'.'.$k);
            $x = [
                'year' => $year, 't1' => $t1, 't2' => $t2, 'c1' => $c1, 'c2' => $c2, 'mat' => $mat, 'eng' => $eng,
                'admin' => $u('school_admin', 'admin'), 'head' => $u('head', 'head'), 'deputy' => $u('deputy', 'deputy'), 'teacher' => $u('teacher', 'teacher'), 'teacher2' => $u('teacher', 'teacher2'),
                'subject' => $u('teacher', 'subject'), 'counsellor' => $u('case_manager', 'counsellor'), 'auditor' => $u('auditor', 'auditor'),
                'guardian' => $u('guardian', 'guardian'), 'guardian2' => $u('guardian', 'guardian2'),
            ];
            ClassTeacher::create(['school_class_id' => $c1->id, 'user_id' => $x['teacher']->id]);
            ClassTeacher::create(['school_class_id' => $c2->id, 'user_id' => $x['teacher2']->id]);
            SubjectAssignment::create(['school_class_id' => $c1->id, 'subject_id' => $mat->id, 'user_id' => $x['subject']->id]);
            foreach ([[1, 'S'.$p.'1', $c1], [2, 'S'.$p.'2', $c1], [3, 'S'.$p.'3', $c1], [4, 'S'.$p.'4', $c2], [5, 'S'.$p.'5', $c2]] as [$i, $adm, $c]) {
                $st = Student::create(['admission_no' => strtoupper($adm), 'first_name' => ['Zed', 'Yan', 'Xia', 'Wen', 'Vox'][$i - 1].$p, 'last_name' => 'Q.']);
                Enrolment::create(['student_id' => $st->id, 'school_class_id' => $c->id, 'academic_year_id' => $year->id]);
                $x['s'.$i] = $st;
            }
            GuardianLink::create(['user_id' => $x['guardian']->id, 'student_id' => $x['s1']->id, 'verified_at' => now(), 'consent_notify' => true, 'consent_results' => true, 'consent_plan' => true]);
            GuardianLink::create(['user_id' => $x['guardian2']->id, 'student_id' => $x['s2']->id, 'verified_at' => now(), 'consent_notify' => false, 'consent_results' => true]);
            $this->x[$p] = $x;
        });
    }

    /** Convenience accessor: $w->a('teacher'), $w->b('s1'). */
    public function a(string $k): mixed
    {
        return $this->x['a'][$k];
    }

    public function b(string $k): mixed
    {
        return $this->x['b'][$k];
    }

    /** Add an assessment (submitted) with marks: [student => score|null for absent|'excused']. */
    public static function assessment(array $x, string $name, $subject, $class, $term, string $date, float $max, array $marks, bool $submitted = true): Assessment
    {
        $a = Assessment::create(['term_id' => $term->id, 'school_class_id' => $class->id, 'subject_id' => $subject->id, 'name' => $name, 'max_score' => $max, 'held_on' => $date, 'submitted_at' => $submitted ? $date.' 12:00:00' : null]);
        foreach ($marks as $sid => $v) {
            Mark::create(['assessment_id' => $a->id, 'student_id' => $sid, 'score' => is_numeric($v) ? $v : null, 'status' => is_numeric($v) ? 'scored' : ($v === 'excused' ? 'excused' : 'absent')]);
        }

        return $a;
    }

    /** Add attendance for a student on consecutive weekdays ending at $end (backwards). Codes oldest first. */
    public static function attendance(array $x, $class, $term, $student, array $codes, string $end = '2026-06-12'): void
    {
        $d = CarbonImmutable::parse($end);
        $days = [];
        while (count($days) < count($codes)) {
            if (! $d->isWeekend()) {
                array_unshift($days, $d);
            }
            $d = $d->subDay();
        }
        foreach ($days as $i => $day) {
            $reg = AttendanceRegister::firstOrCreate(['school_class_id' => $class->id, 'date' => $day->toDateString()], ['term_id' => $term->id, 'submitted_at' => $day->setTime(8, 0)]);
            AttendanceRecord::create(['attendance_register_id' => $reg->id, 'student_id' => $student->id, 'status' => $codes[$i], 'date' => $day->toDateString()]);
        }
    }

    /** Run a closure inside school A's (default) or B's tenant context. */
    public function in(string $school, \Closure $fn): mixed
    {
        return Tenant::run($school === 'b' ? $this->b->id : $this->a->id, $fn);
    }
}
