<?php

namespace App\Http\Controllers;

use App\Models\Flag;
use App\Models\Intervention;
use App\Models\InterventionAction;
use App\Models\Student;
use App\Models\User;
use App\Services\Privacy\AccessLogger;
use App\Services\StudentAccess;
use Illuminate\Http\Request;

class CaseController extends Controller
{
    public const OUTCOMES = ['improved' => 'Improved', 'no_change' => 'No change', 'referred' => 'Referred to another service', 'other' => 'Other'];

    public static function open(User $u, Student $s, array $d, ?Flag $flag = null): Intervention
    {
        abort_unless(StudentAccess::canViewRecord($u, $s) && $u->isRole('teacher', 'head', 'deputy', 'case_manager'), 403);
        $i = Intervention::create(['student_id' => $s->id, 'flag_id' => $flag?->id, 'title' => $d['title'], 'goal' => $d['goal'], 'owner_id' => $u->id, 'opened_by' => $u->id, 'review_on' => $d['review_on']]);
        InterventionAction::create(['intervention_id' => $i->id, 'user_id' => $u->id, 'kind' => 'action', 'body' => 'Case opened. Goal: '.$d['goal']]);
        $flag?->update(['status' => 'case']);
        AccessLogger::record($u, $s, 'case.opened');

        return $i;
    }

    private function access(Request $r, Intervention $i, bool $log = true): void
    {
        $u = $r->user();
        abort_unless($u->isRole('teacher', 'head', 'deputy', 'case_manager'), 403);
        $ok = $i->owner_id === $u->id || StudentAccess::canViewRecord($u, $i->student);
        if (! $ok) {
            AccessLogger::record($u, $i->student, 'case.denied', null, false, true);
            abort(403);
        }
        if ($log) {
            AccessLogger::record($u, $i->student, 'case.viewed');
        }
    }

    public function index(Request $r)
    {
        $u = $r->user();
        abort_unless($u->isRole('teacher', 'head', 'deputy', 'case_manager'), 403);
        $visible = StudentAccess::visible($u)->pluck('students.id');
        $tab = $r->query('tab') === 'closed' ? 'closed' : 'open';
        $cases = Intervention::with(['student', 'owner'])->where('status', $tab)
            ->where(fn ($q) => $q->whereIn('student_id', $visible)->orWhere('owner_id', $u->id))->orderBy('review_on')->get();

        return view('staff.cases', compact('cases', 'tab'));
    }

    public function show(Request $r, Intervention $intervention)
    {
        $intervention->load(['student', 'owner', 'actions.user']);
        $this->access($r, $intervention);
        $staff = User::where('school_id', $r->user()->school_id)->whereIn('role', ['teacher', 'head', 'deputy', 'case_manager'])->where('active', true)->orderBy('name')->get();

        return view('staff.case', ['c' => $intervention, 'staff' => $staff, 'outcomes' => self::OUTCOMES]);
    }

    public function store(Request $r, Student $student)
    {
        $d = $r->validate(['title' => ['required', 'string', 'max:120'], 'goal' => ['required', 'string', 'min:10', 'max:1000'], 'review_on' => ['required', 'date', 'after_or_equal:today']]);
        $i = self::open($r->user(), $student, $d);

        return redirect()->route('cases.show', $i)->with('status', 'Support case started. The guardian is not contacted automatically.');
    }

    public function action(Request $r, Intervention $intervention)
    {
        $this->access($r, $intervention, false);
        abort_unless($intervention->status === 'open', 409);
        $d = $r->validate(['body' => ['required', 'string', 'min:5', 'max:2000']]);
        InterventionAction::create(['intervention_id' => $intervention->id, 'user_id' => $r->user()->id, 'kind' => 'action', 'body' => $d['body']]);
        AccessLogger::record($r->user(), $intervention->student, 'case.action_added');

        return back()->with('status', 'Action recorded.');
    }

    public function update(Request $r, Intervention $intervention)
    {
        $this->access($r, $intervention, false);
        abort_unless($intervention->status === 'open', 409);
        $d = $r->validate(['owner_id' => ['required', 'integer'], 'review_on' => ['required', 'date', 'after_or_equal:today'], 'share_with_guardian' => ['nullable', 'boolean']]);
        $owner = User::where('school_id', $r->user()->school_id)->whereIn('role', ['teacher', 'head', 'deputy', 'case_manager'])->where('active', true)->findOrFail($d['owner_id']);
        $note = [];
        if ($owner->id !== $intervention->owner_id) {
            $note[] = 'Owner changed to '.$owner->name;
        }
        if ($d['review_on'] !== $intervention->review_on->toDateString()) {
            $note[] = 'Review date set to '.$d['review_on'];
        }
        $intervention->update(['owner_id' => $owner->id, 'review_on' => $d['review_on'], 'share_with_guardian' => (bool) ($d['share_with_guardian'] ?? false)]);
        if ($note) {
            InterventionAction::create(['intervention_id' => $intervention->id, 'user_id' => $r->user()->id, 'kind' => 'owner_change', 'body' => implode('. ', $note)]);
        }
        AccessLogger::record($r->user(), $intervention->student, 'case.updated');

        return back()->with('status', 'Case updated.');
    }

    public function close(Request $r, Intervention $intervention)
    {
        $this->access($r, $intervention, false);
        abort_unless($intervention->status === 'open', 409);
        $d = $r->validate(['outcome' => ['required', 'in:'.implode(',', array_keys(self::OUTCOMES))], 'closure_reason' => ['required', 'string', 'min:15', 'max:1000']]);
        $intervention->update(['status' => 'closed', 'outcome' => $d['outcome'], 'closure_reason' => $d['closure_reason'], 'closed_at' => now()]);
        InterventionAction::create(['intervention_id' => $intervention->id, 'user_id' => $r->user()->id, 'kind' => 'review', 'body' => 'Case closed ('.self::OUTCOMES[$d['outcome']].'): '.$d['closure_reason']]);
        AccessLogger::record($r->user(), $intervention->student, 'case.closed');

        return redirect()->route('cases.show', $intervention)->with('status', 'Case closed with outcome and reason recorded.');
    }
}
