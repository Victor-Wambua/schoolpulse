@extends('layouts.app')
@section('title', 'Learners')
@section('content')
@include('partials.head', ['title' => 'Learners', 'sub' => 'Ordered by admission number. There is no ranking of learners anywhere in SchoolPulse.'])
<form method="get" class="card row"><label class="sr" for="q">Search by name or admission number</label><input id="q" name="q" type="search" value="{{ $q }}" placeholder="Name or admission number" style="max-width:360px"><button class="btn pri" type="submit">Search</button></form>
<div class="card"><div class="tbl-wrap"><table class="stack-m"><thead><tr><th>Admission no</th><th>Learner</th><th>Class</th></tr></thead><tbody>
@forelse($students as $s)<tr><td data-l="Admission no">{{ $s->admission_no }}</td><td data-l="Learner"><a href="{{ route('students.show', $s) }}">{{ $s->label(auth()->user()) }}</a></td><td data-l="Class">{{ $s->currentEnrolment?->schoolClass?->name }}</td></tr>@empty<tr><td colspan="3" class="muted">No learners match.</td></tr>@endforelse</tbody></table></div></div>
@endsection
