<?php

namespace App\Http\Controllers;

use App\Models\AiDraft;
use App\Models\Assessment;
use App\Models\AttendanceRecord;
use App\Models\BreakGlassGrant;
use App\Models\Document;
use App\Models\Flag;
use App\Models\Mark;
use App\Models\Student;
use App\Models\StudentNote;
use App\Services\Ai\DraftService;
use App\Services\AttendanceService;
use App\Services\GradingScheme;
use App\Services\Privacy\AccessLogger;
use App\Services\Privacy\DocumentService;
use App\Services\SchoolContext;
use App\Services\StudentAccess;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    private function staff(Request $r): void
    {
        abort_unless($r->user()->isRole('teacher', 'head', 'deputy', 'case_manager'), 403);
    }

    public function index(Request $r)
    {
        $this->staff($r);
        $q = trim((string) $r->query('q', ''));
        $students = StudentAccess::visible($r->user())->with('currentEnrolment.schoolClass')
            ->when($q !== '', function ($b) use ($q) {
                $like = '%'.mb_strtolower(addcslashes($q, '%_\\')).'%'; // lower() on both sides keeps this case-insensitive on SQLite and Postgres
                $b->where(fn ($w) => $w->whereRaw('lower(admission_no) like ?', [$like])->orWhereRaw('lower(first_name) like ?', [$like])->orWhereRaw('lower(last_name) like ?', [$like]));
            })
            ->orderBy('admission_no')->limit(100)->get();
        AccessLogger::record($r->user(), null, 'students.listed');

        return view('staff.students', compact('students', 'q'));
    }

    public function show(Request $r, Student $student)
    {
        $this->staff($r);
        $u = $r->user();
        if (! StudentAccess::canViewRecord($u, $student)) {
            AccessLogger::record($u, $student, 'student.denied', null, false, true);

            return response()->view('staff.denied', ['student' => $student, 'canBreakGlass' => $u->isRole('teacher')], 403);
        }
        $viaGrant = ! StudentAccess::direct($u, $student);
        AccessLogger::record($u, $student, 'student.viewed', null, $viaGrant);

        $term = SchoolContext::term();
        $prev = $term ? SchoolContext::previousTerm($term) : null;
        $allowed = StudentAccess::markSubjectIds($u, $student);
        $bands = GradingScheme::current();
        $subjects = [];
        $series = [];
        $marks = Mark::where('student_id', $student->id)->where('status', 'scored')->get();
        $as = Assessment::with('subject')->whereIn('id', $marks->pluck('assessment_id'))->whereNotNull('submitted_at')->orderBy('held_on')->get()->keyBy('id');
        foreach ($marks as $m) {
            $a = $as->get($m->assessment_id);
            if (! $a || ($allowed !== null && ! in_array($a->subject_id, $allowed, true))) {
                continue;
            }
            $pct = $m->score / $a->max_score * 100;
            $k = $a->term_id === $term?->id ? 'cur' : ($a->term_id === $prev?->id ? 'prev' : null);
            if ($k) {
                $subjects[$a->subject->name][$k][] = $pct;
            }
            $series[$a->subject->name][] = ['d' => $a->held_on->toDateString(), 'p' => round($pct, 1), 'n' => $a->name];
        }
        ksort($subjects);
        $rows = [];
        foreach ($subjects as $name => $x) {
            $cur = isset($x['cur']) ? round(array_sum($x['cur']) / count($x['cur']), 1) : null;
            $pv = isset($x['prev']) ? round(array_sum($x['prev']) / count($x['prev']), 1) : null;
            $rows[] = ['name' => $name, 'cur' => $cur, 'prev' => $pv, 'band' => $cur !== null ? GradingScheme::bandFor($bands->bands, $cur) : null];
        }
        $subject = $r->query('subject');
        $subject = array_key_exists($subject, $series) ? $subject : (array_key_first($series) ?? null);
        $notes = StudentNote::with('author')->where('student_id', $student->id)->orderByDesc('id')->get();
        $showRestricted = false;
        foreach ($notes as $n) {
            if ($n->restricted && StudentAccess::canSeeRestrictedNotes($u, $student, $n)) {
                $showRestricted = true;
            }
        }
        if ($showRestricted) {
            AccessLogger::record($u, $student, 'note.restricted_viewed', null, ! $u->isRole('case_manager', 'school_admin'));
        }

        return view('staff.student', [
            's' => $student->load('currentEnrolment.schoolClass'), 'term' => $term, 'prev' => $prev, 'att' => AttendanceService::summary($student->id, $term?->id),
            'strip' => AttendanceRecord::where('student_id', $student->id)->orderByDesc('date')->limit(40)->get()->reverse()->values(),
            'rows' => $rows, 'scheme' => $bands, 'series' => $series, 'subject' => $subject,
            'flags' => Flag::where('student_id', $student->id)->where('status', 'open')->get(), 'cases' => $student->interventions()->with('owner')->orderByDesc('id')->get(),
            'notes' => $notes, 'canRestricted' => fn ($n) => StudentAccess::canSeeRestrictedNotes($u, $student, $n),
            'docs' => Document::where('student_id', $student->id)->get()->filter(fn ($d) => $d->restricted ? (StudentAccess::canSeeRestrictedNotes($u, $student) || $d->uploaded_by === $u->id) : true),
            'canWrite' => StudentAccess::canWriteNotes($u, $student), 'links' => $student->guardianLinks()->get(),
            'partialMarks' => $allowed !== null,
        ]);
    }

    public function breakGlass(Request $r, Student $student)
    {
        $u = $r->user();
        $d = $r->validate(['scope' => ['required', 'in:record,notes'], 'reason' => ['required', 'string', 'min:15', 'max:300']]);
        abort_unless($u->isRole('teacher', 'head', 'deputy'), 403);
        if ($d['scope'] === 'notes') {
            abort_unless(StudentAccess::canViewRecord($u, $student), 403);
        } else {
            abort_unless($u->isRole('teacher') && ! StudentAccess::direct($u, $student), 403);
        }
        BreakGlassGrant::create(['user_id' => $u->id, 'student_id' => $student->id, 'scope' => $d['scope'], 'reason' => $d['reason'], 'expires_at' => now()->addMinutes(config('schoolpulse.break_glass_minutes'))]);
        AccessLogger::record($u, $student, 'break_glass.'.$d['scope'], $d['reason'], true);

        return redirect()->route('students.show', $student)->with('warning', 'Break-glass access granted for '.config('schoolpulse.break_glass_minutes').' minutes. Your reason is recorded and reviewed by the data protection officer.');
    }

    public function note(Request $r, Student $student)
    {
        abort_unless(StudentAccess::canWriteNotes($r->user(), $student), 403);
        $d = $r->validate(['kind' => ['required', 'in:observation,conversation,family_contact,safeguarding'], 'body' => ['required', 'string', 'min:5', 'max:4000'], 'restricted' => ['nullable', 'boolean']]);
        $restricted = (bool) ($d['restricted'] ?? false) || $d['kind'] === 'safeguarding';
        StudentNote::create(['student_id' => $student->id, 'author_id' => $r->user()->id, 'kind' => $d['kind'], 'body' => $d['body'], 'restricted' => $restricted]);
        AccessLogger::record($r->user(), $student, 'note.created');

        return back()->with('status', $restricted ? 'Restricted note saved. Only you, the counsellor and the data protection officer can open it.' : 'Note saved.');
    }

    public function draft(Request $r, Student $student)
    {
        $d = $r->validate(['kind' => ['required', 'in:teacher_summary,guardian_message']]);
        abort_unless($r->user()->isRole('teacher', 'head', 'deputy', 'case_manager'), 403);
        $draft = DraftService::generate($r->user(), $student, $d['kind']);

        return redirect()->route('drafts.show', $draft);
    }

    public function showDraft(Request $r, AiDraft $draft)
    {
        abort_unless($draft->user_id === $r->user()->id, 403);
        abort_unless(StudentAccess::canViewRecord($r->user(), $draft->student), 403);
        AccessLogger::record($r->user(), $draft->student, 'ai_draft.viewed');

        return view('staff.draft', ['d' => $draft, 'student' => $draft->student]);
    }

    public function acceptDraft(Request $r, AiDraft $draft)
    {
        $d = $r->validate(['body' => ['required', 'string', 'max:6000']]);
        try {
            $out = DraftService::accept($r->user(), $draft, $d['body']);
        } catch (\DomainException|\InvalidArgumentException $e) {
            return back()->withErrors(['body' => $e->getMessage()]);
        }

        return redirect()->route($draft->kind === 'teacher_summary' ? 'students.show' : 'today', $draft->kind === 'teacher_summary' ? [$draft->student] : [])
            ->with('status', $draft->kind === 'teacher_summary' ? 'Saved as your note.' : 'Saved as an UNSENT draft. Approve & send is a separate step on Today.');
    }

    public function discardDraft(Request $r, AiDraft $draft)
    {
        DraftService::discard($r->user(), $draft);

        return redirect()->route('students.show', $draft->student)->with('status', 'Draft discarded.');
    }

    public function upload(Request $r, Student $student)
    {
        abort_unless($r->user()->isRole('teacher', 'head', 'deputy', 'case_manager') && StudentAccess::canViewRecord($r->user(), $student), 403);
        $d = $r->validate(['file' => ['required', 'file', 'max:5120'], 'title' => ['required', 'string', 'max:120']]);
        DocumentService::store($r->user(), $student, $r->file('file'), $d['title'], true);

        return back()->with('status', 'Document stored privately (encrypted).');
    }

    public function download(Request $r, Document $document)
    {
        $s = $document->student;
        $u = $r->user();
        $ok = $document->restricted ? (StudentAccess::canSeeRestrictedNotes($u, $s) || $document->uploaded_by === $u->id) : StudentAccess::canViewRecord($u, $s);
        if (! $ok) {
            AccessLogger::record($u, $s, 'document.denied', null, false, true);
            abort(403);
        }
        AccessLogger::record($u, $s, 'document.viewed', null, $document->restricted && ! $u->isRole('case_manager', 'school_admin'));
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $document->title).'.'.(DocumentService::TYPES[$document->mime] ?? 'bin');

        return response(DocumentService::read($document), 200, ['Content-Type' => $document->mime, 'Content-Disposition' => 'attachment; filename="'.$name.'"', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store, private']);
    }
}
