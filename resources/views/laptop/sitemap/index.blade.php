<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <sitemap>
        <loc>{{ route('laptop.sitemap.page') }}</loc>
        <lastmod>{{ $pageLastMod }}</lastmod>
    </sitemap>
    <sitemap>
        <loc>{{ route('laptop.sitemap.blog') }}</loc>
        <lastmod>{{ $blogLastMod }}</lastmod>
    </sitemap>
    <sitemap>
        <loc>{{ route('laptop.sitemap.policy') }}</loc>
        <lastmod>{{ $policyLastMod }}</lastmod>
    </sitemap>
    <sitemap>
        <loc>{{ route('laptop.sitemap.category') }}</loc>
        <lastmod>{{ $catLastMod }}</lastmod>
    </sitemap>
    <sitemap>
        <loc>{{ route('laptop.sitemap.product') }}</loc>
        <lastmod>{{ $productLastMod }}</lastmod>
    </sitemap>
@if(!empty($hasProduct2))
    <sitemap>
        <loc>{{ route('laptop.sitemap.product2') }}</loc>
        <lastmod>{{ $productLastMod }}</lastmod>
    </sitemap>
@endif
</sitemapindex>
