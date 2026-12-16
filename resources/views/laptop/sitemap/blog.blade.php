<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($blogs as $blog)
    @php
        $rel = route('laptop.blog.detail', [$blog->slug, $blog->id], false);
        $viUrl = URL::to($rel);
        $enUrl = URL::to('/en' . $rel);
        $lm = ($blog->updated_at ?? $blog->created_at ?? now())->tz('UTC')->toAtomString();
    @endphp
    <url>
        <loc>{{ $viUrl }}</loc>
        <xhtml:link rel="alternate" hreflang="vi" href="{{ $viUrl }}" />
        <xhtml:link rel="alternate" hreflang="en" href="{{ $enUrl }}" />
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $viUrl }}" />
        <lastmod>{{ $lm }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.7</priority>
    </url>
@endforeach
</urlset>
