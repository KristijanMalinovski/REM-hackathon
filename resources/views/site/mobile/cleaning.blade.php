@php
  // Match the seeded plans by group and name so admin price edits and sorting stay independent.
  $coverage = fn ($plan) => $fees['coverage'][$plan->t('group', 'en').'/'.$plan->t('name', 'en')] ?? null;
  $groups = $cleaning->plans->groupBy(fn ($plan) => $coverage($plan)[0] ?? 'other');
@endphp
@foreach ($fees['groups'] as $key => [$heading, $description])
  @continue(!$groups->has($key))
  <section class="cleaning-group">
    <h3>{{ $heading }}</h3>
    <p>{{ $description }}</p>
    <div @class(['plans', 'monthly' => $key === 'monthly'])>
      @foreach ($groups[$key] as $plan)
        @php
          $details = $coverage($plan);
          $amount = number_format($plan->price_mkd, 0, '.', app()->getLocale() === 'en' ? ',' : '.');
          // The design quotes these approximate euro amounts only for the corresponding MKD rates.
          $euros = [1700 => 28, 2200 => 36, 2900 => 47, 4500 => 73, 5900 => 96, 90 => 1.5, 400 => 6.5, 600 => 10];
          $estimate = $euros[(int) $plan->price_mkd] ?? null;
        @endphp
        <div class="paper">
          @if ($key === 'monthly')
            <h4>{{ $details[1] }}</h4>
            <div class="amount">€{{ (float) $plan->price_eur }}</div>
            <strong>{{ $amount }} MKD / {{ __('unit.month') }} · {{ $details[3] }}</strong>
            <p>{{ $details[2] }}</p>
          @else
            <div><strong>{{ $details[1] }}</strong><p>{{ $details[2] }}</p></div>
            <span>{{ $amount }} MKD @if ($estimate)(~€{{ $estimate }})@endif @if ($plan->billing_unit !== 'one_off') / {{ __('unit.'.$plan->billing_unit) }} @endif</span>
          @endif
        </div>
      @endforeach
    </div>
  </section>
@endforeach
@foreach ($groups->get('other', []) as $pl)
  <div class="paper">@include('site._plan')</div>
@endforeach
