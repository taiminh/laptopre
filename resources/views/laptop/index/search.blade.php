@extends('templates.laptop.master')

@section('content')
<main class="main-content">
    <div class="container">
        
        <nav class="breadcrumb" aria-label="breadcrumb">
            <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
            <span class="separator">›</span>
            <a class="unactive">{{ ui('pages.search_label', 'Tìm kiếm') }}: "{{ $keyword ?? request()->name }}"</a>
        </nav>

        <div class="category-products-wrapper bg-white border-box-radius mb-3 shadow-sm">
            
            @if ((isset($products) &&$products->count() > 0) || (isset($all_products) &&$all_products->count() > 0))
                
                <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px; margin-bottom: 12px;">
                    <h1 class="th-cat-page-h1" style="margin: 0 !important;">
                        {{ ui('pages.search_heading', 'Hiển thị kết quả tìm kiếm cho từ khóa') }} 
                        <span class="keyword text-danger">"{{ $keyword ?? request()->name }}"</span>
                    </h1>
                    @if(!empty($count_products))
                        <span style="font-size: 12.5px; color: #64748b; font-weight: 500;">
                            {{ number_format((int) $count_products, 0, ',', '.') }} {{ ui('common.products', 'sản phẩm') }}
                        </span>
                    @endif
                </div>

                <div class="product-grid" id="related-products">
                    @php $actual_products = isset($products) ?$products : (isset($all_products) ?$all_products : collect([])); @endphp
                    
                    @foreach ($actual_products as $key => $product)
                        @php
                            $firstColor = $product->color ? ($product->color->where('active', 1)->first() ?? $product->color->first()) : null;
                            $activeConfig = ($firstColor && $firstColor->config) ? ($firstColor->config->where('active', 1)->first() ?? $firstColor->config->first()) : null;
                        @endphp
                        @if ($activeConfig)
                            @include('layout.product-card', [
                                'product' => $product,
                                'cardColor' => $firstColor,
                                'activeConfig' => $activeConfig,
                                'cardImage' => $product->resize_picture ?: $product->picture,
                                'showInStock' => true,
                            ])
                        @endif
                    @endforeach
                </div>

                <div class="view-more-container mt-3 pt-2 justify-content-center" id="pagination-container">
                    @php 
                        $limit = 20; 
                        $total = (int) ($count_products ?? 0);
                        $loadedNow = isset($actual_products) ? $actual_products->count() : $limit;
                        $remaining = max(0, $total - max($limit, $loadedNow)); 
                    @endphp
                    
                    @if($remaining > 0)
                        <button type="button" class="btn-load-more" id="btn-load-more" onclick="fetchProducts(2, true)">
                            {{ ui('common.view_more', 'Xem thêm') }} <span id="remaining-count">{{ $remaining }}</span> {{ ui('common.products', 'sản phẩm') }} <i class="fas fa-caret-down ml-2"></i>
                        </button>
                    @endif
                </div>

            @else
                <div class="empty-state text-center py-4">
                    <i class="fas fa-search-minus fa-3x text-muted mb-2" style="opacity: 0.45;"></i>
                    <h1 class="th-cat-page-h1 text-center" style="margin: 0 0 6px !important;">
                        {{ ui('pages.search_empty_title', 'Rất tiếc, không tìm thấy sản phẩm nào cho từ khóa') }} <span class="text-danger">"{{ $keyword }}"</span>
                    </h1>
                    <p class="text-secondary mb-0" style="font-size: 13.5px;">{{ ui('pages.search_empty_hint', 'Vui lòng thử lại với từ khóa khác hoặc tham khảo các sản phẩm gợi ý bên dưới.') }}</p>
                </div>

                @if(isset($suggested_products) &&$suggested_products->count() > 0)
                    <div class="suggested-header mt-3 mb-2 pt-3" style="border-top: 1px solid #f1f5f9;">
                        <h2 class="th-cat-page-h1" style="margin: 0 0 10px !important; color: #0159a0 !important;">
                            <i class="fas fa-fire text-danger mr-1"></i> {{ ui('pages.search_suggested', 'Có thể bạn sẽ thích') }}
                        </h2>
                    </div>

                    <div class="product-grid">
                        @foreach ($suggested_products as $key => $product)
                            @php
                                $firstColor = $product->color ? ($product->color->where('active', 1)->first() ?? $product->color->first()) : null;
                                $activeConfig = ($firstColor && $firstColor->config) ? ($firstColor->config->where('active', 1)->first() ?? $firstColor->config->first()) : null;
                            @endphp
                            @if ($activeConfig)
                                @include('layout.product-card', [
                                    'product' => $product,
                                    'cardColor' => $firstColor,
                                    'activeConfig' => $activeConfig,
                                    'cardImage' => $product->resize_picture ?: $product->picture,
                                    'showInStock' => true,
                                ])
                            @endif
                        @endforeach
                    </div>
                @endif
            @endif
        </div>
    </div>
