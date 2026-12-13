@extends('site.layout')
@include('site._meta')
@section('content')
<div class="mobile-design contact-page">
  @include('site.mobile.contact')
</div>
<div id="inquiry" @class(['show-inquiry' => request()->hasAny(['interest','property']) || $errors->any()])>
  @include('site._inquiry')
</div>
@endsection
