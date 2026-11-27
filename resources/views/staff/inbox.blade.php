@extends('layouts.app')
@section('title', 'Guardian messages')
@section('content')
@include('partials.head', ['title' => 'Guardian messages', 'sub' => 'Replies stay in the portal. Nothing is sent by email or SMS from here.'])
@forelse($msgs as $m)<div class="card"><p class="small muted">{{ $m->created_at->format('j M Y H:i') }} · about {{ $m->student->label(auth()->user()) }}</p><p>{{ $m->body }}</p>
<form method="post" action="{{ route('messages.reply', $m) }}">@csrf<div class="field"><label for="rb{{ $m->id }}">Reply</label><textarea id="rb{{ $m->id }}" name="body" required minlength="5"></textarea></div><button class="btn sm pri" type="submit">Send reply</button></form></div>
@empty<div class="card empty"><h2>No messages</h2></div>@endforelse
@endsection
