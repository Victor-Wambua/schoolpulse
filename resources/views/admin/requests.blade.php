@extends('layouts.app')
@section('title', 'Data requests')
@section('content')
@include('partials.head', ['title' => 'Data requests', 'sub' => 'Guardian requests for a copy of a child\'s data, deletion, or the access log.'])
@foreach($reqs as $q)
<div class="card"><div class="row sp"><h2 class="h3">{{ ucfirst(str_replace('_',' ',$q->type)) }} request #{{ $q->id }}</h2><span class="chip {{ $q->stage==='completed' ? 'ok' : ($q->stage==='refused' ? 'bad' : 'brand') }}">{{ str_replace('_',' ',$q->stage) }}</span></div>
<p class="small muted">Learner {{ $q->student?->admission_no ?? '(removed)' }} · requested {{ $q->created_at->format('j M Y') }}</p>
@if($q->type === 'deletion' && $q->student && $q->student->legal_hold)<div class="callout warn">Legal hold: {{ $q->student->legal_hold_note }}. Deletion is blocked.</div>@endif
@if(! in_array($q->stage, ['completed','refused']))<form method="post" action="{{ route('requests.advance', $q) }}" class="inline-form">@csrf<input type="hidden" name="action" value="advance"><button class="btn pri sm" type="submit">Advance to next stage</button></form>
<form method="post" action="{{ route('requests.advance', $q) }}" class="inline-form" style="margin-top:8px">@csrf<input type="hidden" name="action" value="refuse"><input name="note" placeholder="Reason for refusing" aria-label="Reason for refusing" maxlength="500" style="max-width:320px"><button class="btn sm" type="submit">Refuse</button></form>@endif
@if($q->type === 'export' && in_array($q->stage, ['prepared','completed']) && $q->student)<a class="btn sm" href="{{ route('requests.export', $q) }}">Download JSON copy</a>@endif</div>
@endforeach
@if($reqs->isEmpty())<div class="card empty"><h2>No requests</h2></div>@endif
<div class="card"><h2>Legal hold</h2><p class="small muted">A held learner cannot be deleted or purged. Record why.</p>
<form method="post" action="{{ route('requests.hold') }}" class="inline-form">@csrf<input name="admission_no" placeholder="Admission number" required aria-label="Admission number" style="max-width:180px"><select name="on" aria-label="Hold"><option value="1">Set hold</option><option value="0">Clear hold</option></select><input name="note" placeholder="Reason / reference" aria-label="Reason" style="max-width:300px"><button class="btn sm" type="submit">Apply</button></form>
@if($held->count())<p class="small">Currently held: {{ $held->pluck('admission_no')->join(', ') }}</p>@endif</div>
@endsection
