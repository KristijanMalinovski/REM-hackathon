@php($copy = __('mobile.about'))
@include('site.mobile.intro')
<section class="strip tint">
  <h2>{{ $copy['partner'] }}</h2>
  <div class="story">
    @foreach (['mission','focus','ambition'] as $key)<p>{{ $copy[$key] }}</p>@endforeach
  </div>
</section>
<section class="strip">
  <span class="eyebrow">{{ $copy['values'] }}</span>
  <h2>{{ $copy['standards'] }}</h2>
  @foreach (['trust'=>'care','professionalism'=>'process','reliability'=>'support','transparency'=>'reporting'] as $title=>$detail)
    <div class="paper">
      <span class="eyebrow">0{{ $loop->iteration }}</span>
      <h3>{{ $copy[$title] }}</h3>
      <p>{{ $copy[$detail] }}</p>
    </div>
  @endforeach
</section>
<section class="strip tint">
  <h2>{{ $copy['team'] }}</h2>
  <p>{{ $copy['invitation'] }}</p>
  <a class="action primary" href="{{ lurl('contact') }}">{{ $copy['action'] }}</a>
</section>
