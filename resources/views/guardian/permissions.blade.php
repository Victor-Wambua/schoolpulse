@extends('layouts.app')
@section('title', __('guardian.permissions'))
@section('content')
@include('guardian._shell')
@include('partials.head', ['title' => __('guardian.permissions'), 'sub' => app()->getLocale()==='sw' ? 'Wewe ndiye unaamua nini kinashirikiwa nawe.' : 'You decide what is shared with you. Changes apply immediately.'])
<div class="card"><form method="post" action="{{ route('guardian.permissions.update', ['child' => $s->public_id]) }}">@csrf
@foreach(['consent_notify','consent_sms','consent_results','consent_plan'] as $k)@php($l = __('guardian.'.$k))<div class="sw"><div><label for="{{ $k }}" style="margin:0">{{ $l }}</label></div><input id="{{ $k }}" type="checkbox" name="{{ $k }}" value="1" @checked($link->$k)></div>@endforeach
<button class="btn pri" type="submit" style="margin-top:12px">{{ __('guardian.save_choices') }}</button></form></div>
<div class="card"><h2>{{ __('guardian.child_data') }}</h2>
<form method="post" action="{{ route('guardian.requests', ['child' => $s->public_id]) }}" class="inline-form">@csrf<select name="type" aria-label="{{ __('guardian.request_type') }}"><option value="export">{{ __('guardian.req_export') }}</option><option value="access_log">{{ __('guardian.req_access_log') }}</option><option value="deletion">{{ __('guardian.req_deletion') }}</option></select><button class="btn" type="submit">{{ __('guardian.send_request') }}</button></form>
<ul class="rowlist">@foreach($reqs as $q)<li>{{ __('guardian.type_'.$q->type) }} · {{ $q->created_at->format('j M Y') }} · <span class="chip">{{ __('guardian.stage_'.$q->stage) }}</span></li>@endforeach</ul></div>
@if($logs)<div class="card"><h2>{{ __('guardian.viewed_title') }}</h2><ul class="rowlist small">@foreach($logs as $l)<li>{{ $l->created_at->format('Y-m-d H:i') }} · {{ $l->user_role }} · {{ $l->action }}</li>@endforeach</ul></div>@endif
@endsection
