<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\Enrolment;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Services\MarksService;
use App\Services\Privacy\AccessLogger;
use App\Services\SchoolContext;
use App\Services\StudentAccess;
use Illuminate\Http\Request;

class MarksController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();
        $term = SchoolContext::term();
        $list = StudentAccess::assessmentsFor($u)->with(['subject', 'schoolClass', 'term'])->orderByDesc('held_on')->limit(60)->get();
        $classes = $u->isLeader() ? SchoolClass::orderBy('name')->get() : SchoolClass::whereIn('id', StudentAccess::teacherClassIds($u))->get();

        return view('staff.marks-index', [
            'list' => $list, 'classes' => $classes, 'subjects' => Subject::orderBy('name')->get(),
            'terms' => Term::orderByDesc('starts_on')->get(), 'term' => $term,
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['class_id' => ['required', 'integer'], 'subject_id' => ['required', 'integer'], 'term_id' => ['required', 'integer'], 'name' => ['required', 'string', 'max:120'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:1000'], 'held_on' => ['required', 'date']]);
        $class = SchoolClass::findOrFail($d['class_id']);
        Subject::findOrFail($d['subject_id']);
        $a = MarksService::createAssessment($r->user(), $class, $d);

        return redirect()->route('marks.show', $a)->with('status', 'Assessment created. Enter marks below.');
    }

    public function show(Request $r, Assessment $assessment)
    {
        abort_unless(StudentAccess::canEnterMarks($r->user(), $assessment->school_class_id, $assessment->subject_id), 403);
        AccessLogger::record($r->user(), null, 'marks.grid_viewed');
        $ids = Enrolment::where('school_class_id', $assessment->school_class_id)->pluck('student_id');
        $students = Student::whereIn('id', $ids)->where('status', 'active')->orderBy('admission_no')->get();
        $marks = Mark::where('assessment_id', $assessment->id)->get()->keyBy('student_id');
        $cells = [];
        foreach ($students as $s) {
            $m = $marks->get($s->id);
            $cells[$s->id] = old('cells.'.$s->id, $m ? ($m->status === 'scored' ? rtrim(rtrim(number_format($m->score, 1, '.', ''), '0'), '.') : ($m->status === 'absent' ? 'ABS' : 'EXC')) : '');
        }

        return view('staff.marks-grid', ['a' => $assessment->load(['subject', 'schoolClass']), 'students' => $students, 'cells' => $cells, 'stats' => MarksService::stats($assessment), 'cellErrors' => session('grid_errors', [])]);
    }

    public function save(Request $r, Assessment $assessment)
    {
        $d = $r->validate(['cells' => ['required', 'array', 'max:200'], 'cells.*' => ['nullable', 'string', 'max:10']]);
        $submit = $r->input('action') === 'submit';
        $errors = MarksService::save($r->user(), $assessment, $d['cells'], $submit);
        if ($errors) {
            return back()->withInput()->with('grid_errors', $errors)->withErrors(['grid' => count($errors).' row(s) need attention. Nothing was submitted.']);
        }

        return redirect()->route('marks.show', $assessment)->with('status', $submit ? 'Marks submitted. Flags were recalculated using the school rules; nothing is shared with guardians automatically.' : 'Draft saved.');
    }
}
