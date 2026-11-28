@extends('layouts.app')
@section('title', 'To review')
@section('content')
@include('partials.head', ['title' => 'Learners who may need support', 'sub' => 'Suggestions from the school\'s own rules. They are prompts, not conclusions. You know your learners best.'])
<details class="callout" open data-mobile-closed><summary><b>How this list works</b></summary>Every suggestion shows the rule, the data it used and the threshold. Items are ordered by rule, then roll number, never by “risk”. Dismissing needs a reason. @if(auth()->user()->isLeader())<a href="{{ route('rules.index') }}">See all rules</a> @else Your head teacher can see all the rules @endif(starting thresholds are examples, not validated cut-offs).</details>
<form method="get" class="row" style="margin-bottom:12px"><label class="sr" for="rf">Filter by rule</label><select id="rf" name="rule" class="sel-inline" data-autosubmit><option value="">All rules ({{ $flags->count() }})</option>@foreach($rules as $k => $r)<option value="{{ $k }}" @selected($rule === $k)>{{ $k }} · {{ $r['name'] }}</option>@endforeach</select><noscript><button class="btn sm">Filter</button></noscript></form>
@forelse($flags as $f)
<div class="card flag" id="flag-{{ $f->public_id }}">
  <h2 class="h3"><a href="{{ route('students.show', $f->student) }}">{{ $f->student->label(auth()->user()) }}</a> <span class="chip warn">May need support</span> <span class="chip">{{ $f->rule_key }}</span> @if(auth()->user()->isLeader() || auth()->user()->isRole('case_manager'))<span class="chip">{{ $f->student->currentEnrolment?->schoolClass?->name }}</span>@endif</h2>
  <details class="why" open data-mobile-closed><summary><b>Rule {{ $f->rule_key }}: {{ $rules[$f->rule_key]['name'] }}{{ $f->sub_key ? ' · '.$f->sub_key : '' }}</b> <span class="small muted when-closed">· show the data and threshold</span></summary>
    <ul>@foreach($f->data_points as $p)<li>{{ $p }}</li>@endforeach</ul>
    <div class="small muted" style="margin-top:6px">Threshold set by school: {{ $f->threshold_text }} · Rule version {{ $f->rule_version }} · Computed {{ $f->computed_at->format('j M Y H:i') }} · Data source: registers and recorded marks (synthetic)</div></details>
  <div class="row"><button class="btn sm pri" data-dialog="case-{{ $f->public_id }}" type="button">Start support case</button><button class="btn sm" data-dialog="dis-{{ $f->public_id }}" type="button">Dismiss with reason</button><a class="btn sm ghost" href="{{ route('students.show', $f->student) }}">Open record</a></div>
  <dialog id="dis-{{ $f->public_id }}" aria-label="Dismiss suggestion"><h2>Dismiss this suggestion</h2><form method="post" action="{{ route('flags.dismiss', $f) }}">@csrf
    <div class="field"><label for="rs-{{ $f->public_id }}">Reason (required)</label><select id="rs-{{ $f->public_id }}" name="reason" data-other="ot-{{ $f->public_id }}">@foreach($reasons as $x)<option>{{ $x }}</option>@endforeach</select></div>
    <div class="field" id="ot-{{ $f->public_id }}" hidden><label for="dt-{{ $f->public_id }}">Tell us more (at least 5 characters)</label><input id="dt-{{ $f->public_id }}" name="detail" type="text" maxlength="300"></div>
    <div class="row"><button class="btn pri" type="submit">Dismiss</button><button class="btn" type="button" data-close>Cancel</button></div></form></dialog>
  <dialog id="case-{{ $f->public_id }}" aria-label="Start a support case"><h2>Start a support case</h2><p class="muted small">The guardian is not contacted automatically.</p><form method="post" action="{{ route('flags.case', $f) }}">@csrf
    <div class="field"><label for="ct-{{ $f->public_id }}">Title</label><input id="ct-{{ $f->public_id }}" name="title" type="text" value="Support check-in" maxlength="120" required></div>
    <div class="field"><label for="cg-{{ $f->public_id }}">Goal (at least 10 characters)</label><textarea id="cg-{{ $f->public_id }}" name="goal" required minlength="10"></textarea></div>
    <div class="field"><label for="cr-{{ $f->public_id }}">First review date</label><input id="cr-{{ $f->public_id }}" name="review_on" type="date" value="{{ now()->addDays(14)->toDateString() }}" min="{{ today()->toDateString() }}" required></div>
    <div class="row"><button class="btn pri" type="submit">Create case (owner: you)</button><button class="btn" type="button" data-close>Cancel</button></div></form></dialog>
</div>
@empty
<div class="card empty"><h2>Nothing to review</h2><p>No learners match the current rules. You can still add a note about anyone from their page.</p></div>
@endforelse
@endsection
