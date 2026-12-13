<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'REM Real Estate')</title>
<meta name="description" content="@yield('description')">
<link rel="canonical" href="{{ url()->current() }}">
@foreach (\App\Http\Middleware\SetLocale::LOCALES as $l)<link rel="alternate" hreflang="{{ $l }}" href="{{ lurl_switch($l) }}">
@endforeach
<link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
<link rel="stylesheet" href="/css/site.css?v={{ filemtime(public_path('css/site.css')) }}">
<link rel="stylesheet" href="/css/mobile.css?v={{ filemtime(public_path('css/mobile.css')) }}">
<link rel="stylesheet" href="/css/desktop.css?v={{ filemtime(public_path('css/desktop.css')) }}">
<script defer src="/js/mobile.js?v={{ filemtime(public_path('js/mobile.js')) }}"></script>
</head>
<body class="site customer">
@php
  $nav = __('mobile.nav');
  $current = request()->segment(in_array(request()->segment(1), ['en', 'tr']) ? 2 : 1);
  $active = match ($current) {
      'buy', 'sell', 'rent', 'stay', 'properties' => 'services',
      default => $current,
  };
@endphp
@include('site.mobile.navigation')
@include('site._header')
<main>
  @if (session('ok'))<p class="ok" tabindex="-1" autofocus>{{ session('ok') }}</p>@endif
  @if ($errors->any())<p class="err" tabindex="-1" autofocus>{{ $errors->first() }}</p>@endif
  @yield('content')
</main>
@include('site._footer')
</body></html>
