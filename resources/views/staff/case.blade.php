@extends('layouts.app')
@section('title', 'Support case')
@section('content')
@include('partials.head', ['title' => $c->title, 'sub' => $c->student->label(auth()->user()).' · '.($c->status === 'open' ? 'open' : 'closed')])
<div class="card"><h2>Goal</h2><p>{{ $c->goal }}</p>
@if($c->status === 'closed')<div class="callout ok"><b>Closed {{ $c->closed_at->format('j M Y') }} — {{ $outcomes[$c->outcome] ?? $c->outcome }}.</b> Reason: {{ $c->closure_reason }}</div>@endif</div>
@if($c->status === 'open')
<div class="card"><h2>Owner and review</h2>
<form method="post" action="{{ route('cases.update', $c) }}" class="grid g3">@csrf @method('patch')
 <div class="field"><label for="ow">Owner</label><select id="ow" name="owner_id">@foreach($staff as $s)<option value="{{ $s->id }}" @selected($s->id === $c->owner_id)>{{ $s->name }}</option>@endforeach</select></div>
 <div class="field"><label for="rv">Next review date</label><input id="rv" type="date" name="review_on" value="{{ $c->review_on->toDateString() }}" min="{{ today()->toDateString() }}">@if($c->isOverdue())<div class="err">Review is overdue; set a new date after the review.</div>@endif</div>
 <div class="field"><label><input type="checkbox" name="share_with_guardian" value="1" @checked($c->share_with_guardian)> Show goal to guardian (only if they agreed to see plans)</label></div>
 <div><button class="btn pri" type="submit">Save</button></div></form></div>
@endif
<div class="card"><h2>Timeline</h2><div class="tl">@foreach($c->actions as $a)<div><b>{{ $a->created_at->format('j M Y') }}</b> · {{ $a->user->name }}<br>{{ $a->body }}</div>@endforeach</div>
@if($c->status === 'open')<form method="post" action="{{ route('cases.action', $c) }}">@csrf<div class="field"><label for="ab">Record an action or review note</label><textarea id="ab" name="body" required minlength="5"></textarea></div><button class="btn" type="submit">Add to timeline</button></form>@endif</div>
@if($c->status === 'open')<div class="card"><h2>Close case</h2><form method="post" action="{{ route('cases.close', $c) }}" class="grid g2">@csrf
 <div class="field"><label for="oc">Outcome</label><select id="oc" name="outcome">@foreach($outcomes as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
 <div class="field"><label for="cr">Closure reason (at least 15 characters)</label><textarea id="cr" name="closure_reason" required minlength="15"></textarea></div>
 <div><button class="btn pri" type="submit">Close case</button></div></form></div>@endif
@endsection
