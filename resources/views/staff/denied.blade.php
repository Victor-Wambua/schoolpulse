@extends('layouts.app')
@section('title', 'Access denied')
@section('content')
@include('partials.head', ['title' => 'Access denied', 'sub' => 'This learner is not in your classes.'])
<div class="card"><p>The attempt has been logged. If you have a legitimate reason to open this record (for example a safeguarding concern), you can use break-glass access. Your reason is recorded and reviewed.</p>
@if($canBreakGlass)<button class="btn hl" type="button" data-dialog="bg">Break-glass access</button>
<dialog id="bg" aria-label="Break-glass access"><h2>Break-glass access</h2><form method="post" action="{{ route('students.break_glass', $student) }}">@csrf<input type="hidden" name="scope" value="record">
<div class="field"><label for="bgr">Reason (at least 15 characters)</label><textarea id="bgr" name="reason" required minlength="15" maxlength="300"></textarea></div>
<div class="row"><button class="btn pri" type="submit">Open record for 60 minutes</button><button class="btn" type="button" data-close>Cancel</button></div></form></dialog>@endif
<p><a href="{{ route('home') }}">Back to your home page</a></p></div>
@endsection
