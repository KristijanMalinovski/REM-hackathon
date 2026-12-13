@extends('layout', ['bare' => true])
@section('title', __("invest.invitation.$state.0").' · REM INVEST')
@section('own-messages', '1')
@section('content')
<section class="onboard">
  <p class="kind"><span class="box"><x-portal.icon :name="$state === 'used' ? 'lock' : 'clock'"/></span><span class="eyebrow">{{ __('invest.invitation.eyebrow') }}  /  {{ __('invest.demo') }}</span></p>
  <h1>{{ __("invest.invitation.$state.0") }}</h1>
  <p>{{ __("invest.invitation.$state.1") }}</p>
  @if ($state === 'used')
    <p><a class="primary" href="/portal/login">{{ __('invest.invitation.sign_in') }}<x-portal.icon name="arrow"/></a></p>
    <p><a class="textlink" href="{{ lurl('contact') }}">{{ __('invest.contact') }}</a></p>
  @else
    <p><a class="outline" href="{{ lurl('contact') }}">{{ __('invest.contact') }}<x-portal.icon name="arrow"/></a></p>
  @endif
</section>
@endsection
