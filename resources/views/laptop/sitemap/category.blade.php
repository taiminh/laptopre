<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($items as $item)
    @php
        $viUrl = URL::to($item['path']);
        $enUrl = URL::to('/en' . $item['path']);
    @endphp
    <url>
        <loc>{{ $viUrl }}</loc>
        <xhtml:link rel="alternate" hreflang="vi" href="{{ $viUrl }}" />
        <xhtml:link rel="alternate" hreflang="en" href="{{ $enUrl }}" />
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $viUrl }}" />
        <lastmod>{{ $item['lastmod'] }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>0.8</priority>
    </url>
@endforeach
</urlset>
