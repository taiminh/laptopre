@php
    $activeColor = optional($product->color)->where('active', 1)->first() ?? optional($product->color)->first();
    $activeConfig = $activeColor ? ($activeColor->config->where('active', 1)->first() ?? $activeColor->config->first()) : null;
@endphp
@if($activeConfig)
    @include('layout.product-card', [
        'product' => $product,
        'cardColor' => $activeColor,
        'activeConfig' => $activeConfig,
        'cardImage' => $product->resize_picture ?: $product->picture,
        'giftImage' => $activeConfig->gift_image ?? null,
        'extraClasses' => 'js-product-item',
        'showInStock' => true,
    ])
@endif
