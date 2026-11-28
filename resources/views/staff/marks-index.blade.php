@extends('layouts.app')
@section('title', 'Marks')
@section('content')
@include('partials.head', ['title' => 'Assessments and marks', 'sub' => 'Pick an assessment to enter marks, or create one.'])
<div class="card"><h2>Recent assessments</h2>
<div class="tbl-wrap"><table class="stack-m cmp"><thead><tr><th>Assessment</th><th>Class</th><th>Subject</th><th>Date</th><th>Status</th><th><span class="sr">Action</span></th></tr></thead><tbody>
@forelse($list as $a)<tr><td data-l="Assessment">{{ $a->name }}</td><td data-l="Class">{{ $a->schoolClass->name }}</td><td data-l="Subject">{{ $a->subject->name }}</td><td data-l="Date">{{ $a->held_on->format('j M Y') }}</td><td data-l="Status">@if($a->submitted_at)<span class="chip ok">Submitted</span>@else<span class="chip warn">Draft / no marks yet</span>@endif</td><td><a class="btn sm" href="{{ route('marks.show', $a) }}">{{ $a->submitted_at ? 'View / correct' : 'Enter marks' }}</a></td></tr>
@empty<tr><td colspan="6" class="muted">No assessments yet.</td></tr>@endforelse</tbody></table></div></div>
<div class="card"><h2>New assessment</h2>
<form method="post" action="{{ route('marks.store') }}" class="grid g3">@csrf
 <div class="field"><label for="n">Name</label><input id="n" name="name" type="text" maxlength="120" required value="{{ old('name') }}"></div>
 <div class="field"><label for="c">Class</label><select id="c" name="class_id">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
 <div class="field"><label for="s">Subject</label><select id="s" name="subject_id">@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
 <div class="field"><label for="t">Term</label><select id="t" name="term_id">@foreach($terms as $t)<option value="{{ $t->id }}" @selected($term && $t->id === $term->id)>{{ $t->name }}</option>@endforeach</select></div>
 <div class="field"><label for="m">Maximum mark</label><input id="m" name="max_score" type="text" inputmode="decimal" value="{{ old('max_score', 40) }}" required></div>
 <div class="field"><label for="d">Date held</label><input id="d" name="held_on" type="date" value="{{ old('held_on', today()->toDateString()) }}" required></div>
 <div><button class="btn pri" type="submit">Create</button></div>
</form></div>
@endsection
