@extends('layout')
@section('content')
<h1>{{ $p->name }}</h1>
<div class="card">
  <p>{{ $p->category->t('name') }}, {{ $p->location }}</p>
  <p>{{ __('Status') }}: {{ __($p->status === 'active' ? 'Active' : 'Completed') }}</p>
  <p>{{ __('Invested') }}: {{ number_format($p->invested, 0, ',', '.') }} €</p>
  <p>{{ __('Target value') }}: {{ number_format($p->target_value, 0, ',', '.') }} €</p>
  <p>{{ __($p->status === 'active' ? 'Target return' : 'Actual return') }}: +{{ $p->return_pct }}%</p>
  <progress max="100" value="{{ $p->progress }}"></progress> {{ $p->progress }}%
</div>
@if ($p->data_status !== 'verified')<p class="demo">{{ __('Simulated figures for presentation, not REM results.') }}</p>@endif
@if ($p->updates->isNotEmpty())
<h2>{{ __('Updates') }}</h2>
@foreach ($p->updates as $u)<div class="card"><b>{{ $u->t('title') }}</b> <small>{{ $u->published_at->format('d.m.Y') }}</small>@if ($u->t('body'))<p>{{ $u->t('body') }}</p>@endif</div>@endforeach
@endif
@endsection
