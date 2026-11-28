<!doctype html>
<html lang="{{ auth()->user()?->locale === 'sw' ? 'sw' : 'en' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light dark">
<title>@yield('title', 'Home') · SchoolPulse</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%232B3F9E'/%3E%3Cpath d='M4 17h6l3-8 5 15 3-7h7' fill='none' stroke='%23F2B632' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php($guardian = auth()->check() && auth()->user()->role === 'guardian')
<a class="skip" href="#main">{{ $guardian ? __('guardian.skip') : 'Skip to content' }}</a>
<div class="banner" role="region" aria-label="Demonstration data notice">
  <span class="long">Synthetic demonstration data · Fictional school · Not for real children's records · Mode: {{ config('schoolpulse.mode') }}</span><span class="short">{{ $guardian ? __('guardian.banner') : 'Synthetic data · Fictional school' }} · {{ config('schoolpulse.mode') }}</span>
</div>
<div id="offline" class="offline" role="status" hidden>You appear to be offline. What you have typed stays on this page; submit buttons are paused until you are back online.</div>
@auth
@php($nav = \App\Support\Nav::items(auth()->user()))
<div class="shell">
  <aside class="side" aria-label="Main">
    <a class="brand" href="{{ \App\Support\Nav::home(auth()->user()) }}"><svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="7" fill="#2B3F9E"/><path d="M4 17h6l3-8 5 15 3-7h7" fill="none" stroke="#F2B632" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg> SchoolPulse</a>
    <nav class="nav">
      @foreach($nav as [$route, $label, $icon, $pat])
        <a href="{{ route($route) }}" @if(request()->routeIs($pat)) aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true">{!! \App\Support\Nav::ICONS[$icon] ?? '' !!}</svg>{{ $guardian ? __('guardian.'.rtrim($pat, '*')) : $label }}</a>
      @endforeach
    </nav>
  </aside>
  <main class="main" id="main" tabindex="-1">
    <div class="top">
      <div class="row" style="gap:8px"><span class="chip brand">{{ $guardian ? __('guardian.role') : auth()->user()->roleLabel() }}</span>@if(auth()->user()->school)<span class="chip">{{ auth()->user()->school->name }} {{ $guardian ? __('guardian.fictional') : '(fictional)' }}</span>@endif</div>
      <div class="row" style="gap:8px">
        <a class="btn sm ghost" href="{{ route('settings') }}">{{ $guardian ? __('guardian.settings') : 'Settings' }}</a>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="btn sm ghost" type="submit">{{ $guardian ? __('guardian.signout') : 'Sign out' }}</button></form>
      </div>
    </div>
    @include('partials.flash')
    @yield('content')
  </main>
</div>
<nav class="tabbar" aria-label="Main">
  @foreach(array_slice($nav, 0, 5) as [$route, $label, $icon, $pat])
    <a href="{{ route($route) }}" @if(request()->routeIs($pat)) aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true">{!! \App\Support\Nav::ICONS[$icon] ?? '' !!}</svg>{{ $guardian ? __('guardian.'.rtrim($pat, '*')) : $label }}</a>
  @endforeach
</nav>
@else
<main class="login" id="main" tabindex="-1">@include('partials.flash')@yield('content')</main>
@endauth
<div id="live" class="sr" aria-live="polite"></div>
</body>
</html>
