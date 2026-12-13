@extends('site.layout')
@section('title', $s->t('title').' - REM')
@section('content')
<small>{{ __('company.'.$s->company) }}</small>
<h1>{{ $s->t('title') }}@if ($s->status === 'coming_soon') ({{ __('coming soon') }})@endif</h1>
@if ($s->t('summary'))<p>{{ $s->t('summary') }}</p>@endif
@if ($s->t('body'))<p>{!! nl2br(e($s->t('body'))) !!}</p>@endif
<ul>@foreach ($s->t('bullets') ?? [] as $b)<li>{{ $b }}</li>@endforeach</ul>
@if ($s->plans->isNotEmpty())
<h2>{{ __('Pricing') }}</h2>
@foreach ($s->plans as $pl)@include('site._plan')@endforeach
@endif
<h2>{{ __('Request this service') }}</h2>
@include('site._inquiry', ['interest' => $s->interest])
@endsection
