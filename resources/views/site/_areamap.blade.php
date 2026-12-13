{{-- Where the listed apartments are. rem.mk publishes no addresses, so areas are circles around the OpenStreetMap city and Centar points
     (radius is indicative); the only pin is the Diamond of Skopje complex, which the listings themselves name. --}}
@php
  $areas = collect($items)->groupBy(fn ($p) => $p->building === 'diamond' ? 'diamond' : $p->region)->map(fn ($group, $key) => [
      'key' => $key,
      'label' => ($key === 'diamond' ? 'Diamond of Skopje' : __('region.'.$key)).' · '.$group->count(),
      'homes' => $group->map(fn ($p) => ['title' => $p->t('title'), 'url' => lurl('properties/'.$p->slug)])->values(),
  ])->values();
@endphp
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<div class="area-map" id="area-map" role="region" aria-label="{{ __('Location') }}"></div>
<p><small>{{ __('Circles show the area only, not exact addresses. Click a label to see the apartments.') }}</small></p>
<script type="application/json" id="area-data">@json($areas)</script>
<script type="module">
if (window.L) {
  // [centre, radius in metres, where the label sits]. Labels sit on different sides so the nested Skopje circles stay readable.
  const places = {
    'diamond': [[41.9904, 21.4290], 0, 'left'],
    'skopje-center': [[41.9943, 21.4302], 1500, 'bottom'],
    'skopje': [[41.9961, 21.4317], 3200, 'right'],
    'skopje-suburbs': [[41.9961, 21.4317], 7000, 'top'],
    'kvarner-bay': [[45.3259, 14.2755], 4000, 'top'],
  };
  const map = L.map('area-map', { scrollWheelZoom: false }).setView([42.005, 21.43], 11);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(map);
  const areas = JSON.parse(document.getElementById('area-data').textContent);
  for (const area of areas) {
    if (!places[area.key]) continue;
    const [centre, radius, side] = places[area.key];
    const list = document.createElement('div');
    list.className = 'area-list';
    for (const home of area.homes) {
      const a = Object.assign(document.createElement('a'), { href: home.url, textContent: home.title });
      list.append(a);
    }
    let at = centre;
    if (radius) {
      L.circle(centre, { radius, color: '#b08d43', weight: 2, dashArray: '6', fillOpacity: .06, interactive: false }).addTo(map);
      const lat = radius / 111320, lng = lat / Math.cos(centre[0] * Math.PI / 180);
      at = { top: [centre[0] + lat, centre[1]], bottom: [centre[0] - lat, centre[1]], right: [centre[0], centre[1] + lng] }[side];
    }
    L.circleMarker(at, { radius: 8, color: '#0c1828', weight: 2, fillColor: '#d4b979', fillOpacity: 1 }).addTo(map)
      .bindTooltip(area.label, { permanent: true, direction: side, interactive: true })
      .bindPopup(list, { maxHeight: 220 });
  }
  if (areas.length === 1 && areas[0].key === 'kvarner-bay') map.setView(places['kvarner-bay'][0], 11);
}
</script>
