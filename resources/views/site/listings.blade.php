@extends('site.layout')
@include('site._meta')
@section('content')
<h1>{{ $page->t('title') }}</h1>
@if ($page->t('body'))<p>{{ $page->t('body') }}</p>@endif
@if ($listingType === 'short_term' && $hasTour)
  <a class="mobile-only" href="{{ lurl('/') }}#diamond">{{ __('Explore in 3D') }} →</a>
@endif
@if ($listingType === 'sale')<p><a href="{{ lurl('buy/guide') }}">{{ __('How buying with REM works') }}</a></p>@endif
<form method="get" class="filters">
  @if ($types->count() > 1)
  <select name="type"><option value="">{{ __('Type') }}: {{ __('Any') }}</option>
    @foreach ($types as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ __('type.'.$t) }}</option>@endforeach</select>
  @endif
  @if ($municipalities->isNotEmpty())
  <select name="municipality"><option value="">{{ __('Municipality') }}: {{ __('Any') }}</option>
    @foreach ($municipalities as $m)<option @selected(request('municipality') === $m)>{{ $m }}</option>@endforeach</select>
  @else
  <select name="region"><option value="">{{ __('Location') }}: {{ __('Any') }}</option>
    @foreach ($regions as $r)<option value="{{ $r }}" @selected(request('region') === $r)>{{ __('region.'.$r) }}</option>@endforeach</select>
  @endif
  <select name="bedrooms"><option value="">{{ __('Bedrooms') }}: {{ __('Any') }}</option>
    @foreach ([1, 2, 3, 4, 5] as $b)<option value="{{ $b }}" @selected(request('bedrooms') == $b)>{{ $b }}{{ $b === 5 ? '+' : '' }}</option>@endforeach</select>
  @if ($listingType !== 'short_term')
  <input type="number" name="price_min" placeholder="{{ __('Min price') }}" value="{{ request('price_min') }}">
  <input type="number" name="price_max" placeholder="{{ __('Max price') }}" value="{{ request('price_max') }}">
  <input type="number" name="area_min" placeholder="{{ __('Min m²') }}" value="{{ request('area_min') }}">
  @endif
  @if ($listingType === 'sale')
  <select name="construction"><option value="">{{ __('Construction') }}: {{ __('Any') }}</option>
    @foreach (['new', 'under_construction', 'resale'] as $c)<option value="{{ $c }}" @selected(request('construction') === $c)>{{ __('construction.'.$c) }}</option>@endforeach</select>
  <select name="sort"><option value="">{{ __('Sort') }}</option>
    @foreach (['newest', 'price_asc', 'price_desc'] as $s)<option value="{{ $s }}" @selected(request('sort') === $s)>{{ __('sort.'.$s) }}</option>@endforeach</select>
  @endif
  <button>{{ __('Filter') }}</button>
  @if (request()->except('page'))<a href="{{ url()->current() }}">{{ __('Clear filters') }}</a>@endif
</form>
@if ($properties->total())<p>{{ $properties->total() }} {{ __('properties') }}</p>@endif
@if ($properties->isNotEmpty())
@include('site._areamap', ['items' => $properties->items()])
<div class="grid wide">
@foreach ($properties as $p) @include('site._card') @endforeach
</div>
@elseif ($stays->isNotEmpty())
  <p>{{ $listingType === 'sale' ? __('Nothing is listed for sale right now. The apartments below are not for sale: they are homes REM manages as short stays.') : __('Nothing is listed for long-term rent right now. These REM apartments are rented as short stays, booked on Airbnb.') }}</p>
  <h2>{{ $listingType === 'sale' ? __('Homes REM manages') : __('REM short stays') }}</h2>
  @include('site._areamap', ['items' => $stays])
  <div class="grid wide">@foreach ($stays as $p) @include('site._card') @endforeach</div>
  <h2>{{ __('Tell us what you are looking for') }}</h2>
  @include('site._inquiry', ['interest' => $listingType === 'sale' ? 'buy' : 'rent'])
@else
  <p>{{ __('No properties match.') }}</p>
  {{-- Empty /buy must still convert: ask what they are looking for. --}}
  @if ($listingType !== 'short_term')
  <h2>{{ __('Tell us what you are looking for') }}</h2>
  @include('site._inquiry', ['interest' => $listingType === 'sale' ? 'buy' : 'rent'])
  @endif
@endif
{{ $properties->links() }}
@endsection
