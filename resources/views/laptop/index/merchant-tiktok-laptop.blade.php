@php
    $brandNamesList = implode(', ', array_map(function ($b) {
        return $b['name'];
    }, $tiktokBrands));
    $usedIds = $usedIds ?? new \ArrayObject();
@endphp
@if(($wrapSection ?? 'full') === 'full' || $wrapSection === 'start')
<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">
<channel>
    <title>TikTok Catalog - Laptop Mới Chính Hãng - Thanh Hương Technology</title>
    <link>{{ URL::to('/') }}</link>
    <description>Nguồn cấp dữ liệu Laptop mới chính hãng ({{ $brandNamesList }}) tại LaptopRe.vn</description>
@endif

@foreach($configs as $config)
    @php
        $product = $config->color->product ?? null;
        $basePrice = (int) round($config->price ?? 0);
    @endphp

    @if($product && $basePrice > 0)
        @php
            // 1. Xác định hãng sản xuất từ mảng cấu hình trung tâm
            $brandParam = $product->parameter
                ->where('slug_name', 'hang-san-xuat')
                ->first(function ($param) use ($tiktokBrands) {
                    $slug = strtolower(trim($param->slug_value ?? ''));
                    return isset($tiktokBrands[$slug]);
                });

            if (!$brandParam) {
                continue;
            }

            $brandSlug = strtolower(trim($brandParam->slug_value));
            $brandConfig = $tiktokBrands[$brandSlug];
            $brandName = $brandConfig['name'];
            $seriesMap = $brandConfig['series'] ?? [];

            // 2. Xác định dòng máy (bắt cả dong-may-con và dong-may theo thứ tự ưu tiên trong mảng)
            $seriesParams = $product->parameter->whereIn('slug_name', ['dong-may-con', 'dong-may']);
            $productSeriesSlugs = $seriesParams->map(function ($p) {
                return strtolower(trim($p->slug_value ?? ''));
            })->filter()->values()->all();

            $seriesFamily = null;
            $seriesDetail = null;

            foreach ($seriesMap as $mappedSlug => $mappedInfo) {
                if (in_array($mappedSlug, $productSeriesSlugs, true)) {
                    $seriesFamily = $mappedInfo['family'];
                    $seriesDetail = $mappedInfo['detail'];
                    break;
                }
            }

            // Dự phòng tự động nếu Admin thêm dòng máy mới trong DB nhưng chưa kịp khai báo vào mảng
            if ($seriesFamily === null) {
                $fallbackParam = $seriesParams->where('slug_name', 'dong-may-con')->first()
                    ?? $seriesParams->where('slug_name', 'dong-may')->firstWhere('parent_id', $brandParam->id)
                    ?? $seriesParams->first();

                $rawSeries = trim($fallbackParam->value ?? '');
                if ($rawSeries !== '') {
                    $cleaned = trim(preg_replace('/^' . preg_quote($brandName, '/') . '\s+/i', '', $rawSeries));
                    $seriesFamily = $cleaned !== '' ? $cleaned : $rawSeries;
                    $seriesDetail = stripos($rawSeries, $brandName) === 0 ? $rawSeries : ($brandName . ' ' . $seriesFamily);
                } else {
                    $seriesFamily = 'Khác';
                    $seriesDetail = 'Chưa phân dòng';
                }
            }

            // 3. Chuẩn hóa chuỗi phân cấp g:product_type không bị lặp từ
            if ($seriesFamily === 'Khác') {
                $productType = "Laptop > {$brandName}";
            } elseif (
                strtolower($seriesDetail) === strtolower("{$brandName} {$seriesFamily}") ||
                strtolower($seriesDetail) === strtolower($seriesFamily)
            ) {
                $productType = "Laptop > {$brandName} > {$seriesFamily}";
            } else {
                $productType = "Laptop > {$brandName} > {$seriesFamily} > {$seriesDetail}";
            }

            // 4. Đồng bộ g:id từ cùng 1 hàm với Pixel & Events API
            $rawSku = trim(explode(';', $config->masanpham ?? '')[0]);
            $itemId = \App\Services\TiktokEventsService::resolveContentId($config, $product);
            if (isset($usedIds[$itemId])) {
                $itemId = \Illuminate\Support\Str::limit($itemId . '_' . $config->id, 100, '');
            }
            $usedIds[$itemId] = true;

            // 5. Làm sạch mô tả XML (tối đa 10.000 ký tự)
            $cleanDesc = html_entity_decode(strip_tags($product->description ?? ''), ENT_QUOTES, 'UTF-8');
            $cleanDesc = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $cleanDesc);
            $cleanDesc = str_replace(']]>', ']]&gt;', trim($cleanDesc));
            if ($cleanDesc === '') {
                $cleanDesc = $config->name;
            }
            $cleanDesc = \Illuminate\Support\Str::limit($cleanDesc, 9900, '...');

            // 6. Xử lý ảnh chính & tối đa 10 ảnh phụ
            $pictures = $config->color->picture ?? collect();
            $encodeImgUrl = function ($path) {
                return str_replace([' ', ','], ['%20', '%2C'], URL::to('/upload/' . ltrim($path, '/')));
            };

            $mainImage = $pictures->count() > 0
                ? $encodeImgUrl($pictures->first()->url)
                : $encodeImgUrl($product->picture);

            $additionalImages = $pictures->count() > 1
                ? $pictures->slice(1)->take(5)->map(function ($pic) use ($encodeImgUrl) {
                    return $encodeImgUrl($pic->url);
                })->implode(',')
                : '';

            // 7. Đồng bộ giá theo MerchantPricing (good_price=0 giữ full giá, good_price=1 trừ 1 promo + 1 no_gift)
            $pricing = \App\Support\MerchantPricing::calculate($config, $product, $targetedPromos ?? null, $noGiftAmount ?? null);
            $salePrice = $pricing['effective'];
            $cleanTitle = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(str_replace(['/', '|'], ' ', $config->name), ENT_QUOTES, 'UTF-8'))), 150, '');
        @endphp
    <item>
        <g:id>{{ $itemId }}</g:id>
        <g:item_group_id>{{ $product->id }}</g:item_group_id>
        <g:title><![CDATA[{!! $cleanTitle !!}]]></g:title>
        <g:description><![CDATA[{!! $cleanDesc !!}]]></g:description>
        <g:link>{{ URL::to('/' . $product->type . '/' . $config->slug) }}</g:link>
        <g:image_link>{{ $mainImage }}</g:image_link>
        @if($additionalImages !== '')
        <g:additional_image_link>{{ $additionalImages }}</g:additional_image_link>
        @endif

        @if($product->status == 1)
        <g:availability>in stock</g:availability>
        @elseif($product->status == 2)
        <g:availability>preorder</g:availability>
        @else
        <g:availability>out of stock</g:availability>
        @endif

        <g:condition>new</g:condition>
        <g:price>{{ $basePrice }} VND</g:price>
        @if($salePrice > 0 && $salePrice < $basePrice)
        <g:sale_price>{{ $salePrice }} VND</g:sale_price>
        @endif

        <g:brand>{{ $brandName }}</g:brand>
        @if($rawSku !== '')
        <g:mpn>{{ $rawSku }}</g:mpn>
        @else
        <g:identifier_exists>no</g:identifier_exists>
        @endif
        @if(!empty($config->color->name))
        <g:color>{{ trim($config->color->name) }}</g:color>
        @endif

        <g:google_product_category>Electronics &gt; Computers &gt; Laptops</g:google_product_category>
        <g:product_type>{{ $productType }}</g:product_type>

        <g:custom_label_0>Laptop</g:custom_label_0>
        <g:custom_label_1>{{ $brandName }}</g:custom_label_1>
        <g:custom_label_2>{{ $seriesFamily }}</g:custom_label_2>
        <g:custom_label_3>{{ $seriesDetail }}</g:custom_label_3>
        <g:custom_label_4>Laptop mới chính hãng</g:custom_label_4>
    </item>
    @endif
@endforeach

@if(($wrapSection ?? 'full') === 'full' || $wrapSection === 'end')
</channel>
</rss>
@endif