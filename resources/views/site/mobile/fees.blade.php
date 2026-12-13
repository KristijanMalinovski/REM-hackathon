@php
  $fees = __('mobile.pricing');
  $positions = array_flip(array_keys($fees));
  $ordered = $services->sortBy(fn ($service) => $positions[$service->slug] ?? PHP_INT_MAX);
@endphp
@foreach ($ordered->where('slug', '!=', 'cleaning') as $service)
  <section class="paper" id="{{ $service->slug }}">
    <h2>{{ $fees[$service->slug][0] ?? $service->t('title') }}</h2>
    @foreach ($service->plans as $plan)
      @if ($service->plans->count() > 1)<strong>{{ $plan->t('name') }}</strong>@endif
      <div class="amount" title="{{ $plan->t('name') }}">
        @if ($plan->billing_unit === 'revenue_share' && $plan->percent)
          <span aria-label="{{ (float) $plan->percent }}% / {{ 100 - $plan->percent }}%">{{ (float) $plan->percent }}/{{ 100 - $plan->percent }}%</span>
        @elseif ($plan->percent)
          {{ (float) $plan->percent }}%
        @elseif ($plan->price_eur)
          €{{ (float) $plan->price_eur }}
        @elseif (!$plan->price_mkd)
          {{ $fees['custom'] }}
        @endif
      </div>
      @if ($plan->billing_unit === 'revenue_share')
        <small>{{ $fees['profit'] }}</small>
      @endif
      @if ($plan->price_mkd)
        <small>{{ number_format($plan->price_mkd) }} MKD / {{ __('unit.'.$plan->billing_unit) }}</small>
      @endif
      @if ($plan->t('note'))<small>{{ $plan->t('note') }}</small>@endif
    @endforeach
    <p>{{ $fees[$service->slug][1] ?? $service->t('summary') }}</p>
    <a class="action" href="{{ lurl('contact') }}?interest={{ $service->interest }}#inquiry">{{ __('Inquire now') }}</a>
  </section>
@endforeach
<div class="paper tint">
  <p>{{ $fees['terms'] }}</p>
  <a class="action primary" href="{{ lurl('contact') }}#inquiry">{{ $fees['quote'] }}</a>
</div>
@if ($cleaning = $services->firstWhere('slug', 'cleaning'))
  <section class="strip tint" id="cleaning">
    <span class="eyebrow">{{ $fees['cleaningLabel'] }}</span>
    <h2>{{ $fees['cleaningTitle'] }}</h2>
    <p>{{ $fees['cleaningIntro'] }}</p>
    @include('site.mobile.cleaning')
    <strong>{{ $fees['exclude'] }}</strong>
    <p>{{ $fees['details'] }}</p>
    <a class="action primary" href="{{ lurl('contact') }}?interest=cleaning#inquiry">{{ $fees['cleaningQuote'] }}</a>
    <a class="action" href="https://www.rem.mk/pricing">{{ $fees['fullTerms'] }}</a>
  </section>
@endif
