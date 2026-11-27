@extends('layouts.app')
@section('title', 'Report')
@section('content')
<div class="page-h"><h1>{{ $rep['title'] }}</h1><p>{{ $rep['stamp']['term'] }} · Synthetic demonstration data</p></div>
<div class="row no-print" style="margin-bottom:12px"><button class="btn" type="button" onclick="window.print()">Print</button><a class="btn" href="{{ route('reports.run', array_merge($query, ['format'=>'csv'])) }}">Download CSV</a></div>
<div class="card"><div class="tbl-wrap"><table class="num"><thead><tr>@foreach($rep['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead><tbody>
@forelse($rep['rows'] as $row)<tr>@foreach($row as $i => $v)<td class="{{ $i ? 'n' : '' }}">{{ $v }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($rep['columns']) }}" class="muted">No data for these parameters.</td></tr>@endforelse</tbody></table></div>
@foreach($rep['notes'] as $n)<p class="small muted">{{ $n }}</p>@endforeach
<dl class="stamp"><dt>Reproducibility stamp</dt><dd>sha256 {{ $rep['stamp']['checksum'] }}</dd><dt>Generated</dt><dd>{{ $rep['stamp']['generated_at'] }} (role: {{ $rep['stamp']['generated_by_role'] }})</dd><dt>Parameters</dt><dd>{{ json_encode($rep['stamp']['parameters']) }}</dd><dt>Grading scheme</dt><dd>{{ $rep['stamp']['grading_scheme'] }}</dd><dt>Rule versions</dt><dd>{{ json_encode($rep['stamp']['rule_versions']) }}</dd><dt>Data origin</dt><dd>{{ $rep['stamp']['data_origin'] }}</dd></dl></div>
@endsection
