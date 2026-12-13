@php($copy = __('mobile.contact'))
@include('site.mobile.intro')
<div class="channels">
  @if (!empty($settings['whatsapp']))
    <section class="paper tint">
      <span class="eyebrow">{{ $copy['instant'] }}</span>
      <h2>{{ $copy['chat'] }}</h2>
      <p>{{ $copy['message'] }}</p>
      <a class="action primary" href="https://wa.me/{{ $settings['whatsapp'] }}">{{ $copy['whatsapp'] }}</a>
      <small>{{ $copy['hint'] }}</small>
    </section>
  @endif
  @if (!empty($settings['email']))
    <section class="paper">
      <span class="eyebrow">{{ $copy['email'] }}</span>
      <h2>{{ $copy['write'] }}</h2>
      <p>{{ $copy['details'] }}</p>
      <strong>{{ $settings['email'] }}</strong>
      <a class="action" href="mailto:{{ $settings['email'] }}">{{ $copy['send'] }}</a>
    </section>
  @endif
  <h2>{{ $copy['channels'] }}</h2>
  <p>{{ $copy['reach'] }}</p>
  <div class="grid">
    @foreach (['email'=>'mailto:', 'phone'=>'tel:', 'instagram'=>'https://instagram.com/'] as $key=>$prefix)
      @if (!empty($settings[$key]))
        <a class="paper" href="{{ $prefix.str_replace(' ', '', $settings[$key]) }}"><span class="eyebrow">{{ $copy[$key] }}</span>{{ $key === 'instagram' ? '@' : '' }}{{ $settings[$key] }}</a>
      @endif
    @endforeach
    <a class="paper" href="https://maps.app.goo.gl/gxSxgvtuEvhoNxXC8"><span class="eyebrow">{{ $copy['office'] }}</span>{{ $settings['address'][app()->getLocale()] ?? $settings['address']['en'] ?? '' }}</a>
  </div>

</div>
