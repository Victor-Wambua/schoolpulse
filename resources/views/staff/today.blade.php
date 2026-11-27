@extends('layouts.app')
@section('title', 'Today')
@section('content')
@include('partials.head', ['title' => 'Today', 'sub' => now()->format('l j F Y')])
@if($notes->count())<div class="callout warn" role="status"><b>Reminders</b><ul style="margin:4px 0 0;padding-left:18px">@foreach($notes as $n)<li>{{ $n->data['text'] ?? '' }} <a href="{{ $n->data['url'] ?? '#' }}">Open</a></li>@endforeach</ul></div>@endif
<div class="grid g2">
  <div class="card"><h2>Attendance</h2>
    @forelse($classes as $c)
      <p class="row sp"><span>{{ $c->name }}</span>@if(in_array($c->id, $done))<span class="chip ok">✓ Register submitted</span>@else<span class="chip warn">Not taken yet</span>@endif</p>
    @empty<p class="muted">You are not the class teacher of a class.</p>@endforelse
    @if($classes->count())<a class="btn pri" href="{{ route('attendance.index') }}">Take attendance</a>@endif
  </div>
  <div class="card"><h2>Marks</h2>
    @forelse($pending as $a)<p class="row sp"><span>{{ $a->name }} · {{ $a->schoolClass->name }}</span><a class="btn sm" href="{{ route('marks.show', $a) }}">Enter marks</a></p>
    @empty<p class="muted">No assessments waiting for marks.</p>@endforelse
    <a class="btn" href="{{ route('marks.index') }}">All assessments</a>
  </div>
  <a class="card" href="{{ route('review.index') }}" style="text-decoration:none;color:inherit"><h2>Learners who may need support</h2><p><b>{{ $flagCount }}</b> suggestion(s) from the school's rules. You decide what, if anything, to do.</p></a>
  <div class="card"><h2>My cases</h2>
    @forelse($cases as $c)<p class="row sp"><a href="{{ route('cases.show', $c) }}">{{ $c->title }}</a>@if($c->isOverdue())<span class="chip bad">Review overdue</span>@else<span class="chip">Review {{ $c->review_on->format('j M') }}</span>@endif</p>
    @empty<p class="muted">No open cases.</p>@endforelse
  </div>
</div>
@if($drafts->count())
<div class="card"><h2>Drafts waiting</h2><p class="muted small">Messages to guardians are never sent without your approval.</p>
@foreach($drafts as $d)<div class="row sp" style="border-top:1px solid var(--rule);padding-top:8px"><span>Message draft #{{ $d->id }}</span>
  <form method="post" action="{{ route('messages.send', $d) }}">@csrf<button class="btn sm pri" type="submit">Approve &amp; send</button></form></div>@endforeach</div>
@endif
@endsection
