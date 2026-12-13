@extends('site.layout')
@include('site._meta')
@section('content')
<h1>{{ $page->t('title') }}</h1>
@foreach ($services as $s)
<section class="card">
  <h2>{{ $s->t('title') }}</h2>
  @foreach ($s->plans->groupBy(fn ($pl) => $pl->t('group')) as $group => $plans)
    @if ($group)<h3>{{ $group }}</h3>@endif
    @foreach ($plans as $pl)@include('site._plan')@endforeach
  @endforeach
  <a href="{{ lurl('contact') }}?interest={{ $s->interest }}">{{ __('Inquire now') }}</a>
</section>
@endforeach
@endsection
