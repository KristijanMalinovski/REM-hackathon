<section class="seek" aria-labelledby="seek-title">
  <h2 id="seek-title">{{ __('Tell us what you are looking for') }}</h2>
  @include('site._inquiry', ['interest' => $listingType === 'sale' ? 'buy' : 'rent'])
</section>
