@extends('layouts.app')
@section('title', 'Retention')
@section('content')
@include('partials.head', ['title' => 'Retention policy', 'sub' => 'Periods below are placeholders, not legal advice. Confirm with counsel. Only approved policies are enforced; nothing is deleted automatically unless approved.'])
@if($preview)<div class="callout {{ $preview['dry'] ? '' : 'ok' }}" role="status"><b>{{ $preview['dry'] ? 'Preview: would remove' : 'Removed' }}</b> {{ json_encode($preview['counts']) }}</div>@endif
@foreach($policies as $p)
<div class="card"><form method="post" action="{{ route('retention.update', $p) }}" class="inline-form">@csrf @method('put')<b style="min-width:120px">{{ ucfirst(str_replace('_',' ',$p->data_type)) }}</b><label class="sr" for="y{{ $p->id }}">Years</label><input id="y{{ $p->id }}" name="years" type="text" inputmode="numeric" value="{{ $p->years }}" style="max-width:80px"> years
<label><input type="checkbox" name="approve" value="1" @checked($p->approved_at)> approved by the school</label><button class="btn sm" type="submit">Save</button> @if($p->approved_at)<span class="chip ok">approved {{ $p->approved_at->format('j M Y') }}</span>@else<span class="chip warn">placeholder, not enforced</span>@endif</form></div>
@endforeach
<div class="card"><h2>Purge</h2><form method="post" action="{{ route('retention.purge') }}" class="inline-form">@csrf<button class="btn" name="mode" value="preview" type="submit">Preview what is due</button><label><input type="checkbox" name="confirm" value="1"> I confirm deletion cannot be undone</label><button class="btn pri" name="mode" value="purge" type="submit">Run purge</button></form></div>
@endsection
