@extends('layout')
@section('content')
<h1>{{ __('My investment plan') }}</h1>
<form method="post" action="/portal/investments" id="f">@csrf
  <label>{{ __('Total capital (€)') }} <input type="number" name="capital" id="capital" min="1" step="1" required value="{{ old('capital', $plan?->capital) }}"></label>
  @foreach ($categories as $c)
    @php($val = old("percent.$c->id", $plan?->allocations->firstWhere('category_id', $c->id)?->percent ?? 0))
    <div class="card">
      <label><input type="checkbox" class="pick" @checked($val > 0)> <b>{{ $c->t('name') }}</b></label> <span class="up">+{{ $c->historical_return }}%</span>
      <input type="range" name="percent[{{ $c->id }}]" min="0" max="100" step="5" value="{{ $val }}">
      <output></output>
    </div>
  @endforeach
  <div class="card">{{ __('Total allocation') }} <strong id="total"></strong></div>
  <button id="go">{{ __('Confirm plan') }}</button>
  <p>{{ __('No funds are transferred.') }}</p>
</form>
<script>
const f = document.getElementById('f');
function update() {
  let sum = 0;
  f.querySelectorAll('input[type=range]').forEach(r => {
    r.disabled = !r.closest('.card').querySelector('.pick').checked;
    if (r.disabled) r.value = 0;
    const pct = +r.value; sum += pct;
    const eur = Math.round((+capital.value || 0) * pct / 100);
    r.nextElementSibling.textContent = pct + '% = ' + eur.toLocaleString('de-DE') + ' €';
  });
  total.textContent = sum + '% / 100%';
  go.disabled = sum !== 100 || !(+capital.value > 0);
}
f.addEventListener('input', update); f.addEventListener('change', update); update();
</script>
@endsection
