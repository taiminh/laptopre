<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">
    
<channel>
<title>Google merchant laptop data</title> 
<link>{{ URL::to('/') }}</link> 
<description>Chuyên cung cấp laptop, PC và các phụ kiện máy tính tại Đà Nẵng</description> 

@foreach($configs as $key => $config)
    @php 
        $product = $config->color->product ?? null; 
    @endphp

    @if($product)
    @php
        $cleanTitle = str_replace(['/', '|'], ' ', $config->name);
        $cleanTitle = html_entity_decode($cleanTitle, ENT_QUOTES, 'UTF-8');
        $cleanTitle = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', $cleanTitle)), 150, '');

        $pricing = \App\Support\MerchantPricing::calculate($config, $product, $targetedPromos ?? null, $noGiftAmount ?? null);
        if ($pricing['base'] <= 0) continue;

        $all_slugs = $product->parameter ? $product->parameter->pluck('slug_value')->toArray() : [];
        $is_old_laptop = in_array('laptop-cu-re-hon-toi-70', $all_slugs) || in_array('laptop-cu', $all_slugs);
        $rawSku = trim(explode(';', $config->masanpham ?? $product->masanpham ?? '')[0]);
        $brandParam = $product->parameter ? $product->parameter->first(function ($p) {
            return $p->slug_name === 'hang-san-xuat' && trim((string) $p->value) !== '' && $p->slug_value !== 'hang-san-xuat';
        }) : null;
        $brandName = $brandParam ? trim($brandParam->value) : 'OEM';
        $dongMayParam = ($brandParam && $product->parameter) ? $product->parameter->where('slug_name', 'dong-may')->where('parent_id', $brandParam->id)->first() : null;
        $productTypeParts = array_filter([
            in_array('laptop-moi-nhap-khau', $all_slugs) ? 'Laptop nhập khẩu' : 'Laptop',
            $brandParam ? $brandName : null,
            $dongMayParam ? trim($dongMayParam->value) : null,
        ]);
    @endphp

    <item> 
        <g:id>{{ $config->masanpham }}</g:id>
        
        <title><![CDATA[{!! $cleanTitle !!}]]></title>
        <link>{{ URL::to('/'.$product->type.'/'.$config->slug) }}</link>
        <description><![CDATA[{!! \App\Support\MerchantPricing::cleanFeedDescription($product, $config, $cleanTitle) !!}]]></description>
        
        @php 
            $pictures = $config->color->picture ?? collect(); 
        @endphp

        <g:image_link>{{ URL::to('/upload/'.$product->picture) }}</g:image_link> 
        
        @if($pictures->count() > 0)
            @foreach($pictures->take(10) as $pic)
                <g:additional_image_link>{{ URL::to('/upload/' . $pic->url) }}</g:additional_image_link>
            @endforeach
        @endif
        
        <g:price>{{ number_format($pricing['base'], 2, '.', '') }} VND</g:price>
        @if(!empty($pricing['sale']))
        <g:sale_price>{{ number_format($pricing['sale'], 2, '.', '') }} VND</g:sale_price>
        @endif

        @if($rawSku !== '')
        <g:sku>{{ $rawSku }}</g:sku>
        <g:mpn>{{ $rawSku }}</g:mpn>
        @else
        <g:identifier_exists>no</g:identifier_exists>
        @endif
        <g:item_id>{{ $config->id }}</g:item_id>
        
        <g:excluded_destination>Local_inventory_ads</g:excluded_destination>
        <g:excluded_destination>Free_local_listings</g:excluded_destination>
        <g:google_product_category>328</g:google_product_category>
        <g:product_type><![CDATA[{!! implode(' > ', $productTypeParts) !!}]]></g:product_type>
        
        @if(!empty($config->color->name))
        <g:color>{{ trim($config->color->name) }}</g:color>
        @endif
        
        @if($product->status == 1)
            <g:availability>in_stock</g:availability> 
        @elseif($product->status == 2)
            <g:availability>backorder</g:availability> 
            <g:availability_date>{{ \Carbon\Carbon::now()->addDays(7)->toIso8601String() }}</g:availability_date>
        @else
            <g:availability>out_of_stock</g:availability> 
        @endif
        
        <g:brand>{{ $brandName }}</g:brand>
        
        @if($is_old_laptop)
            <g:condition>used</g:condition>
            <g:custom_label_0>Thanh Hương Technology</g:custom_label_0>
            <g:custom_label_1>Laptop cũ</g:custom_label_1>
        @else
            <g:condition>new</g:condition>
            <g:custom_label_0>Thanh Hương Technology</g:custom_label_0>
            <g:custom_label_1>{{ in_array('laptop-moi-nhap-khau', $all_slugs) ? 'Laptop mới nhập khẩu' : 'Laptop chính hãng' }}</g:custom_label_1>
        @endif

        @if($dongMayParam)
        <g:custom_label_2>{{ \Illuminate\Support\Str::limit(trim($dongMayParam->value), 95, '') }}</g:custom_label_2>
        @endif
        
        <g:update_type>merge</g:update_type> 
    </item> 
    @endif
@endforeach

</channel> 
</rss>
