@extends('site.layout')
@include('site._meta')
@section('content')
<h1>{{ $page->t('title') }}</h1>
@if ($page->t('body'))<p>{{ $page->t('body') }}</p>@endif

<h2>{{ __('How it works') }}</h2>
@include('site._flow')

<h2>{{ __('Investment categories') }}</h2>
<table>
  <tr><th>{{ __('Category') }}</th><th>{{ __('Historical return') }}</th></tr>
  @foreach ($categories as $c)
  <tr><td>{{ $c->t('name') }}</td><td>+{{ $c->historical_return }}%@if ($c->data_status !== 'verified') <small>({{ __('demo figure') }})</small>@endif</td></tr>
  @endforeach
</table>
{{-- Required wherever returns appear (SEI and MKT briefs). --}}
<p class="demo">{{ __('Historical returns are not guarantees. Figures marked demo are simulated for presentation.') }}</p>

@if ($projects->isNotEmpty())
<h2>{{ __('Track record') }}</h2>
<div class="grid">@foreach ($projects as $pr)<a class="card" href="{{ lurl('projects/'.$pr->slug) }}"><b>{{ $pr->name }}</b><br>{{ $pr->category->t('name') }} · {{ $pr->location }} · +{{ $pr->return_pct }}%</a>@endforeach</div>
@endif

<h2>{{ __('Talk to REM Invest') }}</h2>
<p>{{ __('Investor accounts are opened by REM after a first conversation.') }} <a href="{{ url('/portal/investments?lang='.app()->getLocale()) }}">{{ __('Already an investor? Sign in') }}</a></p>
@include('site._inquiry', ['interest' => 'invest'])
@endsection
