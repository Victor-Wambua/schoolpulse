<?php

namespace App\Http\Controllers;

use App\Models\Flag;
use App\Models\Intervention;
use App\Models\User;
use App\Services\Privacy\AccessLogger;
use App\Services\Rules\FlagService;
use App\Services\StudentAccess;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public const REASONS = ['Already aware and being supported', 'Explained by a known circumstance', 'Data error', 'Not a concern after review', 'Other'];

    public function index(Request $r)
    {
        $u = $r->user();
        abort_unless($u->isRole('teacher', 'head', 'deputy', 'case_manager'), 403);
        $visible = StudentAccess::visible($u)->pluck('students.id');
        $rule = $r->query('rule');
        $flags = Flag::with('student.currentEnrolment.schoolClass')->whereIn('student_id', $visible)->where('status', 'open')
            ->when($rule, fn ($q) => $q->where('rule_key', $rule))->get()
            ->sortBy([['rule_key', 'asc'], [fn ($a, $b) => strcmp($a->student->admission_no, $b->student->admission_no), 'asc']])->values(); // by rule then roll number: never by "risk"
        AccessLogger::record($u, null, 'flags.viewed');

        return view('staff.review', ['flags' => $flags, 'rule' => $rule, 'rules' => config('schoolpulse.rule_defaults'), 'reasons' => self::REASONS]);
    }

    public function dismiss(Request $r, Flag $flag)
    {
        $this->authorizeFlag($r, $flag);
        $d = $r->validate(['reason' => ['required', 'in:'.implode(',', self::REASONS)], 'detail' => ['nullable', 'string', 'max:300']]);
        try {
            FlagService::dismiss($flag, $r->user(), $d['reason'], $d['detail'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['detail' => $e->getMessage()]);
        }

        return back()->with('status', 'Dismissed with your reason. It is logged and will only return if new evidence appears.');
    }

    public function startCase(Request $r, Flag $flag)
    {
        $this->authorizeFlag($r, $flag);
        $d = $r->validate(['title' => ['required', 'string', 'max:120'], 'goal' => ['required', 'string', 'min:10', 'max:1000'], 'review_on' => ['required', 'date', 'after_or_equal:today']]);
        $case = CaseController::open($r->user(), $flag->student, $d, $flag);

        return redirect()->route('cases.show', $case)->with('status', 'Support case started. The guardian is not contacted automatically.');
    }

    private function authorizeFlag(Request $r, Flag $flag): void
    {
        abort_unless($r->user()->isRole('teacher', 'head', 'deputy', 'case_manager') && StudentAccess::direct($r->user(), $flag->student), 403);
    }
}
