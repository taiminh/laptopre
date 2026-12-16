<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($paths as $item)
    @php
        $viUrl = URL::to($item['vi']);
        $enUrl = URL::to($item['en']);
    @endphp
    <url>
        <loc>{{ $viUrl }}</loc>
        <xhtml:link rel="alternate" hreflang="vi" href="{{ $viUrl }}" />
        <xhtml:link rel="alternate" hreflang="en" href="{{ $enUrl }}" />
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $viUrl }}" />
        <lastmod>{{ $lastmod }}</lastmod>
        <changefreq>{{ $item['freq'] }}</changefreq>
        <priority>{{ $item['priority'] }}</priority>
    </url>
    <url>
        <loc>{{ $enUrl }}</loc>
        <xhtml:link rel="alternate" hreflang="vi" href="{{ $viUrl }}" />
        <xhtml:link rel="alternate" hreflang="en" href="{{ $enUrl }}" />
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $viUrl }}" />
        <lastmod>{{ $lastmod }}</lastmod>
        <changefreq>{{ $item['freq'] }}</changefreq>
        <priority>{{ $item['priority'] }}</priority>
    </url>
@endforeach
</urlset>
