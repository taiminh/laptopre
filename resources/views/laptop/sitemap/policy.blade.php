<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml">
    <url>
        <loc>{{ URL::to('/cau-hoi-thuong-gap') }}</loc>
        <xhtml:link rel="alternate" hreflang="vi" href="{{ URL::to('/cau-hoi-thuong-gap') }}" />
        <xhtml:link rel="alternate" hreflang="en" href="{{ URL::to('/en/cau-hoi-thuong-gap') }}" />
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ URL::to('/cau-hoi-thuong-gap') }}" />
        <lastmod>{{ $faqLastMod }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
@foreach($policies as $policy)
    @php
        $viUrl = URL::to('/cau-hoi-thuong-gap/' . $policy->slug);
        $enSlug = !empty($policy->slug_en) ? $policy->slug_en : $policy->slug;
        $enUrl = URL::to('/en/cau-hoi-thuong-gap/' . $enSlug);
        $lm = ($policy->updated_at ?? $policy->created_at ?? now())->tz('UTC')->toAtomString();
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
