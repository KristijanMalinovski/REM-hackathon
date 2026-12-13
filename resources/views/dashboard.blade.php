@extends('layout')
@section('content')
<h1>{{ __('Dashboard') }}</h1>
<section class="card hero">{{ __('My capital') }}
  <strong>{{ number_format($plan?->capital ?? 0, 0, ',', '.') }} €</strong>
  @if ($plan && $plan->allocations->sum('percent') === 100) {{ __('Weighted historical return') }}: +{{ $plan->weightedReturn() }}%
  @else <a href="/portal/investments">{{ __('Create your plan') }}</a> @endif
</section>
<div class="grid">
  <div class="card">{{ __('Active projects') }}<strong>{{ $active }}</strong></div>
  <div class="card">{{ __('Completed') }}<strong>{{ $completed }}</strong></div>
</div>
<h2>{{ __('Recent activity') }}</h2>
@if ($plan?->confirmed_at)<a class="card" href="/portal/investments">{{ __('invest.confirmed.0', ['date' => $plan->confirmed_at->format('d.m.Y')]) }}</a>@elseif ($plan?->status === 'submitted')<a class="card" href="/portal/investments">{{ __('invest.pending.0') }}: {{ $plan->submitted_at?->format('d.m.Y') }}</a>@endif
@foreach ($recent as $u)<a class="card" href="/portal/projects/{{ $u->project_id }}">{{ $u->project->name }}: {{ $u->t('title') }} <small>{{ $u->published_at->format('d.m.Y') }}</small></a>@endforeach
@endsection
