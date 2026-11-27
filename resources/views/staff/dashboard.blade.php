@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@include('partials.head', ['title' => 'School dashboard', 'sub' => $term->name.' · aggregates only; no individual learner is ranked or listed here'])
<div class="grid g4 keep2" style="margin-bottom:16px">
 <div class="kpi"><b>{{ $rate !== null ? $rate.'%' : '–' }}</b><span>Attendance (present or late)</span></div>
 <div class="kpi"><b>{{ $submitted }}/{{ $planned }}</b><span>Assessments with marks submitted</span></div>
 <div class="kpi"><b>{{ $flagCount }}</b><span>Suggestions to review (not a ranking)</span></div>
 <div class="kpi"><b>{{ $open }}</b><span>Open cases{{ $overdue ? ' · '.$overdue.' overdue' : '' }}</span></div>
</div>
<div class="row" style="margin-bottom:12px">@foreach(['school'=>'School','classes'=>'Classes','subjects'=>'Subjects','cohorts'=>'Cohorts'] as $k=>$l)<a class="btn sm {{ $tab===$k ? 'pri' : '' }}" href="{{ route('dashboard', ['tab'=>$k]) }}" @if($tab===$k) aria-current="page" @endif>{{ $l }}</a>@endforeach</div>
@if($tab === 'school')
<div class="card"><h2>Attendance by week</h2>
@php($w = array_values($weekly))@php($n = count($w))
@if($n > 1)<svg class="chart" viewBox="0 0 600 180" width="100%" role="img" aria-label="Weekly attendance percentage, {{ $n }} weeks"><line x1="30" y1="150" x2="590" y2="150" stroke="var(--chart-grid)"/><text x="0" y="14">100</text><text x="6" y="154">50</text>
<polyline fill="none" stroke="var(--chart-a)" stroke-width="3" points="@foreach($w as $i => $v){{ 30 + $i * (560 / ($n - 1)) }},{{ 150 - max(0, $v - 50) * 2.6 }} @endforeach"/>@foreach($w as $i => $v)<circle cx="{{ 30 + $i * (560 / ($n - 1)) }}" cy="{{ 150 - max(0, $v - 50) * 2.6 }}" r="3.5" fill="var(--chart-a)"/>@endforeach</svg>@endif
<details open><summary class="small">Table version</summary><table class="num"><thead><tr><th>Week starting</th><th>Attendance %</th></tr></thead><tbody>@foreach($weekly as $d=>$v)<tr><td>{{ $d }}</td><td class="n">{{ $v }}</td></tr>@endforeach</tbody></table></details></div>
<div class="card"><h2>Subject averages: {{ $term->name }} vs {{ $prev?->name ?? 'previous term' }}</h2><div class="bars">@foreach($subjectAvg as $name => [$c, $p])<div class="bar"><span>{{ $name }}</span><div><i style="width:{{ $c ?? 0 }}%"></i></div><span class="val">{{ $c !== null ? $c.'%' : '–' }}{{ $p !== null ? ' ('.$p.'%)' : '' }}</span></div>@endforeach</div></div>
@elseif($tab === 'classes')
<div class="card"><h2>Classes (counts only)</h2><div class="tbl-wrap"><table class="stack-m num"><thead><tr><th>Class</th><th>Learners</th><th>Attendance %</th><th>Suggestions open</th></tr></thead><tbody>@foreach($classes as $c)<tr><td data-l="Class">{{ $c['name'] }}</td><td class="n" data-l="Learners">{{ $c['learners'] }}</td><td class="n" data-l="Attendance">{{ $c['rate'] ?? '–' }}</td><td class="n" data-l="Suggestions">{{ $c['flags'] }}</td></tr>@endforeach</tbody></table></div></div>
@elseif($tab === 'subjects')
<div class="card"><h2>Subjects</h2><p class="small muted">Choose a subject report for a class-by-class comparison with the previous term.</p><ul class="rowlist">@foreach(\App\Models\Subject::orderBy('name')->get() as $s)<li><a href="{{ route('reports.run', ['type'=>'subject','subject_id'=>$s->id]) }}">{{ $s->name }}</a></li>@endforeach</ul></div>
@else
<div class="card"><h2>{{ $cohort['title'] }}</h2><div class="tbl-wrap"><table class="num"><thead><tr>@foreach($cohort['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead><tbody>@foreach($cohort['rows'] as $row)<tr>@foreach($row as $i=>$v)<td class="{{ $i ? 'n' : '' }}">{{ $v }}</td>@endforeach</tr>@endforeach</tbody></table></div><p class="small muted">{{ implode(' ', $cohort['notes']) }}</p></div>
@endif
@endsection
