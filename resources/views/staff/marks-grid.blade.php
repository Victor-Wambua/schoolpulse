@extends('layouts.app')
@section('title', 'Enter marks')
@section('content')
@include('partials.head', ['title' => $a->name.' (out of '.rtrim(rtrim(number_format($a->max_score, 1), '0'), '.').')', 'sub' => $a->schoolClass->name.' · '.$a->subject->name.' · type a mark, ABS (absent) or EXC (excused). Enter or ↓ moves to the next learner.'])
@if($a->submitted_at)<div class="callout">Submitted. Corrections are allowed and are logged; flags will be recalculated.</div>@endif
<form method="post" action="{{ route('marks.save', $a) }}" class="card">@csrf
  <div class="row sp"><div class="small" id="gsum" aria-live="polite">{{ $stats['entered'] }} entered</div></div>
  <div class="tbl-wrap"><table id="markgrid" data-max="{{ $a->max_score }}"><thead><tr><th>Learner</th><th>Mark</th></tr></thead><tbody>
  @foreach($students as $s)
    <tr><td>{{ $s->label(auth()->user()) }}<br><span class="small muted">{{ $s->admission_no }}</span></td>
    <td><input class="mark" type="text" inputmode="decimal" autocomplete="off" name="cells[{{ $s->id }}]" data-sid="{{ $s->id }}" value="{{ $cells[$s->id] }}" aria-label="Mark for {{ $s->label(auth()->user()) }} out of {{ $a->max_score }}" @if(isset($cellErrors[$s->id])) aria-invalid="true" @endif><div class="err" id="e-{{ $s->id }}" role="alert">{{ $cellErrors[$s->id] ?? '' }}</div></td></tr>
  @endforeach
  </tbody></table></div>
  <div class="stickybar"><button class="btn" type="submit" name="action" value="draft">Save draft</button><button class="btn pri" id="gsubmit" type="submit" name="action" value="submit">{{ $a->submitted_at ? 'Save corrections' : 'Submit marks' }}</button></div>
</form>
@endsection
