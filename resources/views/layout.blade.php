<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>REM INVEST</title><link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}"></head>
<body class="portal">
<header class="hd"><div class="hd-in">
  <a class="brand" href="/portal"><img src="/img/rem-mark.svg" alt="REM" width="85" height="39"><small>Invest</small></a>
  <span class="langs" style="margin-left:auto">@foreach (['mk' => 'МК', 'en' => 'EN', 'tr' => 'TR'] as $l => $name)<a href="/lang/{{ $l }}" @if (app()->getLocale() === $l) aria-current="true" @endif>{{ $name }}</a>@endforeach</span>
</div></header>
@auth
<nav class="side">
@foreach (['portal' => 'Home', 'portal/investments' => 'Investments', 'portal/projects' => 'Projects', 'portal/analytics' => 'Analytics', 'portal/profile' => 'Profile'] as $url => $label)
  <a href="{{ url($url) }}" @class(['on' => request()->is($url) || ($url !== 'portal' && request()->is($url.'/*'))])>{{ __($label) }}</a>
@endforeach
</nav>
@endauth
<main>
  <p class="demo">{{ __('Demo: all figures are simulated. Historical returns are not guarantees.') }}</p>
  @if (session('ok'))<p class="ok">{{ session('ok') }}</p>@endif
  @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
  @yield('content')
</main>
</body></html>
