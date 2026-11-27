<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ClassTeacher;
use App\Models\Enrolment;
use App\Models\GuardianLink;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\Term;
use App\Models\User;
use App\Services\GradingScheme;
use App\Services\Privacy\AccessLogger;
use App\Services\SchoolContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SetupController extends Controller
{
    public function index()
    {
        return view('staff.setup', [
            'years' => AcademicYear::orderByDesc('id')->get(), 'terms' => Term::with('year')->orderBy('starts_on')->get(), 'classes' => SchoolClass::orderBy('grade')->orderBy('name')->get(),
            'subjects' => Subject::orderBy('name')->get(), 'teachers' => User::where('school_id', auth()->user()->school_id)->where('role', 'teacher')->orderBy('name')->get(),
            'classTeachers' => ClassTeacher::all()->groupBy('school_class_id'), 'assignments' => SubjectAssignment::all(), 'scheme' => GradingScheme::current(),
            'pending' => GuardianLink::with(['guardian', 'student'])->whereNull('verified_at')->get(), 'year' => SchoolContext::year(),
        ]);
    }

    public function year(Request $r)
    {
        $d = $r->validate(['name' => ['required', 'string', 'max:40'], 'current' => ['nullable', 'boolean']]);
        if ($d['current'] ?? false) {
            AcademicYear::where('current', true)->update(['current' => false]);
        }
        AcademicYear::create(['name' => $d['name'], 'current' => (bool) ($d['current'] ?? false)]);

        return back()->with('status', 'Academic year added.');
    }

    public function term(Request $r)
    {
        $d = $r->validate(['academic_year_id' => ['required', 'integer'], 'name' => ['required', 'string', 'max:40'], 'seq' => ['required', 'integer', 'between:1,4'], 'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after:starts_on']]);
        AcademicYear::findOrFail($d['academic_year_id']);
        Term::create($d);

        return back()->with('status', 'Term added.');
    }

    public function schoolClass(Request $r)
    {
        $d = $r->validate(['academic_year_id' => ['required', 'integer'], 'grade' => ['required', 'integer', 'between:1,12'], 'stream' => ['nullable', 'string', 'max:40']]);
        AcademicYear::findOrFail($d['academic_year_id']);
        SchoolClass::create($d + ['name' => 'Grade '.$d['grade'].(($d['stream'] ?? '') !== '' ? ' '.$d['stream'] : '')]);

        return back()->with('status', 'Class added.');
    }

    public function subject(Request $r)
    {
        $d = $r->validate(['code' => ['required', 'alpha_num', 'max:10'], 'name' => ['required', 'string', 'max:60']]);
        $d['code'] = strtoupper($d['code']);
        if (Subject::where('code', $d['code'])->exists()) {
            throw ValidationException::withMessages(['code' => 'That subject code already exists.']);
        }
        Subject::create($d);

        return back()->with('status', 'Subject added.');
    }

    public function classTeacher(Request $r)
    {
        $d = $r->validate(['school_class_id' => ['required', 'integer'], 'user_id' => ['required', 'integer']]);
        $c = SchoolClass::findOrFail($d['school_class_id']);
        $t = User::where('school_id', $r->user()->school_id)->where('role', 'teacher')->findOrFail($d['user_id']);
        ClassTeacher::firstOrCreate(['school_class_id' => $c->id, 'user_id' => $t->id]);
        AccessLogger::audit($r->user(), 'class_teacher.assigned', (string) $c->id);

        return back()->with('status', 'Class teacher assigned.');
    }

    public function subjectAssignment(Request $r)
    {
        $d = $r->validate(['school_class_id' => ['required', 'integer'], 'subject_id' => ['required', 'integer'], 'user_id' => ['required', 'integer']]);
        $c = SchoolClass::findOrFail($d['school_class_id']);
        $s = Subject::findOrFail($d['subject_id']);
        $t = User::where('school_id', $r->user()->school_id)->where('role', 'teacher')->findOrFail($d['user_id']);
        SubjectAssignment::firstOrCreate(['school_class_id' => $c->id, 'subject_id' => $s->id, 'user_id' => $t->id]);
        AccessLogger::audit($r->user(), 'subject_assignment.created', (string) $c->id);

        return back()->with('status', 'Subject teacher assigned.');
    }

    public function grading(Request $r)
    {
        $d = $r->validate(['name' => ['required', 'string', 'max:120'], 'bands' => ['required', 'array']]);
        GradingScheme::update($r->user(), $d['name'], $d['bands']);

        return back()->with('status', 'Grading scheme saved as a new version. Reports show which version they used.');
    }

    public function student(Request $r)
    {
        $d = $r->validate(['admission_no' => ['required', 'regex:#^[A-Za-z0-9\-/]{1,30}$#'], 'first_name' => ['required', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'], 'class_id' => ['required', 'integer'],
            'guardian_name' => ['nullable', 'string', 'max:100', 'required_with:guardian_email'], 'guardian_email' => ['nullable', 'email', 'max:190'], 'relationship' => ['nullable', 'string', 'max:30']]);
        $class = SchoolClass::findOrFail($d['class_id']);
        if (Student::where('admission_no', $d['admission_no'])->exists()) {
            throw ValidationException::withMessages(['admission_no' => 'That admission number already exists.']);
        }
        $s = Student::create(['admission_no' => $d['admission_no'], 'first_name' => $d['first_name'], 'last_name' => $d['last_name']]);
        Enrolment::create(['student_id' => $s->id, 'school_class_id' => $class->id, 'academic_year_id' => $class->academic_year_id]);
        if (! empty($d['guardian_email'])) {
            $email = mb_strtolower($d['guardian_email']);
            $g = User::where('email', $email)->first();
            if ($g && ((int) $g->school_id !== (int) $r->user()->school_id || $g->role !== 'guardian')) {
                throw ValidationException::withMessages(['guardian_email' => 'That email cannot be used for a guardian account.']);
            }
            $g ??= User::forceCreate(['school_id' => $r->user()->school_id, 'name' => $d['guardian_name'], 'email' => $email, 'password' => Hash::make(Str::random(32)), 'role' => 'guardian', 'must_change_password' => true]);
            GuardianLink::create(['user_id' => $g->id, 'student_id' => $s->id, 'relationship' => $d['relationship'] ?: 'guardian']);
        }
        AccessLogger::audit($r->user(), 'student.created', (string) $s->id);

        return back()->with('status', 'Learner added. Verify the guardian link below before they can sign in to see anything.');
    }

    public function verify(Request $r, GuardianLink $link)
    {
        $link->update(['verified_at' => now(), 'verified_by' => $r->user()->id]);
        AccessLogger::audit($r->user(), 'guardian_link.verified', (string) $link->id);

        return back()->with('status', 'Guardian link verified (identity checked by the school).');
    }
}
