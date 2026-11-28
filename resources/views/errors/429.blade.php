@extends('errors.layout', ['code' => 429])
@section('title', 'Too many attempts')
@section('heading', 'Too many attempts')
@section('body')
<p>Please wait a minute and try again. If you are locked out, ask your school administrator for help.</p>
@endsection
