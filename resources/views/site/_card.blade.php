<a class="card" href="{{ lurl('properties/'.$p->slug) }}">
  @if ($img = $p->images->first())<img src="{{ $img->url }}" alt="{{ $img->t('alt') }}" loading="lazy">@endif
  <b>{{ $p->t('title') }}</b><br>
  {{ $p->municipality ?? __('region.'.$p->region) }} · {{ __('type.'.$p->property_type) }}<br>
  @if ($p->bedrooms){{ $p->bedrooms }} {{ __('bd') }} · @endif @if ($p->bathrooms){{ $p->bathrooms }} {{ __('ba') }} · @endif {{ $p->area_m2 }} m²
  @include('site._price')
  @if ($p->status !== 'available' && $p->listing_type !== 'short_term')<small>{{ __('status.'.$p->status) }}</small>@endif
</a>
