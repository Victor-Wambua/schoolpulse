@extends('layouts.app')
@section('title', 'Learner record')
@section('content')
@php($me = auth()->user())
<div class="page-h"><h1>{{ $s->label($me) }}</h1><p>{{ $s->admission_no }} · {{ $s->currentEnrolment?->schoolClass?->name }} · {{ $s->data_origin }}</p></div>
@if($partialMarks)<div class="callout">You see marks for the subjects you teach only.</div>@endif
<div class="row" style="margin-bottom:12px">
  <button class="btn" data-dialog="note-d" type="button">+ Log a note</button>
  @if(in_array($me->role, ['teacher','head','deputy','case_manager']))<button class="btn" data-dialog="case-d" type="button">Start support case</button>@endif
  <a class="btn ghost" href="{{ route('reports.student', ['student' => $s]) }}">Learner report</a>
</div>
<div class="grid g2">
<div class="card"><h2>Attendance this term</h2>
  <p>@if($att['days'])Present or late <b>{{ $att['rate'] }}%</b> of {{ $att['days'] }} register days. Present {{ $att['P'] }}, late {{ $att['L'] }}, absent unexcused {{ $att['A'] }}, excused {{ $att['E'] }}.@else No register days recorded yet.@endif</p>
  <div class="attstrip" role="img" aria-label="Last {{ $strip->count() }} register days">@foreach($strip as $r)<i class="{{ $r->status }}" title="{{ $r->date->format('j M') }}: {{ ['P'=>'Present','L'=>'Late','A'=>'Absent','E'=>'Excused'][$r->status] }}"></i>@endforeach</div>
  <p class="small muted">Legend: green present · amber late · solid red absent unexcused · dashed blue excused</p></div>
<div class="card"><h2>Subjects: previous term vs this term</h2>
  <div class="tbl-wrap"><table class="stack-m num"><thead><tr><th>Subject</th><th>{{ $prev?->name ?? 'Previous' }}</th><th>{{ $term?->name }}</th><th>Band</th></tr></thead><tbody>
  @forelse($rows as $r)<tr><td data-l="Subject">{{ $r['name'] }}</td><td class="n" data-l="Previous">{{ $r['prev'] !== null ? $r['prev'].'%' : '–' }}</td><td class="n" data-l="This term">{{ $r['cur'] !== null ? $r['cur'].'%' : '–' }}</td><td data-l="Band">{{ $r['band']['label'] ?? '–' }}</td></tr>@empty<tr><td colspan="4" class="muted">No results yet.</td></tr>@endforelse</tbody></table></div>
  <p class="small muted">Bands come from the school's scheme: <b>{{ $scheme->name }}</b>@if($scheme->is_example) (example only, not official)@endif. Shows trends, not ranks.</p></div>
</div>
@if($subject)
<div class="card"><div class="row sp"><h2>Results over time</h2><form method="get"><label class="sr" for="sub">Subject</label><select id="sub" name="subject" class="sel-inline" data-autosubmit>@foreach(array_keys($series) as $n)<option @selected($n === $subject)>{{ $n }}</option>@endforeach</select></form></div>
@php($pts = $series[$subject] ?? [])
@if(count($pts) > 1)
<svg class="chart" viewBox="0 0 600 200" width="100%" role="img" aria-label="{{ $subject }} results over time, {{ count($pts) }} results"><line x1="30" y1="170" x2="590" y2="170" stroke="var(--chart-grid)"/><line x1="30" y1="10" x2="30" y2="170" stroke="var(--chart-grid)"/><text x="2" y="14">100</text><text x="8" y="174">0</text>
@php($n = count($pts))
<polyline fill="none" stroke="var(--chart-a)" stroke-width="3" points="@foreach($pts as $i => $p){{ 30 + $i * (560 / max(1, $n - 1)) }},{{ 170 - $p['p'] * 1.6 }} @endforeach"/>
@foreach($pts as $i => $p)<circle cx="{{ 30 + $i * (560 / max(1, $n - 1)) }}" cy="{{ 170 - $p['p'] * 1.6 }}" r="4" fill="var(--chart-a)"/><text x="{{ 30 + $i * (560 / max(1, $n - 1)) - 10 }}" y="{{ 160 - $p['p'] * 1.6 }}">{{ round($p['p']) }}</text>@endforeach</svg>@endif
<details><summary class="small">Table version</summary><table class="num"><thead><tr><th>Date</th><th>Assessment</th><th>%</th></tr></thead><tbody>@foreach($pts as $p)<tr><td>{{ $p['d'] }}</td><td>{{ $p['n'] }}</td><td class="n">{{ $p['p'] }}</td></tr>@endforeach</tbody></table></details></div>
@endif
<h2>May need support: why</h2>
@forelse($flags as $f)<div class="card flag"><h2 class="h3"><span class="chip warn">May need support</span> <span class="chip">{{ $f->rule_key }}</span></h2><div class="why"><ul>@foreach($f->data_points as $p)<li>{{ $p }}</li>@endforeach</ul><div class="small muted">Threshold: {{ $f->threshold_text }} · rule version {{ $f->rule_version }} · computed {{ $f->computed_at->format('j M Y H:i') }}</div></div></div>
@empty<div class="card muted">No current suggestions from the rules for this learner.</div>@endforelse
<div class="card"><h2>Support cases</h2>@forelse($cases as $c)<p class="row sp"><a href="{{ route('cases.show', $c) }}">{{ $c->title }}</a><span class="chip {{ $c->status === 'open' ? 'warn' : 'ok' }}">{{ $c->status }}</span></p>@empty<p class="muted">None.</p>@endforelse</div>
<div class="card"><h2>Notes</h2>
@forelse($notes as $n)
  @if($n->restricted && ! $canRestricted($n))
    <div class="lock"><b>Restricted note</b> (safeguarding or sensitive). Only the author, the counsellor and the data protection officer can open it.
    @if(in_array($me->role, ['teacher','head','deputy']))<br><button class="btn sm hl" data-dialog="bgn" type="button">Break-glass: open restricted notes</button>@endif</div>
  @else
    <div style="border-bottom:1px solid var(--rule);padding:8px 0"><span class="chip {{ $n->restricted ? 'bad' : '' }}">{{ $n->restricted ? 'Restricted · ' : '' }}{{ str_replace('_',' ',$n->kind) }}</span> <span class="small muted">{{ $n->created_at->format('j M Y') }} · {{ $n->author->name }}</span><p style="margin:4px 0 0">{{ $n->body }}</p></div>
  @endif
