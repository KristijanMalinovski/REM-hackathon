@extends('site.layout')
@include('site._meta')
@section('content')
<h1>{{ $page->t('title') }}</h1>
@foreach ($services as $company => $list)
<h2>{{ __('company.'.$company) }}</h2>
@foreach ($list as $s)
<section class="card" id="{{ $s->slug }}">
  <h3><a href="{{ lurl('services/'.$s->slug) }}">{{ $s->t('title') }}</a>@if ($s->status === 'coming_soon') ({{ __('coming soon') }})@endif</h3>
  @if ($s->t('summary'))<p>{{ $s->t('summary') }}</p>@endif
  <ul>@foreach ($s->t('bullets') ?? [] as $b)<li>{{ $b }}</li>@endforeach</ul>
  <a href="{{ lurl('contact') }}?interest={{ $s->interest }}">{{ __('Request this service') }}</a>
</section>
@endforeach
@endforeach
@endsection
