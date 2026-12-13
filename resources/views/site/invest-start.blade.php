@extends('site.layout')
@php($copy = __('invest.gate'))
@section('title', $copy['title'].' | REM')
@section('description', $copy['intro'])
@section('content')
<article class="journey mobile-design">
  <div class="intro">
    <a href="{{ lurl('invest') }}">{{ $copy['learn'] }}</a>
    <span class="eyebrow">REM INVEST</span>
    <h1>{{ $copy['title'] }}</h1>
    <p>{{ $copy['intro'] }}</p>
  </div>
  <section class="paper">
    <h2>{{ $copy['yes'] }}</h2>
    <p>{{ $copy['yes_text'] }}</p>
    {{-- Always the sign-in form; ?lang keeps the page language. --}}
    <a class="action primary" href="{{ url('/portal/login?lang='.app()->getLocale()) }}">{{ $copy['login'] }}</a>
  </section>
  <section class="paper tint">
    <h2>{{ $copy['no'] }}</h2>
    <p>{{ $copy['no_text'] }}</p>
    <a class="action" href="{{ lurl('contact') }}?interest=invest#inquiry">{{ $copy['contact'] }}</a>
  </section>
</article>
@endsection
