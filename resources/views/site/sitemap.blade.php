{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($urls as $path)
@foreach ($locales as $l)
<url><loc>{{ lurl($path, $l) }}</loc>
@foreach ($locales as $alt)<xhtml:link rel="alternate" hreflang="{{ $alt }}" href="{{ lurl($path, $alt) }}"/>
@endforeach
</url>
@endforeach
@endforeach
</urlset>
