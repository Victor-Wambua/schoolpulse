@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="page-h"><h1>Sign in to SchoolPulse</h1><p>Staff accounts also need a 6-digit code from an authenticator app.</p></div>
<div class="card">
<form method="post" action="{{ route('login.post') }}" novalidate>@csrf
  <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required></div>
  <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
  <button class="btn pri" type="submit">Sign in</button>
</form>
</div>
<p class="small muted">Synthetic demonstration data only. SchoolPulse is not production-ready and must not hold real children's records.</p>
@endsection
