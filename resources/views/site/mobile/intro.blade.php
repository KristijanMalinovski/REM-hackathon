<div class="intro">
  <span class="eyebrow">{{ $copy['label'] }}</span>
  <h1>@if (isset($copy['channels']))<a href="#inquiry">{{ $copy['title'] }}</a>@else{{ $copy['title'] }}@endif</h1>
  <p>{{ $copy['intro'] }}</p>
  @if (isset($copy['buyers']))
    <div class="jumps">
      @foreach (['buy'=>'buyers','sell'=>'sellers','rent'=>'renters'] as $key=>$label)
        <a href="#{{ $key }}">{{ $copy[$label] }} ↓</a>
      @endforeach
    </div>
  @endif
</div>
