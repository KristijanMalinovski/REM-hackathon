{{-- rem.mk publishes no apartment addresses or coordinates, so this shows the area only. The one pin is the Diamond of Skopje complex,
     which the listings themselves name. Boxes and the pin are from OpenStreetMap: [west, south, east, north]. --}}
@php
  $box = $pin ? [21.4215, 41.9865, 21.4365, 41.9945] : match ($region) {
      'kvarner-bay' => [13.88, 44.69, 14.42, 45.13],
      'skopje-center' => [21.406, 41.978, 21.451, 42.014],
      default => [21.315, 41.935, 21.538, 42.071],
  };
@endphp
<iframe class="area-map" title="{{ __('Approximate area. Exact address on request.') }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"
  src="https://www.openstreetmap.org/export/embed.html?bbox={{ implode(',', $box) }}&amp;layer=mapnik{{ $pin ? '&marker=41.9904,21.4290' : '' }}"></iframe>
<p><small>{{ $pin ? __('The pin marks the Diamond of Skopje complex, not the apartment itself. Exact address on request.') : __('Approximate area. Exact address on request.') }}</small></p>
