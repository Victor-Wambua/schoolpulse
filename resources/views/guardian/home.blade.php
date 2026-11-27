@extends('layouts.app')
@section('title', __('guardian.home'))
@section('content')
@include('guardian._shell')
@include('partials.head', ['title' => __('guardian.home')])
<div class="card"><h2>{{ app()->getLocale()==='sw' ? 'Mahudhurio muhula huu' : 'Attendance this term' }}</h2>
@if($att['days'])<p>{{ app()->getLocale()==='sw' ? 'Mtoto wako amehudhuria' : 'Your child was in school' }} <b>{{ $att['P'] + $att['L'] }}</b> / {{ $att['days'] }} {{ app()->getLocale()==='sw' ? 'siku' : 'days' }} ({{ $att['rate'] }}%).</p>
<p>{{ app()->getLocale()==='sw' ? 'Kuchelewa' : 'Late' }}: {{ $att['L'] }} · {{ app()->getLocale()==='sw' ? 'Kutokuwepo (bila ruhusa)' : 'Absent (not excused)' }}: {{ $att['A'] }} · {{ app()->getLocale()==='sw' ? 'Kutokuwepo (kwa ruhusa)' : 'Absent (excused)' }}: {{ $att['E'] }}</p>@else<p class="muted">{{ app()->getLocale()==='sw' ? 'Bado hakuna mahudhurio yaliyorekodiwa.' : 'No attendance recorded yet.' }}</p>@endif</div>
<p class="small muted">{{ app()->getLocale()==='sw' ? 'Data ya majaribio tu (kubuniwa).' : 'Synthetic demonstration data only.' }}</p>
@endsection
