@extends('site.layout')
@section('title', $p->t('meta_title') ?? $p->t('title').' - REM Real Estate')
@section('description', $p->t('meta_description') ?? '')
@section('content')
<h1>{{ $p->t('title') }}</h1>
<p>{{ __('type.'.$p->property_type) }} · {{ $p->municipality ?? __('region.'.$p->region) }} · {{ __('Exact address on request') }}
  @if ($p->listing_type !== 'short_term') · {{ __('status.'.$p->status) }}@endif</p>
@include('site._price')

@foreach ($p->images->groupBy('kind') as $kind => $imgs)
  @if ($kind !== 'photo')<h2>{{ __('image.'.$kind) }}</h2>@endif
  <div class="photos">@foreach ($imgs as $img)<img src="{{ $img->url }}" alt="{{ $img->t('alt') }}" loading="lazy">@endforeach</div>
@endforeach


<dl>
  @if ($p->area_m2)<dt>{{ __('Area') }}</dt><dd>{{ $p->area_m2 }} m²</dd>@endif
  @if ($p->bedrooms)<dt>{{ __('Bedrooms') }}</dt><dd>{{ $p->bedrooms }}</dd>@endif
  @if ($p->bathrooms)<dt>{{ __('Bathrooms') }}</dt><dd>{{ $p->bathrooms }}</dd>@endif
  @if ($p->guests)<dt>{{ __('Guests') }}</dt><dd>{{ $p->guests }}</dd>@endif
  @if ($p->floor !== null)<dt>{{ __('Floor') }}</dt><dd>{{ $p->floor }}@if ($p->floors_total) / {{ $p->floors_total }}@endif</dd>@endif
  @if ($p->construction_status)<dt>{{ __('Construction') }}</dt><dd>{{ __('construction.'.$p->construction_status) }}@if ($p->completion_date) · {{ __('ready') }} {{ $p->completion_date->format('m.Y') }}@endif</dd>@endif
  @if ($p->heating)<dt>{{ __('Heating') }}</dt><dd>{{ __('heating.'.$p->heating) }}</dd>@endif
  @foreach (['parking' => 'Parking', 'elevator' => 'Elevator', 'furnished' => 'Furnished'] as $col => $label)
    @if ($p->$col !== null)<dt>{{ __($label) }}</dt><dd>{{ $p->$col ? __('Yes') : __('No') }}</dd>@endif
  @endforeach
</dl>
@if ($p->t('features'))<ul>@foreach ($p->t('features') as $f)<li>{{ $f }}</li>@endforeach</ul>@endif
@if ($p->t('description'))<p>{{ $p->t('description') }}</p>@endif

@if ($p->building === 'diamond')
  @include('site._building3d', ['single' => true, 'units' => collect([(clone $p)->setRelation('images', $p->images->whereNotNull('room')->values())])])
@endif

<h2>{{ __('Location') }}</h2>
@include('site._map', ['region' => $p->region, 'pin' => $p->building === 'diamond', 'lat' => $p->lat, 'lng' => $p->lng])

<p>
  @if ($p->external_url)<a href="{{ $p->external_url }}" rel="noopener">{{ __('Book on Airbnb') }}</a> ·@endif
  <a href="https://wa.me/{{ $settings['whatsapp'] ?? '' }}?text={{ rawurlencode('Hi REM, '.$p->t('title').' '.url()->current()) }}">{{ __('Inquire via WhatsApp') }}</a>
</p>
@if ($p->listing_type !== 'short_term')
<h2>{{ __('Request a viewing') }}</h2>
@include('site._inquiry', ['interest' => $p->listing_type === 'sale' ? 'buy' : 'rent', 'property' => $p])
@endif

@if ($services->isNotEmpty())
<h2>{{ __('After you move in') }}</h2>
<ul>@foreach ($services as $s)<li><a href="{{ lurl('services/'.$s->slug) }}">{{ $s->t('title') }}</a></li>@endforeach</ul>
@endif

@if ($similar->isNotEmpty())
<h2>{{ __('Similar properties') }}</h2>
<div class="grid wide">@foreach ($similar as $sp) @include('site._card', ['p' => $sp]) @endforeach</div>
@endif
@endsection
