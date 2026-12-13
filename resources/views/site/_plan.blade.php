<p><b>{{ $pl->t('name') }}</b>:
  @if ($pl->percent){{ (float) $pl->percent }}%@endif
  @if ($pl->price_eur)€{{ number_format($pl->price_eur, 0, ',', '.') }}@endif
  @if ($pl->price_mkd)({{ number_format($pl->price_mkd, 0, ',', '.') }} MKD)@endif
  @if (! in_array($pl->billing_unit, ['quote', 'sale', 'revenue_share'])) / {{ __('unit.'.$pl->billing_unit) }}@endif
  @if ($pl->t('note'))<small>{{ $pl->t('note') }}</small>@endif</p>
