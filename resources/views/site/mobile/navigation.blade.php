@php($nav = __('mobile.nav'))
<div class="mobile-only">
  <header class="mobile-bar">
    @include('site.mobile.brand')
    <button type="button" aria-label="{{ $nav['menu'] }}" aria-haspopup="dialog" aria-controls="navigation" id="open-navigation"><img src="/img/mobile/HamburgerIcon.svg" alt=""></button>
  </header>
  <dialog id="navigation" aria-labelledby="menu-title">
    <div class="mobile-bar">
      @include('site.mobile.brand')
      <button type="button" autofocus aria-label="{{ $nav['close'] }}"><img src="/img/mobile/CloseIcon.svg" alt=""></button>
    </div>
    <div class="drawer-content">
      <h2 id="menu-title">{{ $nav['menu'] }}</h2>
      @if (!empty($portal))
        @auth
          <span class="eyebrow">{{ __('invest.portal') }}</span>
          <nav>
            @foreach (['investments' => 'portal/investments', 'home' => 'portal', 'projects' => 'portal/projects', 'analytics' => 'portal/analytics', 'profile' => 'portal/profile'] as $key => $path)
              <a href="{{ url($path) }}" @if (request()->is($path) || ($key !== 'home' && request()->is($path.'/*'))) aria-current="page" @endif>{{ __('invest.nav.'.$key) }}</a>
            @endforeach
          </nav>
        @endauth
        <span class="eyebrow">{{ __('invest.website') }}</span>
      @endif
      <nav>
        @foreach (empty($portal) ? ['home','services','about','pricing','invest','contact'] : ['home','services','about','pricing','contact'] as $item)
          @php($href = lurl(['home' => '/', 'invest' => 'invest/start'][$item] ?? $item))
          <a href="{{ $href }}" @if(url()->current() === $href) aria-current="page" @endif>{{ $nav[$item] }}</a>
        @endforeach
        @if (auth()->user()?->is_admin)<a href="{{ url('admin') }}">Admin</a>@endif
      </nav>
      <span class="eyebrow">{{ $nav['preferences'] }}</span>
      <button type="button" id="theme-toggle" data-light="{{ $nav['light'] }}" data-dark="{{ $nav['dark'] }}">{{ $nav['dark'] }}</button>
      <strong>{{ $nav['language'] }}</strong>
      <div class="locale-links">
        @foreach (['en','mk'] as $locale)
          <a href="{{ !empty($portal) ? url('/lang/'.$locale) : lurl_switch($locale) }}" hreflang="{{ $locale }}" @if(app()->getLocale() === $locale) aria-current="true" @endif>{{ strtoupper($locale) }}</a>
        @endforeach
      </div>
    </div>
  </dialog>
</div>
