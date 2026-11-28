@extends('layouts.app')
@section('title', __('guardian.plan'))
@section('content')
@include('guardian._shell')
@include('partials.head', ['title' => __('guardian.plan')])
@if(! $link->consent_plan)<div class="callout">{{ app()->getLocale()==='sw' ? 'Hujakubali kuona mpango wa msaada. Unaweza kubadilisha hili kwenye Ruhusa.' : 'You have not agreed to see support plans. You can change this under Permissions.' }}</div>
@else @forelse($cases as $c)<div class="card"><h2 class="h3">{{ $c->title }}</h2><p>{{ $c->goal }}</p><p class="small muted">{{ app()->getLocale()==='sw' ? 'Mapitio yajayo' : 'Next review' }}: {{ $c->review_on->format('j M Y') }}</p></div>
@empty<div class="card empty"><h2>{{ app()->getLocale()==='sw' ? 'Hakuna mpango ulioshirikiwa' : 'No shared plan' }}</h2></div>@endforelse @endif
@endsection
