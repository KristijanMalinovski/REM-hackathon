@extends('layout')
@section('content')
<h1>{{ __('Analytics') }}</h1>
@if ($plan)<div class="card">{{ __('Weighted historical return') }}<strong class="up">+{{ $plan->weightedReturn() }}%</strong></div>@endif
@foreach ($categories as $c)
  <div class="card">{{ $c->t('name') }} <span class="up">+{{ $c->historical_return }}%</span>
  <progress max="40" value="{{ $c->historical_return }}"></progress></div>
@endforeach
@endsection
