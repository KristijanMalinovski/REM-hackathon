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
<header class="site-header">
  @include('site.mobile.brand', ['desktop' => true])
  @if ($active === 'about')<img class="ornament" src="/img/desktop/ellipse.svg" alt="">@endif
  <nav aria-label="{{ __('Main') }}">
    @foreach (['services', 'about', 'pricing', 'invest', 'contact'] as $item)
      <a href="{{ lurl($item) }}" @if ($active === $item) aria-current="page" @endif>{{ $nav[$item] }}</a>
    @endforeach
  </nav>
  <div class="preferences">
    <button type="button" id="desktop-theme" role="switch" aria-checked="false" aria-label="{{ $nav['dark'] }}"></button>
    @foreach (['en', 'mk', 'tr'] as $locale)
      <a href="{{ lurl_switch($locale) }}" hreflang="{{ $locale }}" @if (app()->getLocale() === $locale) aria-current="true" @endif>{{ strtoupper($locale) }}</a>
    @endforeach
  </div>
</header>
<main>
  @if (session('ok'))<p class="ok">{{ session('ok') }}</p>@endif
  @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
  @yield('content')
</main>
<footer class="mobile-only mobile-footer">
  @include('site.mobile.brand', ['line' => 4])
  <div>{{ $nav['location'] }} <a href="mailto:{{ $settings['email'] ?? '' }}">{{ $settings['email'] ?? '' }}</a></div>
</footer>
<footer class="site-footer">
  @include('site.mobile.brand', ['desktop' => true])
  <nav>
    @foreach (['home', 'services', 'about', 'pricing', 'contact'] as $item)
      <a href="{{ lurl($item === 'home' ? '/' : $item) }}">{{ $nav[$item] }}</a>
    @endforeach
  </nav>
  <span>{{ $nav['location'] }}</span>
  <a href="mailto:{{ $settings['email'] ?? '' }}">{{ $settings['email'] ?? '' }}</a>
</footer>
</body></html>
