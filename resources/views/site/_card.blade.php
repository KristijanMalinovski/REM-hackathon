<a class="card listing" href="{{ lurl('properties/'.$p->slug) }}">
  @if ($img = $p->images->first())<img src="{{ $img->url }}" alt="{{ $img->t('alt') }}" loading="lazy">@endif
  <span class="kicker">{{ $p->municipality ?? __('region.'.$p->region) }} · {{ __('type.'.$p->property_type) }}</span>
  <b>{{ $p->t('title') }}</b>
  <span class="specs">
    @if ($p->bedrooms)<span>{{ $p->bedrooms }} {{ __('bd') }}</span>@endif
    @if ($p->bathrooms)<span>{{ $p->bathrooms }} {{ __('ba') }}</span>@endif
    @if ($p->area_m2)<span>{{ $p->area_m2 }} m²</span>@endif
  </span>
  @include('site._price')
  @if ($p->status !== 'available' && $p->listing_type !== 'short_term')<small>{{ __('status.'.$p->status) }}</small>@endif
</a>
