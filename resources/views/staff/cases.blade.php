@extends('layouts.app')
@section('title', 'Cases')
@section('content')
@include('partials.head', ['title' => 'Support cases', 'sub' => 'Each case has an owner, a goal, review dates and a documented closure.'])
<div class="tabs" role="tablist"><a href="{{ route('cases.index') }}" class="btn sm ghost" @if($tab==='open') aria-current="page" style="font-weight:800" @endif>Open</a><a href="{{ route('cases.index', ['tab'=>'closed']) }}" class="btn sm ghost" @if($tab==='closed') aria-current="page" style="font-weight:800" @endif>Closed</a></div>
@forelse($cases as $c)
<div class="card"><div class="row sp"><h3><a href="{{ route('cases.show', $c) }}">{{ $c->title }}</a></h3>@if($c->status==='open')@if($c->isOverdue())<span class="chip bad">Review overdue</span>@else<span class="chip">Review {{ $c->review_on->format('j M') }}</span>@endif @else<span class="chip ok">{{ \App\Http\Controllers\CaseController::OUTCOMES[$c->outcome] ?? $c->outcome }}</span>@endif</div>
<p class="small muted">{{ $c->student->label(auth()->user()) }} · owner {{ $c->owner->name }}</p></div>
@empty<div class="card empty"><h2>No {{ $tab }} cases</h2></div>@endforelse
@endsection
