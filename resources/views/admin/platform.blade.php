@extends('layouts.app')
@section('title', 'Schools')
@section('content')
@include('partials.head', ['title' => 'Schools', 'sub' => 'Platform administration. This role cannot open any learner data.'])
@if($temp)<div class="callout warn" role="status">One-time password for {{ $temp['email'] }}: <code>{{ $temp['password'] }}</code>. Shown once.</div>@endif
<div class="card"><ul class="rowlist">@foreach($schools as $s)<li>{{ $s->name }} <span class="small muted">({{ $s->code }} · {{ $s->data_origin }})</span></li>@endforeach</ul></div>
<div class="card"><h2>Register a school</h2><form method="post" action="{{ route('platform.schools.store') }}" class="grid g2">@csrf
<div class="field"><label for="sn">School name</label><input id="sn" name="name" required></div><div class="field"><label for="sc">Code</label><input id="sc" name="code" required></div>
<div class="field"><label for="an">First school admin name</label><input id="an" name="admin_name" required></div><div class="field"><label for="ae">First school admin email</label><input id="ae" name="admin_email" type="email" required></div>
<div><button class="btn pri" type="submit">Register</button></div></form></div>
@endsection
