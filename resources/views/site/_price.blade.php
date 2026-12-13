@if ($p->price)
  <p><b>{{ number_format($p->price, 0, ',', '.') }} {{ $p->currency }}</b>@if ($p->price_period && $p->price_period !== 'total') / {{ __($p->price_period) }}@endif
  @if ($m2 = $p->pricePerM2()) <small>({{ number_format($m2, 0, ',', '.') }} {{ $p->currency }}/m²)</small>@endif</p>
@elseif ($p->listing_type === 'sale')
  <p>{{ __('Price on request') }}</p>
@endif
