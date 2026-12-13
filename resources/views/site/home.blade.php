@extends('site.layout')
@include('site._meta')
@section('content')
@php($home = __('mobile.home'))
@include('site._building3d', ['units' => $diamond])
<div class="mobile-design home-page">
  @include('site.mobile.home')
</div>
@endsection
