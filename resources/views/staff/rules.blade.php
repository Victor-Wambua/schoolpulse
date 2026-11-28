@extends('layouts.app')
@section('title', 'Rules')
@section('content')
@include('partials.head', ['title' => 'Rules for “may need support”', 'sub' => 'Plain rules, set by this school, visible to everyone who sees a suggestion. There is no hidden score.'])
<div class="callout warn">Starting thresholds are <b>examples</b> chosen for demonstration. They are not research-validated cut-offs for any country. Each school should set and review its own with staff. Every change creates a new version and is logged.</div>
@if($preview)<div class="callout" role="status">Preview for {{ $preview['rule'] }} (not saved): would suggest a review for <b>{{ $preview['count'] }}</b> of {{ $preview['total'] }} learners.</div>@endif
@foreach($cfg as $k => $c)
<div class="card"><h2 class="h3">{{ $k }} · {{ $defaults[$k]['name'] }} <span class="chip">version {{ $c['version'] }}</span> @if($history[$k]->firstWhere('current', true)?->is_example)<span class="chip warn">example thresholds</span>@endif</h2>
<p class="muted">{{ $desc[$k] }}</p>
<form method="post" action="{{ route('rules.update') }}" class="grid g3 keep2">@csrf<input type="hidden" name="rule" value="{{ $k }}">
@foreach($c['params'] as $p => $v)<div class="field"><label for="r-{{ $k }}-{{ $p }}">{{ $labels[$p] }}</label><input id="r-{{ $k }}-{{ $p }}" name="params[{{ $p }}]" type="text" inputmode="numeric" value="{{ old('params.'.$p, $preview && $preview['rule'] === $k ? request('params.'.$p, $v) : $v) }}" @disabled(! $canEdit)></div>@endforeach
<div class="field"><label><input type="checkbox" name="enabled" value="1" @checked($c['enabled']) @disabled(! $canEdit)> Rule on</label></div>
@if($canEdit)<div class="row" style="grid-column:1/-1"><button class="btn" name="action" value="preview" type="submit">Preview effect</button><button class="btn pri" name="action" value="save" type="submit">Save new version</button></div>@endif
</form>
<details><summary class="small">Version history</summary><ul class="rowlist small">@foreach($history[$k] as $h)<li>v{{ $h->version }} · {{ $h->created_at->format('j M Y H:i') }} · {{ json_encode($h->params) }}{{ $h->enabled ? '' : ' · off' }}{{ $h->is_example ? ' · shipped example' : '' }}</li>@endforeach</ul></details></div>
@endforeach
<div class="card"><h2 class="h3">What these rules never do</h2><ul><li>Rank, grade or label children.</li><li>Trigger discipline, exclusion or streaming.</li><li>Contact guardians without a staff member's approval.</li></ul></div>
@endsection
