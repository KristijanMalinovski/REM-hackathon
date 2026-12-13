@extends('site.layout')
@include('site._meta')
@section('content')
@include('site._building3d', ['units' => $diamond])

<h1>{{ $page->t('title') }}</h1>
@if ($page->t('body'))<p>{{ $page->t('body') }}</p>@endif


{{-- Four doors, buyers and investors first (mentor direction). --}}
<div class="grid">
  <a class="card" href="{{ lurl('buy') }}"><b>{{ __('Buy a property') }}</b><br>{{ __('Apartments, offices and plots, verified by REA') }}</a>
  <a class="card" href="{{ lurl('invest') }}"><b>{{ __('Invest with REM') }}</b><br>{{ __('From opportunity to managed income') }}</a>
  <a class="card" href="{{ lurl('services') }}"><b>{{ __('I own a property') }}</b><br>{{ __('Management, renovation, furnishing, cleaning') }}</a>
  <a class="card" href="{{ lurl('stay') }}"><b>{{ __('Rent or stay') }}</b><br>{{ __('Long-term rentals and short stays') }}</a>
</div>

@if ($forSale->isNotEmpty())
<h2>{{ __('For sale') }}</h2>
<div class="grid wide">@foreach ($forSale as $p) @include('site._card') @endforeach</div>
<a href="{{ lurl('buy') }}">{{ __('All properties for sale') }}</a>
@endif

<h2>{{ __('How a REM investment works') }}</h2>
@include('site._flow')
<a href="{{ lurl('invest') }}">{{ __('Invest with REM') }}</a>

@if ($projects->isNotEmpty())
<h2>{{ __('Completed projects') }}</h2>
<div class="grid">@foreach ($projects as $pr)<a class="card" href="{{ lurl('projects/'.$pr->slug) }}"><b>{{ $pr->name }}</b><br>{{ $pr->category->t('name') }} · +{{ $pr->return_pct }}%</a>@endforeach</div>
@endif

<h2>{{ __('Everything for your property') }}</h2>
<p>{{ $settings['stat_locations'] ?? '' }}+ {{ __('locations under REM care') }}</p>
<ul>@foreach ($services as $s)<li><a href="{{ lurl('services/'.$s->slug) }}">{{ $s->t('title') }}</a> <small>{{ __('company.'.$s->company) }}</small>@if ($s->status === 'coming_soon') ({{ __('coming soon') }})@endif</li>@endforeach</ul>

<h2>{{ __('Short stays') }}</h2>
<div class="grid wide">@foreach ($featured as $p) @include('site._card') @endforeach</div>

@if ($posts->isNotEmpty())
<h2>{{ __('Guides') }}</h2>
<ul>@foreach ($posts as $post)<li><a href="{{ lurl('blog/'.$post->slug) }}">{{ $post->t('title') }}</a></li>@endforeach</ul>
@endif

@if ($faqs->isNotEmpty())
<h2>FAQ</h2>
@foreach ($faqs as $f)<details><summary>{{ $f->t('question') }}</summary>{{ $f->t('answer') }}</details>@endforeach
@endif
@endsection
