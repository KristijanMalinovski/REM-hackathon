@extends('site.layout')
@include('site._meta')
@section('content')
<div class="split contact">
  <div>
    <span class="kicker">{{ __('REM Group') }}</span>
    <h1>{{ $page->t('title') }}</h1>
    <div class="rows">
      @include('site._channels')
      @if (!empty($settings['whatsapp']))<a href="https://wa.me/{{ $settings['whatsapp'] }}">WhatsApp</a>@endif
    </div>
    <p>{{ $settings['address'][app()->getLocale()] ?? $settings['address']['en'] ?? '' }}</p>
  </div>
  @include('site._inquiry')
</div>
@endsection
