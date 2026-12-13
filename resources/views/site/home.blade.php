@extends('site.layout')
@include('site._meta')
@section('content')
@php($home = __('mobile.home'))
<section class="mobile-design mobile-hero">
  <span class="eyebrow">{{ $home['label'] }}</span>
  <h1>{{ $home['title'] }}</h1>
  <p>{{ $home['intro'] }}</p>
  <div class="hero-actions">
    @if ($diamond->isNotEmpty())
      <a class="action primary" href="#diamond" data-tour-link>{{ __('Explore in 3D') }}</a>
    @endif
    <a @class(['action', 'primary' => $diamond->isEmpty()]) href="{{ lurl('services') }}">{{ $home['explore'] }}</a>
  </div>
</section>
@include('site._building3d', ['units' => $diamond])
<div class="mobile-design home-page">
  @include('site.mobile.home')
</div>
@endsection
