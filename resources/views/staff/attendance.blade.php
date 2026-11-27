@extends('layouts.app')
@section('title', 'Attendance')
@section('content')
@include('partials.head', ['title' => 'Class register', 'sub' => 'Everyone starts as present. Tap only the late or absent learners, then submit.'])
@if(! $class)<div class="card empty"><h2>No class</h2><p>You are not the class teacher of any class.</p></div>@else
<form method="get" class="card row" style="gap:12px"><div class="field" style="margin:0"><label for="cl">Class</label><select id="cl" name="class" class="sel-inline" onchange="this.form.submit()">@foreach($classes as $c)<option value="{{ $c->id }}" @selected($c->id === $class->id)>{{ $c->name }}</option>@endforeach</select></div>
<div class="field" style="margin:0"><label for="dt">Date</label><input id="dt" type="date" name="date" value="{{ $date->toDateString() }}" max="{{ today()->toDateString() }}" onchange="this.form.submit()"></div><noscript><button class="btn">Show</button></noscript></form>
@if($register?->submitted_at)<div class="callout ok" role="status">Register for {{ $date->format('D j M') }} was submitted at {{ $register->submitted_at->format('H:i') }}. You can correct it below; corrections are logged.</div>@endif
<form method="post" action="{{ route('attendance.store') }}" class="card" id="register">@csrf
  <input type="hidden" name="class_id" value="{{ $class->id }}"><input type="hidden" name="date" value="{{ $date->toDateString() }}">
  <div class="row sp"><div class="small" aria-live="polite"><b id="count-P">0</b> present · <b id="count-L">0</b> late · <b id="count-A">0</b> absent</div><span class="timer" id="timer" aria-label="Time taken">0 s</span></div>
  <noscript><p class="callout warn">JavaScript makes this faster, but you can also use the drop-down next to each name.</p></noscript>
  <ul class="roll">
  @foreach($students as $s)
    <li><span class="nm">{{ $s->label(auth()->user()) }}<small>{{ $s->admission_no }}</small></span>
      <select class="st-sel" name="statuses[{{ $s->id }}]" data-who="{{ $s->label(auth()->user()) }}" aria-label="Status for {{ $s->label(auth()->user()) }}">@foreach(['P'=>'Present','L'=>'Late','A'=>'Absent','E'=>'Absent, excused'] as $k=>$v)<option value="{{ $k }}" @selected(($status[$s->id] ?? 'P') === $k)>{{ $v }}</option>@endforeach</select></li>
  @endforeach
  </ul>
  <div class="stickybar"><button type="button" class="btn" id="all-present">All present</button><button class="btn pri" type="submit">Submit register</button></div>
</form>
@endif
@endsection
