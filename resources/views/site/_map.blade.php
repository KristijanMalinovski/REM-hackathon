{{-- rem.mk publishes no apartment addresses. A pin comes from properties.lat/lng (approximate, from the public Airbnb listing)
     or marks the Diamond of Skopje complex, which the listings themselves name. Boxes are OpenStreetMap: [west, south, east, north]. --}}
@php
  // The listing's own approximate point from the DB wins; otherwise the Diamond pin, otherwise just the region.
  $point = $lat !== null && $lng !== null ? [(float) $lat, (float) $lng] : ($pin ? [41.9904, 21.4290] : null);
  $box = $point ? [$point[1] - 0.0075, $point[0] - 0.004, $point[1] + 0.0075, $point[0] + 0.004] : match ($region) {
      'kvarner-bay' => [14.05, 45.15, 14.55, 45.45],
      'skopje-center' => [21.406, 41.978, 21.451, 42.014],
      default => [21.315, 41.935, 21.538, 42.071],
  };
@endphp
<iframe class="area-map" title="{{ __('Approximate area. Exact address on request.') }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"
  src="https://www.openstreetmap.org/export/embed.html?bbox={{ implode(',', $box) }}&amp;layer=mapnik{{ $point ? '&marker='.implode(',', $point) : '' }}"></iframe>
<p><small>{{ $lat !== null && $lng !== null ? __('Approximate location. Exact address on request.') : ($pin ? __('The pin marks the Diamond of Skopje complex, not the apartment itself. Exact address on request.') : __('Approximate area. Exact address on request.')) }}</small></p>
