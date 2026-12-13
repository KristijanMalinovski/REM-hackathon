@extends('layout', ['bare' => true])
@section('title', __('invest.reset.forgot').' · REM INVEST')
@section('own-messages', '1')
@section('content')
<section class="onboard">
  <h1>{{ __('invest.reset.forgot') }}</h1>
  <p>{{ __('invest.reset.intro') }}</p>
  @if (session('sent'))<p class="ok" role="status">{{ __('invest.reset.sent') }}</p>@endif
  @if ($errors->any())<p class="notice bad" role="alert"><x-portal.icon name="info"/><span>{{ $errors->first() }}</span></p>@endif
  <form method="post" action="/portal/forgot-password">
    @csrf
    <label for="email">{{ __('invest.account.email') }}</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
    <button type="submit" class="primary">{{ __('invest.reset.send') }}<x-portal.icon name="arrow"/></button>
  </form>
  <p><a class="textlink" href="/portal/login">{{ __('invest.invitation.sign_in') }}</a></p>
</section>
@endsection
