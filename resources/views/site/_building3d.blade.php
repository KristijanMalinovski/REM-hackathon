{{-- The 3D building (Figma: dark navy and gold). Real data only: REM-managed units whose own listing places them in Limak Diamond of Skopje.
     The list and every unit panel are plain server-rendered HTML, so the section works with no JavaScript and is indexable; 3D is layered on top.
     Floors are shown only where the listing states them. The tower and the unit's place on the floor are not published, so neither is drawn. --}}
@if ($units->isNotEmpty())
@php
  // "Bedroom 2" -> translated "Bedroom" + " 2". Room names are Airbnb's photo-tour labels.
  $room = fn (string $r) => preg_match('/^(.*?)(?: (\d+))?$/', $r, $m) ? __($m[1] === 'Photos' ? 'Photos (not grouped by room)' : $m[1]).(isset($m[2]) ? ' '.$m[2] : '') : $r;
  // Tile shape in the room map: living spaces large, wet rooms small, anything that is not a room dashed.
  $kinds = ['living', 'dining', 'kitchen', 'bed', 'bath', 'balcony', 'extra'];
  $kind = fn (string $r) => match (true) {
      str_starts_with($r, 'Living') => 'living', str_starts_with($r, 'Dining') => 'dining', str_contains($r, 'itchen') => 'kitchen',
      str_starts_with($r, 'Bedroom') => 'bed', str_contains($r, 'athroom') => 'bath', $r === 'Balcony' => 'balcony', default => 'extra' };
@endphp
<link rel="stylesheet" href="/js/gallery.css?v={{ filemtime(public_path('js/gallery.css')) }}">
<link rel="stylesheet" href="/css/building3d.css?v={{ filemtime(public_path('css/building3d.css')) }}">
<section @class(['b3d', 'single' => $single ?? false]) id="diamond" aria-labelledby="b3d-title" data-v="{{ filemtime(public_path('js/building3d-scene.js')) }}" data-g="{{ filemtime(public_path('js/gallery.js')) }}">
  <div class="b3d-stage" data-b3d-stage>
    <img class="b3d-poster" src="/images/diamond-model.webp" alt="{{ __('Simplified 3D model of the Diamond complex at dusk') }}" width="749" height="561" onerror="this.remove()">
    <div class="b3d-intro">
    @if ($single ?? false)
      <p class="b3d-eyebrow">Diamond of Skopje</p>
      <h2 id="b3d-title">{{ __('3D view') }}</h2>
      <div class="b3d-cta">
        <button type="button" class="b3d-btn gold" data-unit="{{ $units->first()->slug }}">{{ __('View interior in 3D') }}</button>
        <button type="button" class="b3d-btn" data-b3d-start hidden>{{ __('Explore in 3D') }}</button>
      </div>
    @else
      <p class="b3d-eyebrow">{{ __('Explore properties') }}</p>
      <h1 id="b3d-title">{{ __('mobile.home.title') }}</h1>
      <p class="b3d-lede">{{ __(':count apartments in Limak’s Diamond complex are managed by REM. Choose one to see its floor and walk through it room by room.', ['count' => $units->count()]) }}</p>
      <div class="b3d-cta">
        <a class="b3d-btn gold" href="#b3d-list" data-b3d-browse aria-controls="b3d-list" aria-expanded="false">{{ __('Browse the :count apartments', ['count' => $units->count()]) }}</a>
        <button type="button" class="b3d-btn" data-b3d-start hidden>{{ __('Explore in 3D') }}</button>
      </div>
    @endif
    </div>
    <p class="b3d-status" data-b3d-status role="status"></p>
    <div class="b3d-tip" data-b3d-tip hidden></div>
    <div class="b3d-interior" data-b3d-interior data-all="{{ __('all listing photos') }}" data-rooms="{{ json_encode(collect(['living' => 'Living room', 'dining' => 'Dining area', 'kitchen' => 'Full kitchen', 'bed' => 'Bedroom', 'bath' => 'Full bathroom', 'balcony' => 'Balcony'])->map(fn ($name, $kind) => ['kind' => $kind, 'name' => __($name)])->values()) }}" hidden>
      <div class="b3d-i-top">
        <button type="button" class="b3d-btn" data-i-back>← {{ __('Back to the building') }}</button>
        <b data-i-title></b>
        <button type="button" class="b3d-btn gold" data-i-details>{{ __('All details and photos') }}</button>
      </div>
      <div class="b3d-i-labels" data-i-labels></div>
      <div class="b3d-card" data-b3d-card hidden>
        <div class="b3d-card-hd"><b data-i-name></b><span data-i-count></span><button type="button" data-i-close aria-label="{{ __('Close') }}">×</button></div>
        <div class="b3d-card-rail" data-i-rail tabindex="0"></div>
        <button type="button" class="b3d-card-nav prev" data-i-step="-1" aria-label="{{ __('Previous photo') }}">‹</button>
        <button type="button" class="b3d-card-nav next" data-i-step="1" aria-label="{{ __('Next photo') }}">›</button>
      </div>
      <p class="b3d-i-note">{{ __('Concept view: every apartment shows the same example interior, not its own floor plan, and its place in the building is illustrative (an example floor where none is published). Choose a room to see photos from the listing.') }}</p>
    </div>
    <p class="b3d-note">{{ __('Simplified model, not the real building: shape, height and façade are illustrative. Floors come from each apartment’s listing; the tower and the apartment’s place on the floor are not published.') }}</p>
  </div>

  <div class="b3d-side" data-b3d-side>
    <div class="b3d-list" id="b3d-list" role="navigation" aria-label="{{ __('REM apartments in Diamond of Skopje') }}" data-b3d-list>
      <div class="b3d-list-hd"><b>{{ __('Browse the :count apartments', ['count' => $units->count()]) }}</b><button type="button" data-b3d-browse aria-label="{{ __('Close') }}">×</button></div>
      @foreach ($units->groupBy(fn ($u) => $u->floor ?? 'none') as $floor => $group)
        <h3>{{ $floor === 'none' ? __('Floor not published') : __('Floor :n', ['n' => $floor]) }}</h3>
        <ul>
        @foreach ($group as $u)
          <li><a href="#u-{{ $u->slug }}" data-unit="{{ $u->slug }}">
            @if ($cover = $u->images->first())<img src="{{ $cover->url }}" alt="" loading="lazy" decoding="async">@endif
            <b>{{ $u->t('title') }}</b>
            <span>{{ $u->bedrooms }} {{ __('bd') }} · {{ $u->bathrooms }} {{ __('ba') }}@if ($u->area_m2 && (! $u->listing_area_m2 || $u->listing_area_m2 === $u->area_m2)) · {{ $u->area_m2 }} m²@endif</span>
          </a></li>
        @endforeach
        </ul>
      @endforeach
    </div>

    @foreach ($units as $u)
    @php($rooms = $u->images->groupBy('room')->sortBy(fn ($imgs, $r) => array_search($kind($r), $kinds)))
    <article class="b3d-unit" id="u-{{ $u->slug }}" data-unit-panel="{{ $u->slug }}" role="dialog" aria-labelledby="t-{{ $u->slug }}" tabindex="-1">
      <div class="b3d-unit-in">
      <div class="b3d-unit-info">
        <a class="b3d-back" href="#diamond" data-b3d-back>← {{ __('Back to the building') }}</a>
        <h3 id="t-{{ $u->slug }}">{{ $u->t('title') }}</h3>
        <p class="b3d-where">{{ $u->floor !== null ? __('Floor :n, as stated in the listing', ['n' => $u->floor]) : __('Floor not published') }} · Limak Diamond, {{ __('region.'.$u->region) }} · {{ __('Exact address on request') }}</p>
        <p><button type="button" class="b3d-btn gold" data-b3d-3d hidden>{{ __('View interior in 3D') }}</button></p>

        @if ($rooms->isNotEmpty())
        <h4>{{ __('Room guide') }}</h4>
        <div class="b3d-rooms">
          @foreach ($rooms as $r => $imgs)<a href="#r-{{ $u->slug }}-{{ $loop->index }}" data-room-tab="{{ $loop->index }}" data-kind="{{ $kind($r) }}"><img src="{{ $imgs->first()->url }}" alt="" loading="lazy" decoding="async"><i>{{ $loop->iteration }}</i><b>{{ $room($r) }}</b><small>{{ trans_choice(':count photo|:count photos', $imgs->count()) }}</small></a>@endforeach
        </div>
        <p class="b3d-source">{{ __('From the listing’s photo tour. Not a floor plan: tiles are not to scale or in their real positions.') }}</p>
        @endif

        <dl class="b3d-facts">
          <div><dt>{{ __('Bedrooms') }}</dt><dd>{{ $u->bedrooms ?? '–' }}</dd></div>
          <div><dt>{{ __('Bathrooms') }}</dt><dd>{{ $u->bathrooms ?? '–' }}</dd></div>
          <div><dt>{{ __('Area') }}</dt><dd>@if ($u->listing_area_m2 && $u->area_m2 && $u->listing_area_m2 !== $u->area_m2){{ $u->area_m2 }} m² (rem.mk) · {{ $u->listing_area_m2 }} m² ({{ __('Airbnb listing') }})@elseif ($u->area_m2 || $u->listing_area_m2){{ $u->area_m2 ?? $u->listing_area_m2 }} m²@else{{ __('Not stated') }}@endif</dd></div>
          <div><dt>{{ __('Guests') }}</dt><dd>{{ $u->guests ?? '–' }}</dd></div>
          <div><dt>{{ __('Balcony') }}</dt><dd>{{ $rooms->has('Balcony') ? __('Yes, in the photos') : __('Not stated') }}</dd></div>
          <div><dt>{{ __('Floor plan') }}</dt><dd>{{ __('Not published') }}</dd></div>
          <div><dt>{{ __('Price') }}</dt><dd>{{ __('Short stay, priced on Airbnb') }}</dd></div>
          <div><dt>{{ __('Availability') }}</dt><dd>{{ __('On the Airbnb calendar') }}</dd></div>
        </dl>

        <div class="b3d-cta">
          @if ($u->external_url)<a class="b3d-btn gold" href="{{ $u->external_url }}" rel="noopener" target="_blank">{{ __('Check availability on Airbnb') }}</a>@endif
          <a class="b3d-btn" href="{{ lurl('contact') }}?interest=stay&amp;property={{ $u->slug }}">{{ __('Ask about this apartment') }}</a>
        </div>
      </div>

      @if ($rooms->isNotEmpty())
      <div class="b3d-unit-media">
        <div class="b3d-gallery swiper" data-b3d-gallery aria-roledescription="carousel" aria-label="{{ __('Photos of :name', ['name' => $u->t('title')]) }}">
          <div class="swiper-wrapper">
            @foreach ($rooms as $r => $imgs)
            @foreach ($imgs as $img)
            <figure class="swiper-slide" data-room="{{ $loop->parent->index }}" @if ($loop->first) id="r-{{ $u->slug }}-{{ $loop->parent->index }}" @endif>
              <img src="{{ $img->url }}" alt="{{ $img->t('alt') }}" loading="lazy" decoding="async">
              <figcaption><b>{{ $room($r) }}</b>@if ($img->t('alt') !== $img->room)<span>{{ $img->t('alt') }}</span>@endif</figcaption>
            </figure>
            @endforeach
            @endforeach
          </div>
          <span class="b3d-g-count" data-g-count aria-hidden="true"></span>
          <button type="button" class="b3d-g-play" data-g-play data-play="{{ __('Play slideshow') }}" data-pause="{{ __('Pause slideshow') }}" hidden><i></i></button>
          <button type="button" class="b3d-g-nav prev" data-g-prev aria-label="{{ __('Previous photo') }}" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
          <button type="button" class="b3d-g-nav next" data-g-next aria-label="{{ __('Next photo') }}" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
          <div class="b3d-g-bar"><i data-g-bar></i></div>
        </div>
        <div class="b3d-thumbs swiper" data-b3d-thumbs aria-hidden="true">
          <div class="swiper-wrapper">
            @foreach ($rooms->flatten(1) as $img)<div class="swiper-slide"><img src="{{ $img->url }}" alt="" loading="lazy" decoding="async"></div>@endforeach
          </div>
        </div>
        <p class="b3d-source">{{ __('Photos and captions come from this apartment’s Airbnb listing.') }}</p>
      </div>
      @endif
      </div>
    </article>
    @endforeach
  </div>
  <script type="application/json" data-b3d-units>@json($units->map(fn ($u) => ['slug' => $u->slug, 'title' => $u->t('title'), 'floor' => $u->floor])->values())</script>
  <script type="module" src="/js/building3d.js?v={{ filemtime(public_path('js/building3d.js')) }}"></script>
</section>
@endif