</main>

<script>
    // MAIN FETCH AJAX
    let currentPaginateAjax = null;
    function fetchProducts(page = 1, append = false) {
        if (currentPaginateAjax !== null) {
            currentPaginateAjax.abort();
        }
        let formData = $('#filter-form').serializeArray();
        formData.push({name: 'page', value: page});
        formData.push({name: 'name', value: "{{ request()->get('title') }}"});

        const $grid =$('#related-products');
        const $paginateContainer =$('#pagination-container');
        const $btnLoadMore =$('#btn-load-more');

        if (!append) {
            $paginateContainer.hide();$grid.html('<div class="col-12 text-center py-5" style="grid-column: 1/-1;"><i class="fas fa-spinner fa-spin fa-2x" style="color: #0159a0;"></i><div class="mt-2 text-muted">{{ ui('common.loading', 'Đang tải...') }}</div></div>');
        } else {
            $btnLoadMore.html('<i class="fas fa-spinner fa-spin"></i> {{ ui('common.loading', 'Đang tải...') }}').prop('disabled', true);
        }

        currentPaginateAjax = $.ajax({
            url: "{{ locale_url(route('laptop.index.search_laptop_paginate', [], false)) }}", // TRỎ CHUẨN VỀ ROUTE SEARCH
            type: 'GET',
            data: $.param(formData),
            dataType: 'json',
            success: function(res) {
                currentPaginateAjax = null;
                if (!$grid.hasClass('product-grid'))$grid.addClass('product-grid');

                if (!res.html || res.html.trim() === '') {
                    if (!append) {
                        $grid.html(`<div class="col-12 text-center py-5" style="grid-column: 1/-1;"><i class="fas fa-box-open fa-3x text-muted mb-3"></i><p class="text-muted">{{ ui('product.no_matching_short', 'Không tìm thấy sản phẩm nào phù hợp với bộ lọc.') }}</p></div>`);
                    }
                    $paginateContainer.hide();$btnLoadMore.html(@json(ui('common.view_more', 'Xem thêm'))).prop('disabled', false);
                    return; 
                }

                if (!append) { $grid.html(res.html); } else {$grid.append(res.html); }

                let remaining = parseInt(res.remaining) || 0; 
                if (remaining > 0) {
                    $paginateContainer.show();$btnLoadMore.html(`{{ ui('common.view_more', 'Xem thêm') }} <span id="remaining-count">${remaining}</span> {{ ui('product.products_unit', 'sản phẩm') }} <i class="fas fa-caret-down ml-2"></i>`).prop('disabled', false).attr('onclick', `fetchProducts(${res.next_page}, true)`); 
                } else {
                    $paginateContainer.hide();$btnLoadMore.html(@json(ui('common.view_more', 'Xem thêm'))).prop('disabled', false).removeAttr('onclick'); 
                }
            },
            error: function(xhr, status, error) {
                if (status === 'abort') return;
                currentPaginateAjax = null;
                if (append) {
                    $btnLoadMore.html(@json(ui('common.error_retry', 'Lỗi! Thử lại'))).prop('disabled', false);
                } else {
                    $grid.html('<div class="col-12 text-center text-danger py-5" style="grid-column: 1/-1;">{{ ui('common.server_error', 'Lỗi kết nối máy chủ. Vui lòng thử lại sau.') }}</div>');
                    $paginateContainer.hide();
                }
            }
        });
    }
</script>
@stop

@section('header')
    <title>{{ ui('pages.search_label', 'Tìm kiếm') }}: {{ $keyword ?? request()->name }} - Laptop Rẻ</title>
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/category.css') }}">
@stop