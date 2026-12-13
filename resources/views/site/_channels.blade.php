@if (!empty($settings['phone']))
  <a href="tel:{{ str_replace(' ', '', $settings['phone']) }}">{{ $settings['phone'] }}</a>
@endif
@if (!empty($settings['email']))
  <a href="mailto:{{ $settings['email'] }}">{{ $settings['email'] }}</a>
@endif
