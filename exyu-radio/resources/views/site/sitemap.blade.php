{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($urls as $u)
  <url>
    <loc>{{ $u['url'] }}</loc>
@foreach ($u['byLocale'] as $l => $alt)
    <xhtml:link rel="alternate" hreflang="{{ config('exyu.locales.'.$l.'.hreflang', $l) }}" href="{{ $alt }}"/>
@endforeach
@if ($u['lastmod'])
    <lastmod>{{ $u['lastmod']->toAtomString() }}</lastmod>
@endif
    <changefreq>{{ $u['freq'] }}</changefreq>
    <priority>{{ $u['prio'] }}</priority>
  </url>
@endforeach
</urlset>
