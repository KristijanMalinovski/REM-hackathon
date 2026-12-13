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
{{-- Real photos: save them as public/img/renovation/before.jpg and after.jpg (same angle); they replace the AI-generated example. --}}
@php($real = file_exists(public_path('img/renovation/before.jpg')) && file_exists(public_path('img/renovation/after.jpg')))
<section class="strip" id="renovation">
  <h2>{{ $copy['renovation'] }}</h2>
  <p>{{ $copy['renovation_intro'] }}</p>
  <div class="compare">
    <img src="/img/renovation/after{{ $real ? '' : '-example' }}.jpg" alt="{{ $copy['after'] }}">
    <img class="compare-before" src="/img/renovation/before{{ $real ? '' : '-example' }}.jpg" alt="{{ $copy['before'] }}">
    <span aria-hidden="true">{{ $copy['before'] }}</span><span aria-hidden="true">{{ $copy['after'] }}</span>
    <input type="range" min="0" max="100" value="50" aria-label="{{ $copy['renovation_intro'] }}" oninput="this.parentNode.style.setProperty('--pos', this.value + '%')">
    <i aria-hidden="true"></i>
  </div>
  @unless ($real)<small>{{ $copy['example'] }}</small>@endunless
</section>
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
