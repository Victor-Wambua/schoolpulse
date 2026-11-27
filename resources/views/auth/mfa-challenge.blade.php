@extends('layouts.app')
@section('title', 'Two-step sign-in')
@section('content')
<div class="page-h"><h1>Enter your 6-digit code</h1><p>Open your authenticator app and type the current code.</p></div>
<div class="card"><form method="post" action="{{ route('mfa.verify') }}">@csrf
  <div class="field"><label for="code">Code</label><input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" required autofocus></div>
  <button class="btn pri" type="submit">Verify</button></form></div>
<form method="post" action="{{ route('logout') }}">@csrf<button class="linkbtn small" type="submit">Sign out</button></form>
@endsection
