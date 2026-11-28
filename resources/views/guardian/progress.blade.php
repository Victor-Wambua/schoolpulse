@extends('layouts.app')
@section('title', __('guardian.progress'))
@section('content')
@include('guardian._shell')
@include('partials.head', ['title' => __('guardian.progress'), 'sub' => app()->getLocale()==='sw' ? 'Tunaeleza kile mtoto anaweza kufanya. Hatulinganishi na watoto wengine.' : 'We describe what your child can do. We never compare your child with other children.'])
@if(! $link->consent_results)<div class="callout">{{ app()->getLocale()==='sw' ? 'Umechagua kutoona matokeo hapa.' : 'You have chosen not to see results here. You can change this under Permissions.' }}</div>
@else
@forelse($rows as $r)<div class="card"><h2 class="h3">{{ $r['name'] }}</h2><p><span class="chip brand">{{ $r['band']['label'] }}</span> {{ $r['band']['description'] }}</p><p class="small muted">{{ ['up'=>(app()->getLocale()==='sw' ? 'Imeongezeka tangu muhula uliopita' : 'Up since last term'),'down'=>(app()->getLocale()==='sw' ? 'Imepungua tangu muhula uliopita' : 'Down since last term'),'same'=>(app()->getLocale()==='sw' ? 'Karibu sawa na muhula uliopita' : 'About the same as last term'),'new'=>''][$r['trend']] }}</p></div>
@empty<div class="card empty"><h2>{{ app()->getLocale()==='sw' ? 'Hakuna matokeo bado' : 'No results yet' }}</h2></div>@endforelse
@endif
@endsection
