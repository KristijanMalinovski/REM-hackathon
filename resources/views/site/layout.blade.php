{{-- Placeholder markup: the design team replaces this. Every variable below is real data. --}}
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
</head>
<body class="site">
<header class="hd"><div class="hd-in">
  <a class="brand" href="{{ lurl('/') }}"><img src="/img/rem-mark.svg" alt="REM" width="85" height="39"></a>
  <nav class="hd-nav" aria-label="{{ __('Main') }}">
    @foreach (['buy' => 'Buy', 'rent' => 'Rent', 'stay' => 'Stay', 'invest' => 'Invest', 'services' => 'For owners', 'about' => 'About', 'contact' => 'Contact'] as $url => $label)
      <a href="{{ lurl($url) }}" @if (str_starts_with(url()->current(), lurl($url))) aria-current="page" @endif>{{ __($label) }}</a>
    @endforeach
  </nav>
  <span class="langs">@foreach (['mk' => 'МК', 'en' => 'EN', 'tr' => 'TR'] as $l => $name)<a href="{{ lurl_switch($l) }}" hreflang="{{ $l }}" @if (app()->getLocale() === $l) aria-current="true" @endif>{{ $name }}</a>@endforeach</span>
  <a class="btn gold" href="{{ lurl('contact') }}">{{ __('Inquire now') }}</a>
</div></header>
<main>
  @if (session('ok'))<p class="ok">{{ session('ok') }}</p>@endif
  @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
  @yield('content')
</main>
<footer><div class="ft-in">
  <p>{{ __('REM Group') }}: @foreach (['invest', 'rem', 'rea', 'rac', 'china'] as $c){{ __('company.'.$c) }}@if (! $loop->last) · @endif @endforeach</p>
  <p><a href="tel:{{ str_replace(' ', '', $settings['phone'] ?? '') }}">{{ $settings['phone'] ?? '' }}</a> ·
     <a href="mailto:{{ $settings['email'] ?? '' }}">{{ $settings['email'] ?? '' }}</a> ·
     <a href="https://wa.me/{{ $settings['whatsapp'] ?? '' }}">WhatsApp</a> ·
     <a href="https://instagram.com/{{ $settings['instagram'] ?? '' }}">Instagram</a>
     @if (! empty($settings['facebook'])) · <a href="{{ $settings['facebook'] }}">Facebook</a>@endif</p>
  <p>{{ $settings['address'][app()->getLocale()] ?? $settings['address']['en'] ?? '' }}</p>
  <p><a href="{{ lurl('projects') }}">{{ __('Projects') }}</a> · <a href="{{ lurl('pricing') }}">{{ __('Pricing') }}</a> · <a href="{{ lurl('blog') }}">{{ __('Blog') }}</a> · <a href="{{ lurl('team') }}">{{ __('Team') }}</a> ·
     <a href="{{ lurl('real-estate-agencies-macedonia') }}">{{ __('Real estate agency in Macedonia') }}</a> · <a href="{{ lurl('privacy') }}">{{ __('Privacy policy') }}</a> · <a href="/portal">{{ __('Investor portal') }}</a></p>
  <p>© {{ date('Y') }} REM Group</p>
</div></footer>
</body></html>
