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
      <nav>
        @foreach (['home','services','about','pricing','invest','contact'] as $item)
          @php($href = lurl($item === 'home' ? '/' : $item))
          <a href="{{ $href }}" @if(url()->current() === $href) aria-current="page" @endif>{{ $nav[$item] }}</a>
        @endforeach
      </nav>
      <span class="eyebrow">{{ $nav['preferences'] }}</span>
      <button type="button" id="theme-toggle" data-light="{{ $nav['light'] }}" data-dark="{{ $nav['dark'] }}">{{ $nav['dark'] }}</button>
      <strong>{{ $nav['language'] }}</strong>
      <div class="locale-links">
        @foreach (['en','mk','tr'] as $locale)
          <a href="{{ lurl_switch($locale) }}" hreflang="{{ $locale }}" @if(app()->getLocale() === $locale) aria-current="true" @endif>{{ strtoupper($locale) }}</a>
        @endforeach
      </div>
    </div>
  </dialog>
</div>
