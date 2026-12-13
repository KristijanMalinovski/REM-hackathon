@extends('site.layout')
@php($copy = __('mobile.'.$journey))
@section('title', $copy['title'].' | REM')
@section('description', $copy['intro'])
@section('content')
<article class="journey mobile-design">
  <div class="intro">
    <a href="{{ lurl('services').'#'.$journey }}">{{ $copy['back'] }}</a>
    <span class="eyebrow">{{ $copy['label'] }}</span>
    <h1>{{ $copy['title'] }}</h1>
    <p>{{ $copy['intro'] }}</p>
  </div>
  <section class="paper">
    <h2>{{ $copy['start'] }}</h2>
    <p>{{ $copy['details'] }}</p>
    @if (!empty($settings['whatsapp']))
      <a class="action primary" target="_blank" rel="noopener" href="https://wa.me/{{ $settings['whatsapp'] }}?text={{ rawurlencode($copy['message']) }}">{{ $copy['ask'] }}</a>
    @else
      <a class="action primary" href="{{ lurl('contact') }}?interest={{ $journey === 'sell' ? 'sales' : $journey }}#inquiry">{{ $copy['ask'] }}</a>
    @endif
    @if ($journey === 'rent')
      <details class="rental-options">
        <summary class="action">{{ $copy['browse'] }}</summary>
        <a class="action" href="{{ lurl('stay') }}">{{ __('Short stays') }}</a>
        <a class="action" href="{{ lurl('rent') }}">{{ __('mobile.rent.long') }}</a>
      </details>
    @else
      <a class="action" href="{{ $journey === 'buy' ? lurl('buy') : lurl('pricing').'#selling' }}">{{ $copy['browse'] }}</a>
    @endif
    @if (!empty($settings['whatsapp']))<small>{{ $copy['hint'] }}</small>@endif
  </section>
  <section class="paper tint">
    <span class="eyebrow">{{ $copy['next'] }}</span>
    <h2>{{ $copy['step'] }}</h2>
    <p>{{ $copy['explanation'] }}</p>
  </section>
</article>
@endsection
