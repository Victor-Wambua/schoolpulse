@extends('errors.layout', ['code' => 403])
@section('title', 'You do not have access to this page')
@section('heading', 'You do not have access to this page')
@section('body')
<p>Your role does not include this page. If you think this is a mistake, ask your head teacher or school administrator. Nothing was changed.</p>
@endsection
