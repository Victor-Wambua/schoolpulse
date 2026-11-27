@extends('layouts.app')
@section('title', __('guardian.permissions'))
@section('content')
@include('guardian._shell')
@include('partials.head', ['title' => __('guardian.permissions'), 'sub' => app()->getLocale()==='sw' ? 'Wewe ndiye unaamua nini kinashirikiwa nawe.' : 'You decide what is shared with you. Changes apply immediately.'])
<div class="card"><form method="post" action="{{ route('guardian.permissions.update', ['child' => $s->public_id]) }}">@csrf
@foreach(['consent_notify'=>'Email notices when my child is absent or late','consent_sms'=>'SMS notices (no SMS provider is connected in this demo)','consent_results'=>'Show my child\'s results in this app','consent_plan'=>'Show agreed support plans'] as $k=>$l)<div class="sw"><div><label for="{{ $k }}" style="margin:0">{{ $l }}</label></div><input id="{{ $k }}" type="checkbox" name="{{ $k }}" value="1" @checked($link->$k)></div>@endforeach
<button class="btn pri" type="submit" style="margin-top:12px">Save choices</button></form></div>
<div class="card"><h2>Your child's data</h2>
<form method="post" action="{{ route('guardian.requests', ['child' => $s->public_id]) }}" class="inline-form">@csrf<select name="type" aria-label="Request type"><option value="export">Ask for a copy of my child's data</option><option value="access_log">Ask who has viewed my child's record</option><option value="deletion">Ask for my child's data to be deleted</option></select><button class="btn" type="submit">Send request</button></form>
<ul class="rowlist">@foreach($reqs as $q)<li>{{ ucfirst(str_replace('_',' ',$q->type)) }} · {{ $q->created_at->format('j M Y') }} · <span class="chip">{{ str_replace('_',' ',$q->stage) }}</span></li>@endforeach</ul></div>
@if($logs)<div class="card"><h2>Who viewed your child's record</h2><ul class="rowlist small">@foreach($logs as $l)<li>{{ $l->created_at->format('Y-m-d H:i') }} · {{ $l->user_role }} · {{ $l->action }}</li>@endforeach</ul></div>@endif
@endsection
