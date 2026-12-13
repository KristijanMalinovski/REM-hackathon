@extends('layout')
@section('content')
<h1>{{ __('Sign in') }}</h1>
<form method="post" action="/portal/login" class="card">@csrf
  <label>Email <input type="email" name="email" value="{{ old('email') }}" required></label>
  <label>{{ __('Password') }} <input type="password" name="password" required></label>
  <button>{{ __('Sign in') }}</button>
  <a href="/portal/forgot-password">{{ __('invest.reset.forgot') }}</a>
</form>
@endsection
