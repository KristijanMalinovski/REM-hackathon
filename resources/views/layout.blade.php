<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>@yield('title', 'REM INVEST')</title>
@foreach (['app', 'site', 'mobile', 'desktop', 'portal'] as $css)<link rel="stylesheet" href="/css/{{ $css }}.css?v={{ filemtime(public_path("css/$css.css")) }}">
@endforeach
<script defer src="/js/mobile.js?v={{ filemtime(public_path('js/mobile.js')) }}"></script>
</head>
<body class="site customer portal">
@include('site.mobile.navigation', ['portal' => true])
@include('site._header', ['portal' => true, 'active' => 'invest'])
<div @class(['portal-frame', 'guest' => ! auth()->check() || ! empty($bare)])>
  @auth
    @empty($bare)
      <aside class="portal-side">
        <p class="eyebrow">{{ __('invest.menu') }}</p>
        <nav aria-label="{{ __('invest.menu') }}">
          @foreach (['home' => 'portal', 'investments' => 'portal/investments', 'projects' => 'portal/projects', 'analytics' => 'portal/analytics', 'profile' => 'portal/profile'] as $key => $path)
            <a href="{{ url($path) }}" @if (request()->is($path) || ($key !== 'home' && request()->is($path.'/*'))) aria-current="page" @endif><x-portal.icon :name="$key"/>{{ __('invest.nav.'.$key) }}</a>
          @endforeach
        </nav>
        <p class="invite-only"><x-portal.icon name="lock"/>{{ __('invest.invite_only') }}</p>
      </aside>
    @endempty
  @endauth
  <main>
    @hasSection('own-messages')
    @else
      <p class="demo">{{ __('Demo: all figures are simulated. Historical returns are not guarantees.') }}</p>
      @if (session('ok'))<p class="ok" role="status">{{ session('ok') }}</p>@endif
      @if ($errors->any())<p class="err" role="alert">{{ $errors->first() }}</p>@endif
    @endif
    @yield('content')
  </main>
</div>
@include('site._footer')
@stack('after')
</body></html>
