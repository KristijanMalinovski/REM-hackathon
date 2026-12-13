@php($nav = __('mobile.nav'))
<header class="site-header">
  @include('site.mobile.brand', ['desktop' => true])
  <nav aria-label="{{ __('Main') }}">
    @foreach (['services', 'about', 'pricing', 'invest', 'contact'] as $item)
      <a href="{{ lurl($item === 'invest' ? 'invest/start' : $item) }}" @if ($active === $item) aria-current="page" @endif>{{ $nav[$item] }}</a>
    @endforeach
    @if (auth()->user()?->is_admin)<a href="{{ url('admin') }}">Admin</a>@endif
  </nav>
  <div class="preferences">
    <button type="button" id="desktop-theme" role="switch" aria-checked="false" aria-label="{{ $nav['dark'] }}"></button>
    @foreach (['en', 'mk'] as $locale)
      <a href="{{ !empty($portal) ? url('/lang/'.$locale) : lurl_switch($locale) }}" hreflang="{{ $locale }}" @if (app()->getLocale() === $locale) aria-current="true" @endif>{{ strtoupper($locale) }}</a>
    @endforeach
  </div>
</header>
