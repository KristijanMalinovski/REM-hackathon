@extends('site.layout')
@include('site._meta')
@section('content')
@include('site._building3d', ['units' => $diamond])

<div class="home-sections">
  <section class="band split">
    <div>
      <span class="kicker">{{ $page->t('title') }}</span>
      <h1>{{ __('Find your next property') }}</h1>
      @if ($page->t('body'))<p>{{ $page->t('body') }}</p>@endif
      <a class="btn gold" href="{{ lurl('buy') }}">{{ __('Buy a property') }} →</a>
    </div>
    <div class="rows">
      @foreach (['rent' => 'interest.rent', 'stay' => 'Short stays', 'invest' => 'Invest with REM', 'services' => 'I own a property'] as $path => $label)
        <a href="{{ lurl($path) }}">{{ __($label) }}</a>
      @endforeach
    </div>
  </section>

  @foreach ([[$forSale, 'For sale', 'buy', 'All properties for sale'], [$featured, 'Short stays', 'stay', 'View all properties']] as [$list, $title, $path, $action])
    @if ($list->isNotEmpty())
      <section class="band">
        <div class="section-heading">
          <h2>{{ __($title) }}</h2>
          <a href="{{ lurl($path) }}">{{ __($action) }} →</a>
        </div>
        <div class="grid wide">@foreach ($list as $p) @include('site._card') @endforeach</div>
      </section>
    @endif
  @endforeach

  <section class="band split">
    <div>
      <span class="kicker">REM Invest</span>
      <h2>{{ __('How a REM investment works') }}</h2>
      <a class="btn gold" href="{{ lurl('invest') }}">{{ __('Invest with REM') }} →</a>
    </div>
    @include('site._flow')
  </section>
  @if ($projects->isNotEmpty())
    <section class="band">
      <h2>{{ __('Completed projects') }}</h2>
      <div class="rows">
        @foreach ($projects as $pr)
          <a href="{{ lurl('projects/'.$pr->slug) }}">{{ $pr->name }} · {{ $pr->category->t('name') }} · +{{ $pr->return_pct }}%</a>
        @endforeach
      </div>
    </section>
  @endif

  <section class="band split">
    <div>
      <span class="kicker">{{ __('For owners') }}</span>
      <h2>{{ __('Everything for your property') }}</h2>
      @if (!empty($settings['stat_locations']))<p>{{ $settings['stat_locations'] }}+ {{ __('locations under REM care') }}</p>@endif
      <a class="btn gold" href="{{ lurl('services') }}">{{ __('Services') }} →</a>
    </div>
    <div class="rows">
      @foreach ($services->groupBy('company') as $company => $group)
        <details>
          <summary>{{ __('company.'.$company) }}</summary>
          @foreach ($group as $s)
            <a href="{{ lurl('services/'.$s->slug) }}">{{ $s->t('title') }} @if ($s->status === 'coming_soon') ({{ __('coming soon') }})@endif</a>
          @endforeach
        </details>
      @endforeach
      <a href="{{ lurl('pricing') }}">{{ __('Pricing') }}</a>
    </div>
  </section>

  @if ($posts->isNotEmpty())
    <section class="band split">
      <h2>{{ __('Guides') }}</h2>
      <div class="rows">@foreach ($posts as $post)<a href="{{ lurl('blog/'.$post->slug) }}">{{ $post->t('title') }}</a>@endforeach</div>
    </section>
  @endif
  @if ($faqs->isNotEmpty())
    <section class="band split">
      <h2>FAQ</h2>
      <div>@foreach ($faqs as $f)<details><summary>{{ $f->t('question') }}</summary>{{ $f->t('answer') }}</details>@endforeach</div>
    </section>
  @endif
  <section class="band split">
    <div>
      <span class="kicker">{{ __('Contact') }}</span>
      <h2>{{ __('Talk to the REM team') }}</h2>
      <a class="btn gold" href="{{ lurl('contact') }}">{{ __('Inquire now') }} →</a>
    </div>
    <div class="rows">
      @include('site._channels')
      @if ($diamond->isNotEmpty())<a href="#diamond">{{ __('Back to 3D') }} ↑</a>@endif
    </div>
  </section>
</div>
@endsection
