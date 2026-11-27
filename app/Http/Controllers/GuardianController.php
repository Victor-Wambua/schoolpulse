<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\Assessment;
use App\Models\DataRequest;
use App\Models\GuardianLink;
use App\Models\Intervention;
use App\Models\Mark;
use App\Models\Message;
use App\Models\Student;
use App\Services\AttendanceService;
use App\Services\GradingScheme;
use App\Services\Privacy\AccessLogger;
use App\Services\SchoolContext;
use App\Services\StudentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Guardian portal. Every query is scoped to the guardian's own verified child links and consent flags. Flags/rules are never exposed. */
class GuardianController extends Controller
{
    /** @return array{0:GuardianLink,1:Student,2:Collection} */
    private function child(Request $r): array
    {
        $links = GuardianLink::with('student')->where('user_id', $r->user()->id)->whereNotNull('verified_at')->get();
        abort_if($links->isEmpty(), 403, 'No verified child is linked to your account yet. Please contact the school.');
        $pick = $r->query('child');
        $link = $pick ? $links->first(fn ($l) => $l->student->public_id === $pick) : $links->first();
        if ($link === null) {
            abort(404);
        }
        if (StudentAccess::guardianLink($r->user(), $link->student) === null) {
            abort(403);
        }

        return [$link, $link->student, $links];
    }

    private function log(Request $r, Student $s, string $what): void
    {
        AccessLogger::record($r->user(), $s, 'guardian.'.$what);
    }

    public function home(Request $r)
    {
        [$link, $s, $links] = $this->child($r);
        $this->log($r, $s, 'home');
        $term = SchoolContext::term();

        return view('guardian.home', ['link' => $link, 's' => $s, 'links' => $links, 'att' => AttendanceService::summary($s->id, $term?->id), 'term' => $term]);
    }

    public function progress(Request $r)
    {
        [$link, $s, $links] = $this->child($r);
        $this->log($r, $s, 'progress');
        $rows = [];
        if ($link->consent_results) {
            $term = SchoolContext::term();
            $prev = $term ? SchoolContext::previousTerm($term) : null;
            $bands = GradingScheme::current();
            $marks = Mark::where('student_id', $s->id)->where('status', 'scored')->get();
            $as = Assessment::with('subject')->whereIn('id', $marks->pluck('assessment_id'))->whereNotNull('submitted_at')->get()->keyBy('id');
            $by = [];
            foreach ($marks as $m) {
                $a = $as->get($m->assessment_id);
                $k = $a?->term_id === $term?->id ? 'cur' : ($a?->term_id === $prev?->id ? 'prev' : null);
                if ($a && $k) {
                    $by[$a->subject->name][$k][] = $m->score / $a->max_score * 100;
                }
            }
            ksort($by);
            foreach ($by as $name => $x) {
                if (empty($x['cur'])) {
                    continue;
                }
                $c = array_sum($x['cur']) / count($x['cur']);
                $p = isset($x['prev']) ? array_sum($x['prev']) / count($x['prev']) : null;
                $rows[] = ['name' => $name, 'band' => GradingScheme::bandFor($bands->bands, $c), 'trend' => $p === null ? 'new' : ($c - $p >= 5 ? 'up' : ($c - $p <= -5 ? 'down' : 'same'))];
            }
        }

        return view('guardian.progress', ['link' => $link, 's' => $s, 'links' => $links, 'rows' => $rows]);
    }

    public function plan(Request $r)
    {
        [$link, $s, $links] = $this->child($r);
        $this->log($r, $s, 'plan');
        $cases = $link->consent_plan ? Intervention::where('student_id', $s->id)->where('status', 'open')->where('share_with_guardian', true)->get() : collect();

        return view('guardian.plan', ['link' => $link, 's' => $s, 'links' => $links, 'cases' => $cases]);
    }

    public function messages(Request $r)
    {
        [$link, $s, $links] = $this->child($r);
        $this->log($r, $s, 'messages');

        return view('guardian.messages', ['link' => $link, 's' => $s, 'links' => $links, 'msgs' => Message::where('student_id', $s->id)->where('guardian_user_id', $r->user()->id)->where('status', '!=', 'draft')->orderByDesc('id')->get()]);
    }

    public function send(Request $r)
    {
        [$link, $s] = $this->child($r);
        $d = $r->validate(['body' => ['required', 'string', 'min:5', 'max:2000']]);
        Message::create(['student_id' => $s->id, 'guardian_user_id' => $r->user()->id, 'direction' => 'in', 'channel' => 'portal', 'kind' => 'message', 'body' => $d['body'], 'locale' => $r->user()->locale === 'sw' ? 'sw' : 'en', 'status' => 'received', 'created_by' => $r->user()->id]);

        return redirect()->route('guardian.messages', ['child' => $s->public_id])->with('status', 'Message sent to the school.');
    }

    public function permissions(Request $r)
    {
        [$link, $s, $links] = $this->child($r);
        $reqs = DataRequest::where('requested_by', $r->user()->id)->where('student_id', $s->id)->orderByDesc('id')->get();
        $logs = $reqs->contains(fn ($q) => $q->type === 'access_log' && $q->stage === 'completed')
            ? AccessLog::where('student_id', $s->id)->orderByDesc('id')->limit(100)->get() : null;

        return view('guardian.permissions', ['link' => $link, 's' => $s, 'links' => $links, 'reqs' => $reqs, 'logs' => $logs]);
    }

    public function updatePermissions(Request $r)
    {
        [$link, $s] = $this->child($r);
        $d = $r->validate(['consent_notify' => ['nullable', 'boolean'], 'consent_sms' => ['nullable', 'boolean'], 'consent_results' => ['nullable', 'boolean'], 'consent_plan' => ['nullable', 'boolean']]);
        $link->update(['consent_notify' => (bool) ($d['consent_notify'] ?? false), 'consent_sms' => (bool) ($d['consent_sms'] ?? false), 'consent_results' => (bool) ($d['consent_results'] ?? false), 'consent_plan' => (bool) ($d['consent_plan'] ?? false)]);
        AccessLogger::audit($r->user(), 'guardian.permissions_changed', (string) $s->id, $link->only(['consent_notify', 'consent_sms', 'consent_results', 'consent_plan']));

        return redirect()->route('guardian.permissions', ['child' => $s->public_id])->with('status', 'Your choices were saved.');
    }

    public function request(Request $r)
    {
        [$link, $s] = $this->child($r);
        $d = $r->validate(['type' => ['required', 'in:export,deletion,access_log']]);
        DataRequest::create(['student_id' => $s->id, 'requested_by' => $r->user()->id, 'type' => $d['type']]);
        AccessLogger::audit($r->user(), 'data_request.received', $d['type']);

        return redirect()->route('guardian.permissions', ['child' => $s->public_id])->with('status', 'Request received. The school\'s data protection officer will contact you after checking your identity.');
    }

    public function locale(Request $r)
    {
        $d = $r->validate(['locale' => ['required', 'in:en,sw']]);
        $r->user()->forceFill(['locale' => $d['locale']])->save();

        return back();
    }
}
