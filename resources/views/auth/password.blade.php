@extends('layouts.app')
@section('title', 'Change password')
@section('content')
@include('partials.head', ['title' => 'Change your password', 'sub' => 'At least 12 characters with letters and numbers.'])
<div class="card"><form method="post" action="{{ route('password.update') }}">@csrf
  <div class="field"><label for="cp">Current password</label><input id="cp" name="current_password" type="password" autocomplete="current-password" required></div>
  <div class="field"><label for="np">New password</label><input id="np" name="password" type="password" autocomplete="new-password" required></div>
  <div class="field"><label for="np2">Repeat new password</label><input id="np2" name="password_confirmation" type="password" autocomplete="new-password" required></div>
  <button class="btn pri" type="submit">Save password</button></form></div>
@endsection
