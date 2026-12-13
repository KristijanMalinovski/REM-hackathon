<section class="strip">
  <div class="introduction">
    <span class="eyebrow">{{ $home['services'] }}</span>
    <h2>{{ $home['headline'] }}</h2>
    <p>{{ $home['description'] }}</p>
    <a class="action primary" href="{{ lurl('services') }}">{{ $home['all'] }}</a>
  </div>
  <div class="highlights">
    @foreach (['buy'=>'buy/start','sell'=>'sell','rent'=>'rent/start'] as $key=>$path)
      <a class="action" href="{{ lurl($path) }}" @if ($key === 'buy') aria-label="{{ __('Buy') }} · {{ $home[$key] }}" @endif>{{ $home[$key] }}</a>
    @endforeach
  </div>
</section>
<section class="strip tint">
  <div class="introduction">
    <span class="eyebrow">{{ $home['about'] }}</span>
    <h2>{{ $home['partner'] }}</h2>
    <p>{{ $home['story'] }}</p>
    <a class="action primary" href="{{ lurl('about') }}">{{ $home['read'] }}</a>
  </div>
  <div class="highlights">
    <span class="eyebrow">{{ $home['values'] }}</span>
    @foreach (['trust','professionalism','reliability','transparency'] as $value)
      <div class="fact"><span class="eyebrow">0{{ $loop->iteration }}</span><h3>{{ __('mobile.about.'.$value) }}</h3></div>
    @endforeach
  </div>
</section>
<section class="strip">
  <div class="introduction">
    <span class="eyebrow">{{ $home['pricing'] }}</span>
    <h2>{{ $home['costs'] }}</h2>
    <p>{{ $home['compare'] }}</p>
    <a class="action primary" href="{{ lurl('pricing') }}">{{ $home['fees'] }}</a>
  </div>
  <div class="highlights">
    @foreach ($highlights as $slug => $plan)
      <div class="fact"><h3>{{ $plan->percent ? (float) $plan->percent.'%' : '€'.(float) $plan->price_eur }}</h3>{{ $home[$slug === 'selling' ? 'sales' : 'monthly'] }}</div>
    @endforeach
  </div>
</section>
<section class="strip tint">
  <div class="introduction">
    <span class="eyebrow">{{ $home['contact'] }}</span>
    <h2>{{ $home['talk'] }}</h2>
    <p>{{ $home['reach'] }}</p>
    <a class="action primary" href="{{ lurl('contact') }}">{{ $home['action'] }}</a>
  </div>
  <div class="highlights">
    <span class="eyebrow">{{ $home['office'] }}</span>
    @include('site._channels')
    <p>{{ $settings['address'][app()->getLocale()] ?? $settings['address']['en'] ?? '' }}</p>
  </div>
</section>
