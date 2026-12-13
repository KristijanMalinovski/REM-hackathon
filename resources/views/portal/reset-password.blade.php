@extends('layout', ['bare' => true])
@section('title', __('invest.reset.title').' · REM INVEST')
@section('own-messages', '1')
@section('content')
<section class="onboard">
  <h1>{{ __('invest.reset.title') }}</h1>
  @if ($errors->any())<p class="notice bad" role="alert"><x-portal.icon name="info"/><span>{{ $errors->first() }}</span></p>@endif
  <form method="post" action="/portal/reset-password">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label for="email">{{ __('invest.account.email') }}</label>
    <input id="email" type="email" name="email" value="{{ old('email', request('email')) }}" autocomplete="username" required>
    @foreach (['password' => 'password', 'password_confirmation' => 'confirm'] as $name => $key)
      <label for="{{ $name }}">{{ __('invest.account.'.$key) }}</label>
      <input id="{{ $name }}" type="password" name="{{ $name }}" autocomplete="new-password" required minlength="8">
    @endforeach
    <button type="submit" class="primary">{{ __('invest.reset.action') }}<x-portal.icon name="arrow"/></button>
  </form>
  <p><a class="textlink" href="/portal/forgot-password">{{ __('invest.reset.again') }}</a></p>
</section>
@endsection
