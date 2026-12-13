{{-- One inquiry form everywhere. Pass $interest (preselected) and optionally $property and $interests. --}}
@php($interest = old('interest', request('interest', $interest ?? 'other')))
<form method="post" action="{{ lurl('contact') }}" class="card inquiry">@csrf
  <label>{{ __('Name') }} <input name="name" value="{{ old('name') }}" required maxlength="120"></label>
  <label>Email <input type="email" name="email" value="{{ old('email') }}" maxlength="190"></label>
  <label>{{ __('Phone') }} <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="40"></label>
  @if (isset($interests))
  <label>{{ __('I am interested in') }}
    <select name="interest">@foreach ($interests as $i)<option value="{{ $i }}" @selected($interest === $i)>{{ __('interest.'.$i) }}</option>@endforeach</select></label>
  @else <input type="hidden" name="interest" value="{{ $interest }}"> @endif
  @if (! empty($property))<input type="hidden" name="property" value="{{ $property->slug }}"><p>{{ $property->t('title') }}</p>@endif

  @if (in_array($interest, ['buy', 'rent']) || isset($interests))
  <fieldset data-interest="buy rent"><legend>{{ __('Buying or renting') }}</legend>
    <label>{{ __('Budget (€)') }} <input type="number" name="budget_eur" min="0" value="{{ old('budget_eur') }}"></label>
    <label>{{ __('Financing') }} <select name="financing"><option value=""></option>@foreach (['cash', 'mortgage', 'undecided'] as $v)<option value="{{ $v }}" @selected(old('financing') === $v)>{{ __('financing.'.$v) }}</option>@endforeach</select></label>
    <label>{{ __('When') }} <select name="timeframe"><option value=""></option>@foreach (['now', '3_months', '6_months', 'later'] as $v)<option value="{{ $v }}" @selected(old('timeframe') === $v)>{{ __('timeframe.'.$v) }}</option>@endforeach</select></label>
    <label>{{ __('Preferred viewing time') }} <input type="datetime-local" name="preferred_at" value="{{ old('preferred_at') }}"></label>
  </fieldset>
  @endif
  @if ($interest === 'invest' || isset($interests))
  <fieldset data-interest="invest"><legend>{{ __('Investing') }}</legend>
    <label>{{ __('Capital') }} <select name="capital_range"><option value=""></option>@foreach (['under_100k', '100k_250k', '250k_500k', '500k_1m', 'over_1m'] as $v)<option value="{{ $v }}" @selected(old('capital_range') === $v)>{{ __('capital.'.$v) }}</option>@endforeach</select></label>
    <label>{{ __('Horizon') }} <select name="horizon"><option value=""></option>@foreach (['under_1y', '1_3y', '3_5y', 'over_5y'] as $v)<option value="{{ $v }}" @selected(old('horizon') === $v)>{{ __('horizon.'.$v) }}</option>@endforeach</select></label>
    <label>{{ __('Country of residence') }} <input name="country" maxlength="2" placeholder="MK" value="{{ old('country') }}"></label>
  </fieldset>
  @endif

  <label>{{ __('Message') }} <textarea name="message" maxlength="5000">{{ old('message') }}</textarea></label>
  <input name="website" tabindex="-1" autocomplete="off" hidden>
  <label><input type="checkbox" name="consent" value="1" required> {{ __('I agree to the') }} <a href="{{ lurl('privacy') }}">{{ __('privacy policy') }}</a></label>
  <button>{{ __('Send') }}</button>
</form>
@if (isset($interests))
<script>
  (() => {
    const form = document.currentScript.previousElementSibling;
    const interest = form.elements.interest;
    function updateFields() {
      for (const group of form.querySelectorAll('[data-interest]')) {
        group.hidden = group.disabled = !group.dataset.interest.split(' ').includes(interest.value);
      }
    }
    interest.addEventListener('change', updateFields);
    window.addEventListener('pageshow', updateFields);
    updateFields();
  })();
</script>
@endif
