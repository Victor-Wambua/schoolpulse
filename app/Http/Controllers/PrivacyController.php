<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\DataRequest;
use App\Models\RetentionPolicy;
use App\Models\Student;
use App\Models\User;
use App\Services\Privacy\AccessLogger;
use App\Services\Privacy\Retention;
use App\Services\Privacy\StudentDeletion;
use App\Services\Privacy\StudentExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PrivacyController extends Controller
{
    public const STAGES = ['received', 'identity_checked', 'prepared', 'completed'];

    public function log(Request $r)
    {
        abort_unless($r->user()->isRole('school_admin', 'auditor', 'head', 'deputy', 'case_manager'), 403);
        $f = in_array($r->query('f'), ['break_glass', 'unusual', 'denied'], true) ? $r->query('f') : 'all';
        $logs = AccessLog::with(['user', 'student'])->when($f === 'break_glass', fn ($q) => $q->where('break_glass', true))->when($f === 'unusual', fn ($q) => $q->where('unusual', true))
            ->when($f === 'denied', fn ($q) => $q->where('denied', true))->orderByDesc('id')->paginate(40)->withQueryString();

        return view('admin.log', ['logs' => $logs, 'f' => $f, 'canReview' => $r->user()->isRole('school_admin')]);
    }

    public function review(Request $r, AccessLog $log)
    {
        abort_unless($r->user()->isRole('school_admin'), 403);
        $log->update(['reviewed_by' => $r->user()->id, 'reviewed_at' => now()]);

        return back()->with('status', 'Marked as reviewed.');
    }

    public function requests(Request $r)
    {
        abort_unless($r->user()->isRole('school_admin'), 403);

        return view('admin.requests', ['reqs' => DataRequest::with('student')->orderByDesc('id')->get(), 'held' => Student::where('legal_hold', true)->get()]);
    }

    public function advance(Request $r, DataRequest $dataRequest)
    {
        abort_unless($r->user()->isRole('school_admin'), 403);
        $d = $r->validate(['action' => ['required', 'in:advance,refuse'], 'note' => ['nullable', 'string', 'max:500']]);
        abort_if(in_array($dataRequest->stage, ['completed', 'refused'], true), 409);
        if ($d['action'] === 'refuse') {
            abort_if(empty($d['note']), 422, 'A reason is required to refuse.');
            $dataRequest->update(['stage' => 'refused', 'note' => $d['note']]);

            return back()->with('status', 'Request refused with reason recorded.');
        }
        $next = self::STAGES[array_search($dataRequest->stage, self::STAGES, true) + 1];
        if ($next === 'completed' && $dataRequest->type === 'deletion' && $dataRequest->student) {
            try {
                StudentDeletion::execute($dataRequest->student, $r->user());
            } catch (\DomainException $e) {
                return back()->withErrors(['deletion' => 'Cannot delete yet: '.$e->getMessage()]);
            }
            $dataRequest->update(['stage' => 'completed', 'completed_at' => now(), 'student_id' => null]);

            return back()->with('status', 'Deletion carried out. Access-log rows are kept without names.');
        }
        $dataRequest->update(['stage' => $next, 'completed_at' => $next === 'completed' ? now() : null]);
        AccessLogger::audit($r->user(), 'data_request.'.$next, (string) $dataRequest->id);

        return back()->with('status', 'Request moved to: '.str_replace('_', ' ', $next).'.');
    }

    public function export(Request $r, DataRequest $dataRequest)
    {
        abort_unless($r->user()->isRole('school_admin') && $dataRequest->type === 'export' && in_array($dataRequest->stage, ['prepared', 'completed'], true) && $dataRequest->student, 403);
        AccessLogger::record($r->user(), $dataRequest->student, 'export.generated');
        $json = json_encode(StudentExport::build($dataRequest->student), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return response($json, 200, ['Content-Type' => 'application/json', 'Content-Disposition' => 'attachment; filename="schoolpulse-data-export.json"', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function hold(Request $r)
    {
        abort_unless($r->user()->isRole('school_admin'), 403);
        $d = $r->validate(['admission_no' => ['required', 'string', 'max:30'], 'on' => ['required', 'boolean'], 'note' => ['nullable', 'string', 'max:300', 'required_if:on,1']]);
        $s = Student::where('admission_no', $d['admission_no'])->firstOrFail();
        $s->update(['legal_hold' => (bool) $d['on'], 'legal_hold_note' => $d['on'] ? $d['note'] : null]);
        AccessLogger::audit($r->user(), $d['on'] ? 'legal_hold.set' : 'legal_hold.cleared', (string) $s->id);

        return back()->with('status', 'Legal hold '.($d['on'] ? 'set' : 'cleared').'.');
    }

    public function retention(Request $r)
    {
        abort_unless($r->user()->isRole('school_admin'), 403);
        Retention::ensureDefaults();

        return view('admin.retention', ['policies' => RetentionPolicy::orderBy('data_type')->get(), 'preview' => session('purge_preview')]);
    }

    public function retentionUpdate(Request $r, RetentionPolicy $policy)
    {
        abort_unless($r->user()->isRole('school_admin'), 403);
        $d = $r->validate(['years' => ['required', 'integer', 'between:1,30'], 'approve' => ['nullable', 'boolean']]);
        $policy->update(['years' => $d['years'], 'approved_at' => ($d['approve'] ?? false) ? now() : null, 'approved_by' => ($d['approve'] ?? false) ? $r->user()->id : null]);
        AccessLogger::audit($r->user(), 'retention.policy_changed', $policy->data_type, ['years' => $d['years'], 'approved' => (bool) ($d['approve'] ?? false)]);

        return back()->with('status', 'Policy saved'.(($d['approve'] ?? false) ? ' and marked as approved by the school.' : ' (not approved: it will not be enforced).'));
    }

    public function purge(Request $r)
    {
        abort_unless($r->user()->isRole('school_admin'), 403);
        $real = $r->input('mode') === 'purge' && $r->boolean('confirm');
        $res = Retention::run($r->user(), ! $real);

        return back()->with('purge_preview', ['dry' => ! $real, 'counts' => $res])->with('status', $real ? 'Purge carried out.' : 'Preview only: nothing was deleted.');
    }

    public function users(Request $r)
    {
        abort_unless($r->user()->isRole('school_admin'), 403);

        return view('admin.users', ['users' => User::where('school_id', $r->user()->school_id)->where('role', '!=', 'guardian')->orderBy('role')->orderBy('name')->get(), 'roles' => ['head', 'deputy', 'teacher', 'case_manager', 'school_admin', 'auditor'], 'temp' => session('temp')]);
    }

    public function userStore(Request $r)
    {
        abort_unless($r->user()->isRole('school_admin'), 403);
        $d = $r->validate(['name' => ['required', 'string', 'max:100'], 'email' => ['required', 'email', 'max:190', 'unique:users,email'], 'role' => ['required', 'in:head,deputy,teacher,case_manager,school_admin,auditor']]);
        $temp = Str::password(16, symbols: false);
        User::forceCreate(['school_id' => $r->user()->school_id, 'name' => $d['name'], 'email' => mb_strtolower($d['email']), 'role' => $d['role'], 'password' => Hash::make($temp), 'must_change_password' => true]);
        AccessLogger::audit($r->user(), 'user.created', $d['role']);

        return redirect()->route('users.index')->with('temp', ['email' => $d['email'], 'password' => $temp])->with('status', 'Staff account created. Share the one-time password securely; it must be changed at first sign-in and two-step sign-in must be set up.');
    }

    public function userUpdate(Request $r, User $user)
    {
        abort_unless($r->user()->isRole('school_admin') && (int) $user->school_id === (int) $r->user()->school_id && $user->role !== 'guardian', 403);
        $d = $r->validate(['action' => ['required', 'in:deactivate,activate,reset_mfa']]);
        abort_if($user->id === $r->user()->id, 422, 'You cannot change your own account here.');
        match ($d['action']) {
            'deactivate' => $user->forceFill(['active' => false])->save(),
            'activate' => $user->forceFill(['active' => true])->save(),
            'reset_mfa' => $user->forceFill(['mfa_secret' => null, 'mfa_confirmed_at' => null])->save(),
        };
        AccessLogger::audit($r->user(), 'user.'.$d['action'], (string) $user->id);

        return back()->with('status', 'Done.');
    }
}
