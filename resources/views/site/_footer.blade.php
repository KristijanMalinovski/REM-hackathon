@php($nav = __('mobile.nav'))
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
