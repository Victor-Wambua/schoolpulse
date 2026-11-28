@extends('layouts.app')
@section('title', 'Access log')
@section('content')
@include('partials.head', ['title' => 'Access log', 'sub' => 'Every view of a learner record is recorded, with role and time. Names of learners are not shown here.'])
<div class="row" style="margin-bottom:12px">@foreach(['all'=>'All','break_glass'=>'Break-glass','unusual'=>'Unusual','denied'=>'Denied'] as $k=>$l)<a class="btn sm {{ $f===$k ? 'pri':'' }}" href="{{ route('privacy.log', ['f'=>$k]) }}">{{ $l }}</a>@endforeach</div>
<div class="card"><div class="tbl-wrap"><table class="stack-m"><thead><tr><th>When</th><th>Who</th><th>Learner</th><th>Action</th><th>Reason</th><th>Review</th></tr></thead><tbody>
@forelse($logs as $l)<tr><td data-l="When">{{ $l->created_at->format('Y-m-d H:i') }}</td><td data-l="Who">{{ $l->user?->name }} <span class="small muted">({{ $l->user_role }})</span></td><td data-l="Learner">{{ $l->student?->admission_no ?? '–' }}</td><td data-l="Action">{{ $l->action }} @if($l->break_glass)<span class="chip bad">break-glass</span>@endif @if($l->denied)<span class="chip warn">denied</span>@endif</td><td data-l="Reason">{{ $l->reason }}</td>
<td data-l="Review">@if($l->reviewed_at)<span class="chip ok">reviewed</span>@elseif($canReview && $l->unusual)<form method="post" action="{{ route('privacy.review', $l) }}">@csrf<button class="btn sm" type="submit">Mark reviewed</button></form>@endif</td></tr>
@empty<tr><td colspan="6" class="muted">No entries.</td></tr>@endforelse</tbody></table></div>{{ $logs->links('partials.pager') }}</div>
@endsection
