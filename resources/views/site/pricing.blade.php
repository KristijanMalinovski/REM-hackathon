@extends('site.layout')
@include('site._meta')
@section('content')
<div class="mobile-design pricing">
  @include('site.mobile.intro', ['copy' => __('mobile.pricing')])
  @if ($services->contains('slug', 'cleaning'))
    <a class="action" href="#cleaning">{{ __('mobile.pricing.jump') }}</a>
  @endif
  <div class="fee-grid">
    @include('site.mobile.fees')
  </div>
</div>
@endsection
