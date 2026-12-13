@extends('layout', ['bare' => true])
@section('title', __('invest.account.title').' · REM INVEST')
@section('own-messages', '1')
@section('content')
<section class="onboard">
  <p class="kind"><span class="box"><x-portal.icon name="mail"/></span><span class="eyebrow">{{ __('invest.account.eyebrow') }}  /  {{ __('invest.demo') }}</span></p>
  <h1>{{ __('invest.account.title') }}</h1>
  <p>{{ __('invest.account.intro') }}</p>
  @if ($errors->any())<p class="notice bad" role="alert"><x-portal.icon name="info"/><span>{{ $errors->first() }}</span></p>@endif
  <form method="post" action="/portal/invitations/{{ $token }}">
    @csrf
    <label for="name">{{ __('invest.account.name') }}</label>
    <input id="name" name="name" value="{{ old('name', $invitation->name) }}" placeholder="{{ __('invest.account.name_hint') }}" autocomplete="name" required maxlength="255">
    <label for="email">{{ __('invest.account.email') }}</label>
    <span class="field"><input id="email" type="email" value="{{ $invitation->email }}" readonly autocomplete="username" aria-describedby="email-note"><x-portal.icon name="lock"/></span>
    <small id="email-note">{{ __('invest.account.email_locked') }}</small>
    @foreach (['password' => 'password', 'password_confirmation' => 'confirm'] as $name => $key)
      <label for="{{ $name }}">{{ __('invest.account.'.$key) }}</label>
      <span class="field">
        <input id="{{ $name }}" type="password" name="{{ $name }}" placeholder="{{ __('invest.account.'.$key.'_hint') }}" autocomplete="new-password" required minlength="8">
        <button type="button" class="peek" aria-label="{{ __('invest.account.show') }}" aria-pressed="false" onclick="const i = this.previousElementSibling; i.type = i.type === 'password' ? 'text' : 'password'; this.setAttribute('aria-pressed', i.type === 'text')"><x-portal.icon name="eye"/></button>
      </span>
    @endforeach
    <label class="terms"><input type="checkbox" name="terms" value="1" required> <span>{!! __('invest.account.terms', ['url' => e(lurl('privacy'))]) !!}</span></label>
    <button type="submit" class="primary">{{ __('invest.account.action') }}<x-portal.icon name="arrow"/></button>
  </form>
</section>
@endsection
