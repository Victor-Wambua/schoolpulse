@extends('layouts.app')
@section('title', 'Import')
@section('content')
@include('partials.head', ['title' => 'Import learners (CSV)', 'sub' => 'CSV is the only exchange format. There is no NEMIS/KEMIS integration. Check the report, then confirm.'])
@if(! $run)
<div class="card"><form method="post" action="{{ route('import.analyse') }}" enctype="multipart/form-data">@csrf
 <div class="field"><label for="f">CSV file (UTF-8, at most 1 MB and 2000 rows)</label><input id="f" name="file" type="file" accept=".csv,text/csv" required></div>
 <p class="small muted">Required columns: admission_no, first_name, last_name, class. Optional: upi, guardian_name, guardian_email, guardian_relationship. <a href="{{ route('import.sample') }}">Download a synthetic sample</a>.</p>
 <button class="btn pri" type="submit">Check file</button></form></div>
@else
<div class="card"><h2>Validation report</h2><p><b>{{ $run->accepted }}</b> accepted · <b>{{ $run->rejected }}</b> rejected · {{ $run->total }} lines</p>
<div class="tbl-wrap"><table><thead><tr><th>Line</th><th>Result</th><th>Detail</th></tr></thead><tbody>@foreach($run->report['lines'] as $l)<tr><td>{{ $l['line'] }}</td><td><span class="chip {{ $l['status']==='accepted' ? 'ok' : ($l['status']==='rejected' ? 'bad' : 'warn') }}">{{ $l['status'] }}</span></td><td>{{ $l['message'] }}</td></tr>@endforeach</tbody></table></div>
@if(! $run->applied && $run->accepted > 0)<form method="post" action="{{ route('import.apply', $run) }}" style="margin-top:12px">@csrf<button class="btn pri" type="submit">Import {{ $run->accepted }} learner(s)</button></form>@endif</div>
@endif
<div class="card"><h2>Recent imports</h2><ul class="rowlist">@forelse($runs as $x)<li>{{ $x->created_at->format('j M H:i') }} · {{ $x->accepted }} accepted, {{ $x->rejected }} rejected · {{ $x->applied ? 'applied' : 'not applied' }}</li>@empty<li class="muted">None.</li>@endforelse</ul></div>
@endsection
