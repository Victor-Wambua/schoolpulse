@extends('layouts.app')
@section('title', __('guardian.messages'))
@section('content')
@include('guardian._shell')
@include('partials.head', ['title' => __('guardian.messages')])
<div class="card"><form method="post" action="{{ route('guardian.messages.send', ['child' => $s->public_id]) }}">@csrf<div class="field"><label for="mb">{{ app()->getLocale()==='sw' ? 'Andika ujumbe kwa shule' : 'Write to the school' }}</label><textarea id="mb" name="body" required minlength="5" maxlength="2000"></textarea></div><button class="btn pri" type="submit">{{ app()->getLocale()==='sw' ? 'Tuma' : 'Send' }}</button></form></div>
@foreach($msgs as $m)<div class="card"><p class="small muted">{{ $m->created_at->format('j M Y H:i') }} · {{ $m->direction === 'in' ? (app()->getLocale()==='sw' ? 'Wewe' : 'You') : 'School' }}</p><p>{{ $m->body }}</p></div>@endforeach
@endsection
