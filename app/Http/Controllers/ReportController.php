<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Services\Privacy\AccessLogger;
use App\Services\Reports\Csv;
use App\Services\Reports\ReportBuilder;
use App\Services\StudentAccess;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();

        return view('staff.reports', [
            'types' => array_filter(ReportBuilder::TYPES, fn ($l, $k) => ReportBuilder::allowed($u, $k), ARRAY_FILTER_USE_BOTH),
            'classes' => SchoolClass::orderBy('name')->get()->filter(fn ($c) => $u->isLeader() || $u->isRole('auditor') || in_array($c->id, StudentAccess::teacherClassIds($u))),
            'subjects' => Subject::orderBy('name')->get(), 'terms' => Term::orderByDesc('starts_on')->get(),
        ]);
    }

    public function student(Request $request, Student $student)
    {
        abort_unless(ReportBuilder::allowed($request->user(), 'student') && StudentAccess::canViewRecord($request->user(), $student), 403);

        AccessLogger::record($request->user(), $student, 'report.student_form');

        return view('staff.report-purpose', ['student' => $student, 'terms' => Term::orderByDesc('starts_on')->get()]);
    }

    public function run(Request $r)
    {
        $d = $r->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(ReportBuilder::TYPES))], 'format' => ['nullable', 'in:html,csv'], 'term_id' => ['nullable', 'integer'],
            'class_id' => ['nullable', 'integer'], 'subject_id' => ['nullable', 'integer'], 'student' => ['nullable', 'string', 'size:26'], 'purpose' => ['nullable', 'string', 'min:5', 'max:200'],
        ]);
        if (in_array($d['type'], ReportBuilder::LEARNER_LEVEL, true) && empty($d['purpose'])) {
            return back()->withErrors(['purpose' => 'Learner-level reports need a stated purpose (at least 5 characters). It is recorded in the access log.']);
        }
        $csv = ($d['format'] ?? 'html') === 'csv';
        $rep = ReportBuilder::build($r->user(), $d['type'], array_filter($d, fn ($v, $k) => $v !== null && $k !== 'type', ARRAY_FILTER_USE_BOTH));
        if ($csv) {
            AccessLogger::audit($r->user(), 'report.exported', $d['type'], ['checksum' => $rep['stamp']['checksum']]);
            $meta = ['SchoolPulse report' => $rep['title'], 'Generated at' => $rep['stamp']['generated_at'], 'Checksum (sha256 of data and parameters)' => $rep['stamp']['checksum'], 'Grading scheme' => $rep['stamp']['grading_scheme'],
                'Rule versions' => json_encode($rep['stamp']['rule_versions']), 'Data origin' => $rep['stamp']['data_origin']];

            return response(Csv::render($rep['columns'], $rep['rows'], $meta), 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="schoolpulse-'.$d['type'].'-report.csv"', 'X-Content-Type-Options' => 'nosniff']);
        }

        return view('staff.report', ['rep' => $rep, 'query' => $r->query()]);
    }
}
