@extends('layouts.app')
@section('title', 'Reports')
@section('content')
@include('partials.head', ['title' => 'Reports', 'sub' => 'Printable pages and CSV. Every report carries a reproducibility stamp. Learner-level reports need a purpose and are logged.'])
@foreach($types as $k => $label)
<div class="card"><h2>{{ $label }} report</h2>
<form method="get" action="{{ route('reports.run') }}" class="grid g3"><input type="hidden" name="type" value="{{ $k }}">
 <div class="field"><label for="t-{{ $k }}">Term</label><select id="t-{{ $k }}" name="term_id">@foreach($terms as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>
 @if($k === 'class')<div class="field"><label for="c-{{ $k }}">Class</label><select id="c-{{ $k }}" name="class_id">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>@endif
 @if($k === 'subject')<div class="field"><label for="s-{{ $k }}">Subject</label><select id="s-{{ $k }}" name="subject_id">@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>@endif
 @if($k === 'intervention')<div class="field"><label for="p-{{ $k }}">Purpose (required)</label><input id="p-{{ $k }}" name="purpose" type="text" minlength="5" maxlength="200" required></div>@endif
 @if($k === 'student')<p class="small muted" style="grid-column:1/-1">Open a learner and choose “Learner report”.</p>@endif
 @if($k !== 'student')<div class="row"><button class="btn pri" type="submit" name="format" value="html">View</button><button class="btn" type="submit" name="format" value="csv">Download CSV</button></div>@endif
</form></div>
@endforeach
@endsection
