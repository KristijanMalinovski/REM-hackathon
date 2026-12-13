@php($copy = __('mobile.services'))
@include('site.mobile.intro')
@foreach (['buy'=>['buy/start','Buyers'], 'sell'=>['sell','Sellers'], 'rent'=>['rent/start','Renters']] as $key=>[$path,$photo])
  @php($service = __('mobile.'.$key))
  <div class="service-pair">
    <section class="strip {{ $loop->even ? 'tint' : '' }}" id="{{ $key }}">
      <span class="eyebrow">0{{ $loop->iteration }} &nbsp; {{ $service['label'] }}</span>
      <h2>{{ __('mobile.home.'.$key) }}</h2>
      <strong>{{ $service['subtitle'] }}</strong>
      <p>{{ $service['summary'] }}</p>
      <a class="action primary" href="{{ lurl($path) }}">{{ $service['action'] }}</a>
    </section>
    <img class="service-photo" src="/img/mobile/{{ $photo }}PropertyPhoto.png" alt="">
  </div>
@endforeach
<section class="strip tint">
  <h2>{{ $copy['other'] }}</h2>
  @foreach (['cleaning'=>'pricing#cleaning','maintenance'=>'contact?interest=management#inquiry','car'=>'contact?interest=rent-a-car#inquiry'] as $key=>$path)
    @php($item = __('mobile.'.$key))
    <div class="paper">
      <span class="eyebrow">{{ $item['label'] }}</span>
      <h3>{{ $item['title'] }}</h3>
      <p>{{ $item['description'] }}</p>
      <a class="action" href="{{ lurl($path) }}">{{ $item['action'] }}</a>
    </div>
  @endforeach
</section>
