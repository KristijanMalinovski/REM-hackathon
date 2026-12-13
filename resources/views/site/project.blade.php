@extends('site.layout')
@section('title', $p->name.' - REM Invest')
@section('content')
<h1>{{ $p->name }}</h1>
<p>{{ $p->category->t('name') }} · {{ $p->location }} · {{ __($p->status === 'active' ? 'Active' : 'Completed') }}</p>
@if ($p->t('summary'))<p>{{ $p->t('summary') }}</p>@endif
<p>{{ __('Invested') }}: {{ number_format($p->invested, 0, ',', '.') }} € · {{ __('Target value') }}: {{ number_format($p->target_value, 0, ',', '.') }} € ·
   {{ __($p->status === 'active' ? 'Target return' : 'Actual return') }}: +{{ $p->return_pct }}%</p>
<progress max="100" value="{{ $p->progress }}"></progress>
@foreach ($p->updates as $u)<div class="card"><b>{{ $u->t('title') }}</b> <small>{{ $u->published_at->format('d.m.Y') }}</small>@if ($u->image)<img src="{{ $u->image }}" alt="">@endif @if ($u->t('body'))<p>{{ $u->t('body') }}</p>@endif</div>@endforeach
@if ($p->property)<p><a href="{{ lurl('properties/'.$p->property->slug) }}">{{ __('This property is for sale') }}</a></p>@endif
<p class="demo">{{ __('Historical returns are not guarantees.') }}</p>
<a href="{{ lurl('invest') }}">{{ __('Invest with REM') }}</a>
@endsection