@empty<p class="muted">No notes.</p>@endforelse</div>
<div class="card"><h2>Documents</h2>@forelse($docs as $d)<p class="row sp"><span>{{ $d->title }} <span class="small muted">({{ $d->mime }}, {{ round($d->size/1024) }} KB)</span></span><a class="btn sm" href="{{ route('documents.download', $d) }}">Download</a></p>@empty<p class="muted">No documents.</p>@endforelse
@if($canWrite)<form method="post" action="{{ route('students.upload', $s) }}" enctype="multipart/form-data" class="grid g3">@csrf<div class="field"><label for="dtl">Title</label><input id="dtl" name="title" type="text" maxlength="120" required></div><div class="field"><label for="dfl">PDF, JPEG or PNG (max 5 MB)</label><input id="dfl" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png" required></div><div><button class="btn" type="submit">Upload privately</button></div></form>@endif</div>
<div class="ai"><h2 class="h3">AI assist (deterministic draft)</h2><p class="small">Builds a draft from recorded data using a fixed template, lists every data point it used and is <b>never sent automatically</b>. Nothing leaves the system. It never ranks or labels a learner.</p>
<div class="row"><form method="post" action="{{ route('students.draft', $s) }}">@csrf<input type="hidden" name="kind" value="teacher_summary"><button class="btn" type="submit">Draft a summary</button></form>
<form method="post" action="{{ route('students.draft', $s) }}">@csrf<input type="hidden" name="kind" value="guardian_message"><button class="btn" type="submit">Draft a guardian message</button></form></div></div>
@if(in_array($me->role, ['head','deputy','case_manager']))<div class="card"><h2>Guardians</h2>@forelse($links as $l)<p class="small">{{ $l->relationship }} · @if($l->verified_at)<span class="chip ok">verified</span>@else<span class="chip warn">not yet verified</span>@endif · messages: {{ $l->consent_notify ? 'agreed' : 'not agreed' }} · results: {{ $l->consent_results ? 'agreed' : 'no' }} · plan: {{ $l->consent_plan ? 'agreed' : 'no' }}</p>@empty<p class="muted">No guardian linked.</p>@endforelse</div>@endif

<dialog id="note-d" aria-label="Log a note"><h2>Log a note</h2><form method="post" action="{{ route('students.note', $s) }}">@csrf
 <div class="field"><label for="nk">Type</label><select id="nk" name="kind"><option value="observation">Observation</option><option value="conversation">Conversation</option><option value="family_contact">Family contact</option><option value="safeguarding">Safeguarding (restricted)</option></select></div>
 <div class="field"><label for="nb">Note (at least 5 characters)</label><textarea id="nb" name="body" required minlength="5"></textarea></div>
 <div class="field"><label><input type="checkbox" name="restricted" value="1"> Restricted: only me, the counsellor and the DPO</label></div>
 <div class="row"><button class="btn pri" type="submit">Save</button><button class="btn" type="button" data-close>Cancel</button></div></form></dialog>
<dialog id="case-d" aria-label="Start a support case"><h2>Start a support case</h2><form method="post" action="{{ route('students.case', $s) }}">@csrf
 <div class="field"><label for="ct">Title</label><input id="ct" name="title" type="text" value="Support check-in" required></div>
 <div class="field"><label for="cg">Goal (at least 10 characters)</label><textarea id="cg" name="goal" required minlength="10"></textarea></div>
 <div class="field"><label for="cr">First review date</label><input id="cr" name="review_on" type="date" value="{{ now()->addDays(14)->toDateString() }}" min="{{ today()->toDateString() }}" required></div>
 <div class="row"><button class="btn pri" type="submit">Create case</button><button class="btn" type="button" data-close>Cancel</button></div></form></dialog>
<dialog id="bgn" aria-label="Break-glass for restricted notes"><h2>Break-glass: restricted notes</h2><form method="post" action="{{ route('students.break_glass', $s) }}">@csrf<input type="hidden" name="scope" value="notes">
 <div class="field"><label for="bgr">Reason (at least 15 characters)</label><textarea id="bgr" name="reason" required minlength="15" maxlength="300"></textarea></div>
 <div class="row"><button class="btn pri" type="submit">Open for 60 minutes</button><button class="btn" type="button" data-close>Cancel</button></div></form></dialog>
@endsection
