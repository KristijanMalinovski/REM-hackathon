{{-- Listing photos: a mosaic of the first five, the rest in a full-screen viewer (native <dialog>). Without JS each tile links to its image. --}}
@foreach ($p->images->groupBy('kind') as $kind => $imgs)
  @php
    // The tour import adds a room-tagged copy of photos the listing already has (cover differs only by ?im_w), so keep one per file, preferring the tagged one.
    $shots = $imgs->groupBy(fn ($i) => strtok($i->url, '?'))->map(fn ($g) => $g->firstWhere('room', '!=', null) ?? $g->first())->values();
    $caption = fn ($i) => preg_match('/^(.*?)(?: (\d+))?$/', (string) $i->room, $m) && $i->room ? __($m[1]).(isset($m[2]) ? ' '.$m[2] : '') : $i->t('alt');
  @endphp
  @if ($kind !== 'photo')<h2>{{ __('image.'.$kind) }}</h2>@endif
  <div class="gallery" data-gallery>
    <div class="mosaic n{{ min($shots->count(), 5) }}">
      @foreach ($shots as $img)
        <a href="{{ $img->url }}" data-caption="{{ $caption($img) }}" @if ($loop->index >= 5) hidden @endif><img src="{{ $img->url }}" alt="{{ $img->t('alt') }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}"></a>
      @endforeach
    </div>
    @if ($shots->count() > 1)<button type="button" class="btn" data-open hidden>{{ __('Show all :n photos', ['n' => $shots->count()]) }}</button>@endif
    <dialog class="viewer" aria-label="{{ __('Photos of :name', ['name' => $p->t('title')]) }}">
      <button type="button" data-close aria-label="{{ __('Close') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
      <figure><img alt=""><figcaption aria-live="polite"></figcaption></figure>
      <button type="button" data-step="-1" aria-label="{{ __('Previous photo') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
      <button type="button" data-step="1" aria-label="{{ __('Next photo') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
    </dialog>
  </div>
@endforeach
<script defer src="/js/photos.js?v={{ filemtime(public_path('js/photos.js')) }}"></script>
