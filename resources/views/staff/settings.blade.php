@extends('layouts.app')
@section('title', 'Settings')
@section('content')
@include('partials.head', ['title' => 'Settings'])
<div class="card"><h2>Appearance</h2><div class="row"><button class="btn" type="button" data-theme-set="light">Light</button><button class="btn" type="button" data-theme-set="dark">Dark</button></div></div>
<div class="card"><form method="post" action="{{ route('settings.update') }}">@csrf<h2>Privacy on screen</h2>
<div class="sw"><div><label for="hn" style="margin:0">Hide learner names (show admission numbers only)</label></div><input id="hn" type="checkbox" name="hide_names" value="1" @checked(auth()->user()->hide_names)></div>
<button class="btn pri" type="submit" style="margin-top:12px">Save</button></form></div>
<div class="card"><h2>Account</h2><p class="small">Signed in as {{ auth()->user()->email }} · <a href="{{ route('password.edit') }}">Change password</a></p></div>
@endsection
