@extends('layout')
@section('content')
<h1>{{ auth()->user()->name }}</h1>
<form method="post" action="/portal/profile" class="card">@csrf
  <p>{{ __('Other investors see') }}: <b>{{ auth()->user()->is_visible ? auth()->user()->name : __('Anonymous investor').' #'.(1000 + auth()->id()) }}</b></p>
  <label><input type="radio" name="is_visible" value="0" @checked(!auth()->user()->is_visible)> {{ __('Stay anonymous') }}</label>
  <label><input type="radio" name="is_visible" value="1" @checked(auth()->user()->is_visible)> {{ __('Be visible') }}</label>
  <button>{{ __('Save') }}</button>
</form>
<form method="post" action="/portal/logout">@csrf<button>{{ __('Sign out') }}</button></form>
@endsection
