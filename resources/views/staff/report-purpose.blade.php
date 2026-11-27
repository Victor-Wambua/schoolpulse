@extends('layouts.app')
@section('title', 'Learner report')
@section('content')
@include('partials.head', ['title' => 'Learner report', 'sub' => $student->admission_no.' · trends only, no ranks. A purpose is required and logged.'])
<div class="card"><form method="get" action="{{ route('reports.run') }}">
<input type="hidden" name="type" value="student"><input type="hidden" name="student" value="{{ $student->public_id }}">
<div class="field"><label for="tm">Term</label><select id="tm" name="term_id">@foreach($terms as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>
<div class="field"><label for="pp">Purpose (at least 5 characters)</label><input id="pp" name="purpose" type="text" minlength="5" maxlength="200" required placeholder="e.g. Term review meeting with guardian"></div>
<div class="row"><button class="btn pri" name="format" value="html" type="submit">View</button><button class="btn" name="format" value="csv" type="submit">Download CSV</button></div></form></div>
@endsection
