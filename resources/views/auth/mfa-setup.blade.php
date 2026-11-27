@extends('layouts.app')
@section('title', 'Set up two-step sign-in')
@section('content')
<div class="page-h"><h1>Set up two-step sign-in</h1><p>Staff who can open learner records must use an authenticator app (TOTP).</p></div>
<div class="card">
  <ol><li>In your authenticator app choose “Enter a setup key”.</li><li>Account: your email. Key (type of key: time based):</li></ol>
  <pre class="mono" aria-label="Setup key">{{ $secret }}</pre>
  <p class="small muted">Or open this setup link on the device that has the app: <code>{{ $uri }}</code></p>
  <form method="post" action="{{ route('mfa.confirm') }}">@csrf
    <div class="field"><label for="code">Code from the app</label><input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required></div>
    <button class="btn pri" type="submit">Turn on</button></form>
</div>
@endsection
