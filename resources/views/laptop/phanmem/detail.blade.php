@extends('templates.laptop.master')
@section('content')
<style>#bk-btn-installment,#bk-btn-installment-amigo,#bk-btn-paynow,.bk-btn-installment,.bk-btn-installment-amigo,.bk-btn-paynow{width:100%;margin-bottom:0px;padding:.375rem .75rem}.bk-btn-box{display:flex;gap:10px;width:100%;margin-top:15px}.bk-btn-box button{flex:1;display:flex !important;flex-direction:column;justify-content:center;align-items:center;padding:10px 5px !important;border:none !important;border-radius:8px !important;color:#ffffff !important;text-align:center;cursor:pointer;transition:all 0.3s ease;text-decoration:none}.bk-btn-box .bk-btn-paynow{background:linear-gradient(180deg,#48a3f6,#1370b9) !important;box-shadow:0 4px 10px rgba(225,27,30,0.2) !important}.bk-btn-box .bk-btn-paynow:hover{background:linear-gradient(180deg,#1775bf,#4267b2) !important;transform:translateY(-1px)}.bk-btn-box .bk-btn-installment{background:linear-gradient(180deg,#288ad6,#0159A0) !important;box-shadow:0 4px 10px rgba(1,89,160,0.2) !important}.bk-btn-box .bk-btn-installment:hover{background:linear-gradient(180deg,#0159A0,#00457d) !important;transform:translateY(-1px)}.bk-btn-box button strong{font-size:15px !important;font-weight:700 !important;text-transform:uppercase;margin-bottom:3px;display:block;letter-spacing:0.5px}.bk-btn-box button span{font-size:12px !important;font-weight:400 !important;line-height:1.3;display:block;opacity:0.9}@media (max-width:576px){.bk-btn-box{gap:8px}.bk-btn-box button strong{font-size:13px !important}.bk-btn-box button span{font-size:11px !important}}.modal-body em,.modal-body i{color:#fff}.software-variants{margin:15px 0;padding:20px;background:#ffffff;border-radius:12px;border:1px solid #eaecf0;box-shadow:0 2px 8px rgba(0,0,0,0.02)}.sv-row{display:flex;align-items:center;margin-bottom:16px}.sv-row:last-child{margin-bottom:0}.sv-label{width:20%;font-size:14px;color:#4b5563;font-weight:600;flex-shrink:0}.sv-options{display:flex;flex-wrap:wrap;gap:10px;flex:1}.sv-link{display:inline-flex;align-items:center;justify-content:center;padding:6px 16px;font-size:13px;color:#4b5563;background:#ffffff;border:1px solid #d1d5db;border-radius:20px;transition:all 0.2s ease;text-decoration:none !important;font-weight:500;cursor:pointer;min-width:40px}.sv-link.active{background:#0159a0;color:#ffffff;border-color:#0159a0;font-weight:700;box-shadow:0 2px 6px rgba(1,89,160,0.25)}.sv-link:hover:not(.active){border-color:#0159a0;color:#0159a0}.sv-radio{margin:0;cursor:pointer}.sv-radio input{display:none}.sv-radio span{display:inline-flex;align-items:center;justify-content:center;padding:6px 16px;font-size:13px;color:#4b5563;background:#ffffff;border:1px solid #d1d5db;border-radius:20px;transition:all 0.2s ease;user-select:none;font-weight:500}.sv-radio input:checked + span{background:#0159a0;color:#ffffff;border-color:#0159a0;font-weight:700;box-shadow:0 2px 6px rgba(1,89,160,0.25)}.sv-radio:hover span{border-color:#0159a0}.sv-alert-email{background:#e3f2fd;color:#0159a0;padding:12px 15px;border-radius:8px;font-size:13px;font-weight:600;display:flex;align-items:center;gap:8px;margin-top:15px;border:1px dashed #90caf9}#specs .article-content-inner table{width:100%;border-collapse:collapse;margin-top:5px;border-radius:8px;overflow:hidden;box-shadow:0 0 0 1px #eaecf0}#specs .article-content-inner table tr:nth-child(odd){background-color:#f8fafc}#specs .article-content-inner table tr:nth-child(even){background-color:#ffffff}#specs .article-content-inner table td{padding:12px 16px;border-bottom:1px solid #eaecf0;font-size:14px;color:#374151;vertical-align:middle}#specs .article-content-inner table td:first-child{font-weight:600;color:#0159a0;width:35%;border-right:1px solid #eaecf0}#specs .article-content-inner table tr:last-child td{border-bottom:none}.slider-nav.few-thumbs .slick-track{display:flex !important;justify-content:flex-start !important;margin:0 !important;transform:none !important}.slider-nav.few-thumbs .thumb-wrapper{width:80px !important;flex-shrink:0;float:none !important;margin-right:10px}</style>

<main class="main-content">
    <div class="container p-0">
        <!-- BREADCRUMB -->
        <nav class="breadcrumb" aria-label="breadcrumb">
            <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
            <span class="separator">›</span>
            <a href="/phan-mem">Phần mềm bản quyền</a>
            <span class="separator">›</span>
            <a class="unactive" href="javascript:void(0)">{{ $laptop->name }}</a>
        </nav>

        @php
            $hasGallerySection = $config->color && $config->color->picture && $config->color->picture->count() > 0;
            $hasSameProductsSection = isset($sameLaptops) && $sameLaptops->count() > 0;
        @endphp

        <!-- STICKY NAV -->
        <div id="nav-anchor"></div>
        <div id="mobile-sticky-nav" class="mobile-sticky-nav">
            <div class="sticky-nav-scroll">
                @if($hasGallerySection)
                <a href="#hinh-anh" class="sticky-nav-link active">Hình ảnh</a>
                @endif
                <a href="#cau-hinh" class="sticky-nav-link {{ !$hasGallerySection ? 'active' : '' }}">Mua hàng</a>
                <a href="#thong-so" class="sticky-nav-link">Thông tin chi tiết</a>
                @if($hasSameProductsSection)
                <a href="#cungdong" class="sticky-nav-link">Sản phẩm cùng mức giá</a>
                @endif
                <a href="#thuonghieu" class="sticky-nav-link">Cam kết chất lượng</a>
            </div>
        </div>

        <div class="two-column-layout mt-2">
            <!-- ================= CỘT TRÁI ================= -->
            <div class="left-column">
                @if ($config->color->picture->count())
                <div class="product-gallery border-box-radius" id="hinh-anh">
                    <!-- Khu vực Slider -->
                    <div class="slider-main popup-gallery">
                        <div class="slide-item" data-mfp-src="/upload/{{ $laptop->picture }}" title="{{ $laptop->name }}">
                            <img class="bk-product-image" src="/upload/{{ $laptop->picture }}" alt="{{$laptop->id}}">
                        </div>
                        @foreach ($config->color->picture->sortBy('position') as $key => $picture)
                        <div class="slide-item" data-mfp-src="/upload/{{ $picture->url }}" title="{{ $laptop->name }}">
                            <img data-src="/upload/{{ $picture->url }}" alt="{{$picture->id}}" class="lazyload" loading="lazy">
                        </div>
                        @endforeach
                    </div>

                    <div class="image-counter">
                        <span id="current-slide">1</span>/<span id="total-slides">{{ $config->color->config->first()->color->first()->picture->count() + 1 }}</span>
                    </div>

                    <!-- Khu vực Ảnh nhỏ (Thumbnail) có tích hợp chống giãn -->
                    @php
                        // Đếm số lượng ảnh: 1 ảnh đại diện + số ảnh slide
                        $thumbCount = 1 + $config->color->picture->count();
                    @endphp
                    
                    <div class="slider-nav {{ $thumbCount <= 4 ? 'few-thumbs' : '' }} mt-2">
                        <div class="thumb-wrapper">
                            <div class="item-thumb special-box" title="Xem điểm nổi bật">
                                <i class="fas fa-star"></i>
                                <span>Nổi bật</span>
                            </div>
                        </div>
                        @foreach ($config->color->picture->sortBy('position') as $key => $picture)
                            <div class="thumb-wrapper">
                                <div class="item-thumb">
                                    <img class="lazyload" loading="lazy" data-src="/upload/{{ $picture->url }}" alt="{{$picture->id}}">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- TABS THÔNG TIN SẢN PHẨM -->
                <div class="product-tabs border-box-radius mt-3" id="thong-so">
                    <div class="tabs-header">
                        @if($config->long_param)
                        <button class="tab-btn active" data-target="specs">Thông tin chi tiết</button>
                        @endif
                        <button class="tab-btn @if(!$config->long_param) active @endif" data-target="info">Thông tin sản phẩm</button>
                        <button class="tab-btn" data-target="reviews">Đánh giá sản phẩm</button>
                        <button class="tab-btn" data-target="qa">Câu hỏi thường gặp</button>
                    </div>
                    
                    <div class="tabs-content">
                        <!-- Tab Thông tin chi tiết với Bảng đã được Style -->
                        @if($config->long_param)
                        <div class="tab-panel active" id="specs">
                            <div class="article-content-inner th-apple-prose" style="padding: 15px;">
                                {!! \App\Support\AppleProseNormalizer::render(method_exists($config, 'tr') ? $config->tr('long_param') : $config->long_param, method_exists($laptop, 'tr') ? $laptop->tr('name') : $laptop->name) !!}
                            </div>
                        </div>
                        @endif

                        <!-- Tab Mô tả -->
                        <div class="tab-panel @if(!$config->long_param) active @endif" id="info">
                            <div class="article-preview-container">
                                <div class="article-content-inner th-apple-prose">
                                    {!! \App\Support\AppleProseNormalizer::render((method_exists($config, 'tr') ? $config->tr('description') : $config->description) ?: (method_exists($laptop, 'tr') ? $laptop->tr('description') : $laptop->description), method_exists($laptop, 'tr') ? $laptop->tr('name') : $laptop->name) !!}
                                </div>
                                <div class="article-fade"></div>
                            </div>
                            <button type="button" class="btn-read-more" onclick="openArticleModal()">
                                Xem thêm bài viết <i class="fas fa-chevron-down"></i>
                            </button>
                        </div>

                        <!-- Tab Đánh giá -->
                        <div class="tab-panel" id="reviews">
                            <div class="product-reviews" style="padding: 0;">
                                <h2>Đánh giá {{ $laptop->name }}</h2>
                                @php $__grTab = $config->genuineReview; @endphp
@if($__grTab->count() > 0)
<div class="review-summary">
    <div class="rating-score"><i class="fa fa-star"></i><div class="score"><span class="score-number">{{ number_format((float) $__grTab->avg('review'), 1) }}</span><span class="score-total">/5</span></div></div>
    <div class="rating-breakdown">
        @for($star = 5; $star >= 1; $star--)
        @php $pct = round(($__grTab->where('review', $star)->count() / $__grTab->count()) * 100); @endphp
        <div class="rating-row"><span class="star-count">{{ $star }}</span><i class="fa fa-star"></i><div class="progress-bar"><div class="progress-fill" style="width: {{ $pct }}%"></div></div><span class="percentage">{{ $pct }}%</span></div>
        @endfor
    </div>
</div>
@else
<p class="text-muted py-2">{{ ui('product.no_reviews_yet', 'Chưa có đánh giá nào cho sản phẩm này. Hãy là người đầu tiên chia sẻ trải nghiệm!') }}</p>
@endif
                                <!-- Danh sách bình luận -->
                                @foreach($config->genuineReview as $review)
                                <div class="comment-list mt-3">
                                    <div class="comment-item">
                                        <div class="avatar">{{ mb_substr($review->name, 0, 1) }}</div>
                                        <div class="comment-content">
                                            <div class="comment-header">
                                                <span class="username">{{ $review->name }}</span>
                                                <div class="comment-stars">
                                                    @for ($i = 0; $i < $review->review; $i++)
                                                        <i class="fas fa-star"></i>
                                                    @endfor
                                                </div>
                                                <span class="separator">•</span>
                                                <span class="time">Ngày {{ date('d/m/Y', strtotime($review->created_at)) }}</span>
                                            </div>
                                            <p class="comment-text">{{ @$review->description }}</p>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Tab Câu hỏi / Hỏi đáp -->
                        @php
                            $smartFaqItems = \App\Support\ProductFaqResolver::resolve($laptop, $config ?? null);
                        @endphp
                        <div class="tab-panel" id="qa">
                            <div class="accordion">
                                @foreach($smartFaqItems as $faqIdx => $faqItem)
                                <div class="accordion-item {{ $faqIdx === 0 ? 'active' : '' }}">
                                    <div class="accordion-header">
                                        <span>{{ $faqItem['question'] }}</span>
                                        <i class="fas fa-chevron-down ml-1"></i>
                                    </div>
                                    <div class="accordion-content">
                                        <div class="accordion-inner">
                                            <div class="p-3 th-apple-prose">
                                                {!! $faqItem['answer_html'] !!}
                                                @if(!empty($faqItem['policy_url']))
                                                <div class="th-faq-more-wrap">
                                                    <a href="{{ $faqItem['policy_url'] }}" target="_blank" rel="noopener" class="th-faq-more-link">
                                                        <span>{{ !empty($faqItem['link_label']) ? $faqItem['link_label'] : ui('common.view_details', 'Xem chi tiết chính sách') }}</span>
                                                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                                    </a>
                                                </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ================= CỘT PHẢI ================= -->
            <div class="right-column">
                <div class="sidebar border-box-radius" id="cau-hinh">
                    <div class="sidebar-content">

                        <div class="fpt-exclusive-badge">
                            <i class="fas fa-shield-check"></i> Phần mềm bản quyền chính hãng
                        </div>

                        <h1 class="fpt-product-title bk-product-name">{{ $laptop->name }}</h1>

                        <div class="fpt-product-meta">
                            <span class="fpt-meta-sku">Mã SP: {{ explode(';', $config->masanpham ?? $laptop->masanpham ?? 'Đang cập nhật')[0] }}</span>
                            <span class="fpt-meta-divider">|</span>
                            
                            <div class="fpt-meta-status">
                                @if ($laptop->status == 1)
                                    <span class="status-pill in-stock" style="font-size: 11px; padding: 2px 6px;">
                                        <i class="fas fa-check-circle"></i> Còn hàng
                                    </span>
                                @else
                                    <span class="status-pill out-of-stock" style="font-size: 11px; padding: 2px 6px;">
                                        <i class="fas fa-times-circle"></i> Tạm hết
                                    </span>
                                @endif
                            </div>

                            @php $__gr = $config->genuineReview; @endphp
                            <span class="fpt-meta-divider">|</span>
                            @if($__gr->count() > 0)
                            <a href="#reviews" class="fpt-meta-rating text-decoration-none js-scroll-reviews" style="color:inherit;"><i class="fa fa-star"></i> {{ number_format((float) $__gr->avg('review'), 1) }} <span>({{ $__gr->count() }} {{ ui('product.reviews_count', 'đánh giá') }})</span></a>
                            @else
                            <a href="#reviews" class="fpt-meta-rating text-decoration-none js-scroll-reviews" style="color:#0159a0;font-weight:500;"><i class="far fa-star" style="color:#94a3b8;"></i> <span>{{ ui('product.write_first_review_short', 'Chưa có đánh giá') }}</span></a>
                            @endif
                        </div>

                        <!-- ======================================================= -->
                        <!-- KHỐI TÙY CHỌN PHẦN MỀM ĐỘNG CHUẨN XÁC                   -->
                        <!-- ======================================================= -->
                        <div class="software-variants mt-3" id="gia-khuyen-mai">
                            
                            <!-- 1. Gói
                            <div class="sv-row">
                                <span class="sv-label">Gói</span>
                                <div class="sv-options">
                                    <a href="#" class="sv-link active">Standard</a>
                                    <a href="#" class="sv-link">Plus</a>
                                    <a href="#" class="sv-link">Premium</a>
                                </div>
                            </div>

                            <div class="sv-row">
                                <span class="sv-label">Số thiết bị</span>
                                <div class="sv-options">
                                    <a href="#" class="sv-link active">1</a>
                                    <a href="#" class="sv-link">3</a>
                                    <a href="#" class="sv-link">5</a>
                                    <a href="#" class="sv-link">10</a>
                                </div>
                            </div>

                            <div class="sv-row">
                                <span class="sv-label">Số năm mua</span>
                                <div class="sv-options">
                                    <label class="sv-radio">
                                        <input type="radio" name="software_years" value="1" checked onchange="updateSoftwarePrice()">
                                        <span>1 năm</span>
                                    </label>
                                    <label class="sv-radio">
                                        <input type="radio" name="software_years" value="2" onchange="updateSoftwarePrice()">
                                        <span>2 năm</span>
                                    </label>
                                </div>
                            </div> -->
                            <div class="th-apple-prose">{!! \App\Support\AppleProseNormalizer::render(method_exists($config, 'tr') ? $config->tr('status_description') : $config->status_description, method_exists($laptop, 'tr') ? $laptop->tr('name') : $laptop->name) !!}</div>
                            <!-- Khối tính tiền động -->
                            @php
                                $swNoGiftVal = (isset($no_gifts) && $no_gifts->count() > 0) ? (int) $no_gifts->first()->price : \App\Support\MerchantPricing::defaultNoGiftAmount();
                                $swMp = \App\Support\MerchantPricing::calculate($config, $laptop, null, $swNoGiftVal);
                                $swOrigPrice = max((float) ($config->price ?? 0), (float) $swMp['base']);
                                $swFinalPrice = $swMp['effective'] > 0 ? $swMp['effective'] : $swOrigPrice;
                                $swPct = ($swOrigPrice > 0 && $swFinalPrice > 0 && $swOrigPrice > $swFinalPrice)
                                    ? (int) round((($swOrigPrice - $swFinalPrice) / $swOrigPrice) * 100)
                                    : 0;
                            @endphp
                            <div class="fpt-price-content mt-4 pt-3" style="border-top: 1px dashed #e5e7eb;">
                                <div class="fpt-price-left">
                                    <div class="fpt-main-price bk-product-price"
                                         data-good-price="{{ isset($config->good_price) ? $config->good_price : 1 }}"
                                         data-base-price="{{ (int) round($swFinalPrice) }}">
                                        {{ number_format($swFinalPrice, 0, ',', '.') }}đ
                                    </div>
                                    <div class="fpt-sub-price" @if($swOrigPrice <= $swFinalPrice) style="display: none;" @endif>
                                        <span class="fpt-original-price" data-base-old-price="{{ (int) round($swOrigPrice) }}">
                                            {{ number_format($swOrigPrice, 0, ',', '.') }}đ
                                        </span>
                                        <span class="fpt-discount-percent" @if($swPct <= 0) style="display: none;" @endif>-{{ $swPct }}%</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Alert Email -->
                            <div class="sv-alert-email">
                                <i class="fas fa-envelope-open-text" style="font-size: 16px;"></i> Nhận key bản quyền qua email trong khoảng 60 giây sau khi thanh toán.
                            </div>
                        </div>
                        <!-- <div class="th-prv-teaser">
    
                            <div class="th-prv-header-banner">
                                <div class="th-prv-header-icon">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <div class="th-prv-header-text">
                                    <div class="th-prv-title">An Tâm - Tiết kiệm - Hiệu Quả</div>
                                    <div class="th-prv-subtitle">Lựa chọn phần mềm tối ưu theo nhu cầu</div>
                                </div>
                            </div>
                            
                            <div class="th-prv-body">
                                
                                <ul class="th-prv-list">
                                    <li class="th-prv-item">
                                        <div class="th-prv-icon th-icon-yellow">
                                            <i class="fas fa-hand-holding-usd"></i>
                                        </div>
                                        <div class="th-prv-text">
                                            <div class="th-prv-item-title">Tư vấn đúng license</span></div>
                                            <div class="th-prv-item-desc">Đề xuất đúng nhu cầu, tối ưu chi phí.</div>
                                        </div>
                                    </li>

                                    <li class="th-prv-item">
                                        <div class="th-prv-icon th-icon-blue">
                                            <i class="fas fa-sync-alt"></i>
                                        </div>
                                        <div class="th-prv-text">
                                            <div class="th-prv-item-title">Báo giá nhanh</div>
                                            <div class="th-prv-item-desc">Phản hồi nhanh chóng, không mất thời gian.</div>
                                        </div>
                                    </li>

                                    <li class="th-prv-item">
                                        <div class="th-prv-icon th-icon-green">
                                            <i class="fas fa-truck-pickup"></i>
                                        </div>
                                        <div class="th-prv-text">
                                            <div class="th-prv-item-title">Triển khai theo mô hình doanh nghiệp</div>
                                            <div class="th-prv-item-desc">Linh hoạt, hiệu quả, đồng hành lâu dài.</div>
                                        </div>
                                    </li>
                                </ul>
                                
                                <a href="/huong-dan-phan-mem-ban-quyen" target="_blank" class="th-prv-btn-new">
                                    Khám Phá Trọn Bộ Hệ Sinh Thái Bảo Vệ <i class="fas fa-arrow-right"></i>
                                </a>

                            </div>
                        </div> -->

                        <div class="b2b-contact-wrapper mt-3">
                            <button type="button" class="btn btn-block p-2 d-flex align-items-center justify-content-center" data-toggle="modal" data-target="#b2bContactModal" style="border: 1px solid #0159a0; background: #f4f9fd; color: #0159a0; border-radius: 5px; font-weight: 600; cursor: pointer; transition: all 0.3s;">
                                <i class="fas fa-building mr-2" style="font-size: 18px;"></i>
                                <div class="text-left">
                                    <div style="font-size: 14px;">BÁO GIÁ CHO DOANH NGHIỆP/DỰ ÁN</div>
                                    <div style="font-size: 11px; font-weight: normal; color: #555;">Hỗ trợ cấp phép số lượng lớn, đầy đủ VAT</div>
                                </div>
                            </button>
                        </div>
                        

                        <!-- ======================================================= -->
                        <!-- KHỐI NÚT MUA HÀNG & LIÊN HỆ                             -->
                        <!-- ======================================================= -->
                        <div class="purchase-action-wrapper mt-4">
                            {{ csrf_field() }}
                            @if ($laptop->status == 1)
                                <div style="display: flex; gap: 10px; width: 100%;">
                                    <button type="button" class="btn-add-cart" onClick="onAddToCart({{ $config->id }}, this)">
                                        <strong><i class="fas fa-cart-plus"></i> THÊM VÀO GIỎ</strong>
                                        <span>Thêm để mua tiếp</span>
                                    </button>

                                    <button type="button" class="btn-buy-now" style="flex: 1; margin-bottom: 0;" onClick="onSubmitCart({{ $config->id }})">
                                        MUA NGAY
                                        <span>Giao key tự động</span>
                                    </button>
                                </div>
                            @else
                                <button class="btn-buy-now" style="background: #95a5a6; border-color: #7f8c8d; cursor: not-allowed;" disabled>
                                    ĐÃ HẾT HÀNG
                                    <span>Vui lòng tham khảo sản phẩm khác</span>
                                </button>
                            @endif
                        </div>

                        <a href="https://zalo.me/{{ $laptop->telephone ? $laptop->telephone->zalo : '1414521354870825817' }}" target="_blank" class="chat_zalo mt-2" style="text-decoration: none;">
                            <img loading="lazy" src="/templates/laptopre/assets/images/zalo.png" alt="zalo-icon" class="zalo-icon-img">
                            <span>Chat để được tư vấn ngay (8:00 - 20:00) <i class="fas fa-long-arrow-alt-right ml-1"></i></span>
                        </a>

                    </div>
                </div>

                <!-- KHỐI SẢN PHẨM ĐÃ XEM -->
                <div class="viewed-products-section border-box-radius mt-3" id="daxem">
                    <div class="viewed-header-compact">
                        <h3 class="v-title">Sản phẩm đã xem</h3>
                        <a href="javascript:void(0)" class="v-clear-history" onclick="clearViewedHistory('all')">Xóa lịch sử</a>
                    </div>
                    @if(session()->has('view_products') && count(session()->get('view_products')) > 0)
                    <div class="viewed-products-slider compact-slider">
                        @foreach(session()->get('view_products') as $product)
                        @continue(!is_object($product) || ($product instanceof \__PHP_Incomplete_Class) || empty($product->slug) || empty($product->type))
                        <div class="v-product-card-compact">
                            <div class="v-card-inner">
                                <a href="{{ route('laptop.laptop.detail', ['type' => $product->type, 'detail' => $product->slug]) }}" class="v-product-link-compact">
                                    <div class="v-product-img-compact">
                                        <img loading="lazy" src="/upload/{{ $product->picture }}" alt="{{ $product->name }}">
                                    </div>
                                    <div class="v-product-info-compact">
                                        <h4 class="v-product-name-compact">{{ $product->name }}</h4>
                                        <div class="v-price-new-compact">{{ number_format($product->min_price, 0, ',', '.') }}đ</div>
                                    </div>
                                </a>
                                <button class="v-btn-remove" title="Xóa khỏi lịch sử" onclick="clearViewedHistory({{ $product->id }}, this)">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>

            </div>
        </div>
        
        <!-- CÁC SẢN PHẨM CÙNG MỨC GIÁ -->
        @if($sameLaptops && $sameLaptops->count())
        <div class="related-products border-box-radius mt-3" id="cungdong">
            <h2>Phần mềm gợi ý cho bạn</h2>
            <div class="product-grid" id="related-products">
                @foreach ($sameLaptops as $product)
                    @php
                        $firstColor = $product->color ? ($product->color->where('active', 1)->first() ?? $product->color->first()) : null;
                        $activeConfig = ($firstColor && $firstColor->config) ? ($firstColor->config->where('active', 1)->first() ?? $firstColor->config->first()) : null;
                    @endphp
                    @if ($activeConfig)
                        @include('layout.product-card', [
                            'product' => $product,
                            'cardColor' => $firstColor,
                            'activeConfig' => $activeConfig,
                            'cardImage' => $product->picture,
                        ])
                    @endif
                @endforeach
            </div>
        </div>
        @endif

        <div class="features-section border-box-radius mt-3" id="thuonghieu">
            <div class="features-grid">
                <div class="feature-item">
                    <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/thuonghieu.png" alt="Icon"></div>
                    <div class="feature-text">
                        <p class="feature-title">Phần mềm chính hãng</p>
                        <p class="feature-desc">Kích hoạt chuẩn, an toàn tuyệt đối</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/giao-hang.png" alt="Icon"></div>
                    <div class="feature-text">
                        <p class="feature-title">Giao dịch siêu tốc</p>
                        <p class="feature-desc">Nhận mã qua Email chỉ 30 giây</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/chat-luong.png" alt="Icon"></div>
                    <div class="feature-text">
                        <p class="feature-title">Hỗ trợ kỹ thuật 24/7</p>
                        <p class="feature-desc">Cài đặt trực tuyến qua Ultraviewer</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/doi-tra.png" alt="Icon"></div>
                    <div class="feature-text">
                        <p class="feature-title">Hóa đơn VAT đầy đủ</p>
                        <p class="feature-desc">Pháp lý chuẩn xác cho doanh nghiệp</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- MODAL B2B -->
<div class="modal fade" id="b2bContactModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered" role="document">
        <div class="modal-content">
            
            <!-- HEADER CỐ ĐỊNH -->
            <div class="modal-header">
                <div class="th-b2b-head-left">
                    <div class="th-b2b-head-icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <div class="th-b2b-head-text">
                        <h5>Nhận Báo Giá Doanh Nghiệp</h5>
                        <p>Cam kết giá tốt nhất - Phản hồi trong 15 phút</p>
                    </div>
                </div>
                <!-- Nút close nằm gọn góc phải -->
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff">
                    <span aria-hidden="true">× <span class="close-css">Đóng</span></span>
                </button>
            </div>
            
            <!-- FORM BẮT ĐẦU TỪ ĐÂY (Giữ nguyên ID, method, name) -->
            <form action="#" method="POST" id="formB2bContact" style="margin:0;">
                {{ csrf_field() }}
                <input type="hidden" name="config_id" value="{{ $config->id }}">
                
                <div class="modal-body">
                    
                    <!-- 1. KHỐI LIÊN HỆ NHANH (BENTO LITE) -->
                    <div class="th-b2b-branch-wrap">
                        <div class="th-b2b-branch-title">
                            <i class="fas fa-headset"></i> Hỗ trợ khẩn cấp qua 4 chi nhánh
                        </div>
                        
                        <div class="th-b2b-branch-grid">
                            <!-- Hà Nội -->
                            <div class="th-b2b-card">
                                <div class="th-b2b-card-name"><i class="fas fa-map-marker-alt"></i> Hà Nội (Thái Hà)</div>
                                <div class="th-b2b-actions">
                                    <a href="tel:0969936777" class="th-b2b-btn-act call"><i class="fas fa-phone-alt"></i> 096 993 6777</a>
                                    <a href="https://zalo.me/0969936777" target="_blank" class="th-b2b-btn-act zalo">
                                        <img alt="Zalo" loading="lazy" src="/templates/laptopre/assets/images/zalo.png" width="13px" style="margin:0"> Zalo
                                    </a>
                                </div>
                            </div>
                            <!-- TP.HCM -->
                            <div class="th-b2b-card">
                                <div class="th-b2b-card-name"><i class="fas fa-map-marker-alt"></i> TP.HCM (Tân Bình)</div>
                                <div class="th-b2b-actions">
                                    <a href="tel:0345674889" class="th-b2b-btn-act call"><i class="fas fa-phone-alt"></i> 0345 674 889</a>
                                    <a href="https://zalo.me/0345674889" target="_blank" class="th-b2b-btn-act zalo">
                                        <img alt="Zalo" loading="lazy" src="/templates/laptopre/assets/images/zalo.png" width="13px" style="margin:0"> Zalo
                                    </a>
                                </div>
                            </div>
                            <!-- Đà Nẵng 1 -->
                            <div class="th-b2b-card">
                                <div class="th-b2b-card-name"><i class="fas fa-map-marker-alt"></i> Đà Nẵng (Hàm Nghi)</div>
                                <div class="th-b2b-actions">
                                    <a href="tel:0949121368" class="th-b2b-btn-act call"><i class="fas fa-phone-alt"></i> 0949 12 1368</a>
                                    <a href="https://zalo.me/0949121368" target="_blank" class="th-b2b-btn-act zalo">
                                        <img alt="Zalo" loading="lazy" src="/templates/laptopre/assets/images/zalo.png" width="13px" style="margin:0"> Zalo
                                    </a>
                                </div>
                            </div>
                            <!-- Đà Nẵng 2 -->
                            <div class="th-b2b-card">
                                <div class="th-b2b-card-name"><i class="fas fa-map-marker-alt"></i> Đà Nẵng (Thái Thị Bôi)</div>
                                <div class="th-b2b-actions">
                                    <a href="tel:0968886363" class="th-b2b-btn-act call"><i class="fas fa-phone-alt"></i> 096 888 63 63</a>
                                    <a href="https://zalo.me/0968886363" target="_blank" class="th-b2b-btn-act zalo">
                                        <img alt="Zalo" loading="lazy" src="/templates/laptopre/assets/images/zalo.png" width="13px" style="margin:0"> Zalo
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- NÚT XEM QUYỀN LỢI -->
                    <a href="https://laptopre.vn/ban-hang-doanh-nghiep" target="_blank" class="th-b2b-premium-link">
                        <i class="fas fa-medal"></i> Xem quyền lợi dành riêng cho Doanh nghiệp & Đại lý
                    </a>

                    <!-- ĐƯỜNG PHÂN CÁCH -->
                    <div class="th-b2b-divider">
                        <span>Hoặc điền form tư vấn</span>
                    </div>
                    
                    <!-- 2. KHỐI NHẬP LIỆU FORM -->
                    @php
                        $b2bCust = \App\Model\StoreCustomer::currentFromSession();
                        $b2bGenderVal = ($b2bCust && $b2bCust->gender === 0) ? 'Chị' : 'Anh';
                        $b2bFullnameVal = $b2bCust ? (string) ($b2bCust->name ?? '') : (string) session()->get('current_customer_name', '');
                        $b2bPhoneVal = ($b2bCust && $b2bCust->hasRealPhone()) ? (string) $b2bCust->phone_number : '';
                        $b2bCompanyVal = $b2bCust ? (string) ($b2bCust->company ?? '') : '';
                        $b2bTaxVal = $b2bCust ? (string) ($b2bCust->masothue ?? '') : '';
                        $b2bEmailVal = $b2bCust ? (string) ($b2bCust->email ?? '') : '';
                    @endphp
                    <div class="th-form-radio-row">
                        <span class="th-radio-label">Danh xưng:</span>
                        <label class="th-radio-wrap">
                            <input type="radio" name="gender" value="Anh" {{ $b2bGenderVal === 'Anh' ? 'checked' : '' }}>
                            <span>Anh</span>
                        </label>
                        <label class="th-radio-wrap">
                            <input type="radio" name="gender" value="Chị" {{ $b2bGenderVal === 'Chị' ? 'checked' : '' }}>
                            <span>Chị</span>
                        </label>
                    </div>

                    <div class="th-form-grid">
                        <div class="th-input-group">
                            <input type="text" name="fullname" class="th-input" placeholder="Họ và tên (*)" value="{{ $b2bFullnameVal }}" required>
                            <i class="far fa-user"></i>
                        </div>
                        <div class="th-input-group">
                            <input type="tel" name="phone" class="th-input" placeholder="Số điện thoại (*)" value="{{ $b2bPhoneVal }}" required>
                            <i class="fas fa-phone-alt"></i>
                        </div>
                    </div>

                    <div class="th-input-group">
                        <input type="text" name="company" class="th-input" placeholder="Tên Công ty / Tổ chức (Tùy chọn)" value="{{ $b2bCompanyVal }}">
                        <i class="far fa-building"></i>
                    </div>

                    <div class="th-input-group">
                        <input type="text" name="masothue" class="th-input" placeholder="Mã số thuế (Tùy chọn)" value="{{ $b2bTaxVal }}">
                        <i class="fas fa-hashtag"></i>
                    </div>

                    <div class="th-input-group">
                        <input type="email" name="email" class="th-input" placeholder="Email nhận báo giá (Tùy chọn)" value="{{ $b2bEmailVal }}">
                        <i class="far fa-envelope"></i>
                    </div>
                    
                    <div class="th-input-group">
                        <textarea name="note" class="th-input th-textarea" rows="2" placeholder="Ghi chú (VD: Cần mua phần mềm office, cần xuất VAT...)"></textarea>
                        <i class="far fa-comment-dots"></i>
                    </div>

                    <!-- NÚT GỬI & SECURITY TEXT -->
                    <button type="button" class="th-submit-btn" onclick="SubmitCustomerRegister()">
                        <i class="far fa-paper-plane"></i> GỬI YÊU CẦU NGAY
                    </button>
                    
                    <div class="th-secure-text">
                        <i class="fas fa-shield-alt"></i> Thông tin được cam kết bảo mật tuyệt đối.
                    </div>
                    
                </div>
            </form>
        </div>
    </div>
</div>

<style>#b2bContactModal *{box-sizing:border-box}#b2bContactModal .modal-content{border-radius:20px;border:none;overflow:hidden;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);background:none}#b2bContactModal .modal-header{background:linear-gradient(90deg,#004DE6,#005CFF);padding:16px 20px;border-bottom:none;display:flex;align-items:center;justify-content:space-between;position:relative;overflow:hidden}#b2bContactModal .modal-header::before{content:'';position:absolute;top:-50%;right:10%;width:150px;height:150px;background:#ffffff;opacity:0.1;border-radius:50%;filter:blur(30px);pointer-events:none}.th-b2b-head-left{display:flex;align-items:center;gap:12px;position:relative;z-index:2}.th-b2b-head-icon{width:44px;height:44px;border-radius:12px;background:rgba(255,255,255,0.15);color:#ffffff;display:flex;align-items:center;justify-content:center;font-size:20px;backdrop-filter:blur(4px);border:1px solid rgba(255,255,255,0.2);box-shadow:0 2px 4px rgba(0,0,0,0.05)}.th-b2b-head-text h5{color:#ffffff;font-size:18px;font-weight:800;margin:0 0 2px 0;text-transform:uppercase;letter-spacing:-0.5px}.th-b2b-head-text p{color:#dbeafe;font-size:12px;font-weight:500;margin:0}#b2bContactModal .close-btn{width:32px;height:32px;border-radius:50%;background:rgba(0,0,0,0.15);color:#ffffff;border:none;display:flex;align-items:center;justify-content:center;font-size:16px;cursor:pointer;transition:all 0.3s ease;position:relative;z-index:2;outline:none !important}#b2bContactModal .close-btn:hover{background:#ffffff;color:#005CFF}#b2bContactModal .modal-body{padding:20px;background:#ffffff;overflow-y:auto;max-height:calc(100vh - 120px)}#b2bContactModal .modal-body::-webkit-scrollbar{width:6px}#b2bContactModal .modal-body::-webkit-scrollbar-thumb{background:#cbd5e1;border-radius:10px}.th-b2b-branch-wrap{background:#F8FAFC;border:1px solid #e2e8f0;border-radius:16px;padding:16px;margin-bottom:20px}.th-b2b-branch-title{font-size:13px;font-weight:800;color:#0F172A;text-transform:uppercase;display:flex;align-items:center;gap:6px;margin-bottom:12px}.th-b2b-branch-title i{color:#005CFF;font-size:14px}.th-b2b-branch-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:12px}.th-b2b-card{background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:12px;transition:all 0.2s ease}.th-b2b-card:hover{border-color:#bfdbfe;box-shadow:0 4px 12px rgba(0,92,255,0.05)}.th-b2b-card-name{font-size:13px;font-weight:700;color:#0F172A;margin-bottom:8px;display:flex;align-items:center;gap:6px}.th-b2b-card-name i{color:#94a3b8;font-size:12px}.th-b2b-actions{display:grid;grid-template-columns:1fr 1fr;gap:8px}.th-b2b-btn-act{display:flex;align-items:center;justify-content:center;gap:4px;padding:8px 4px;border-radius:8px;font-size:12px;font-weight:700;text-decoration:none !important;transition:all 0.2s ease;border:1px solid transparent}.th-b2b-btn-act.call{background:#eff6ff;color:#005CFF}.th-b2b-btn-act.call:hover{background:#005CFF;color:#ffffff}.th-b2b-btn-act.zalo{background:#ffffff;color:#0068FF;border-color:#e2e8f0}.th-b2b-btn-act.zalo:hover{background:#F0F7FF;border-color:#0068FF}.th-b2b-premium-link{display:flex;align-items:center;justify-content:center;gap:8px;background:#F8FAFC;border:1px solid #e2e8f0;color:#0F172A;font-size:13px;font-weight:700;padding:12px;border-radius:99px;text-decoration:none !important;margin-bottom:20px;transition:all 0.3s ease}.th-b2b-premium-link i{color:#005CFF;transition:transform 0.3s}.th-b2b-premium-link:hover{background:#eff6ff;border-color:#005CFF;color:#005CFF !important}.th-b2b-premium-link:hover i{transform:scale(1.2)}.th-b2b-divider{display:flex;align-items:center;text-align:center;margin-bottom:20px}.th-b2b-divider::before,.th-b2b-divider::after{content:'';flex:1;border-bottom:1px dashed #cbd5e1}.th-b2b-divider span{padding:0 12px;font-size:11px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.5px}.th-form-radio-row{display:flex;align-items:center;gap:20px;margin-bottom:16px}.th-radio-label{font-size:14px;font-weight:700;color:#0F172A}.th-radio-wrap{display:flex;align-items:center;gap:6px;cursor:pointer}.th-radio-wrap span{font-size:14px;color:#475569;font-weight:500;transition:color 0.2s}.th-radio-wrap:hover span{color:#0F172A}.th-radio-wrap input[type="radio"]{width:18px;height:18px;margin:0;accent-color:#005CFF;cursor:pointer}.th-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px}.th-input-group{position:relative;margin-bottom:12px}.th-input-group i{position:absolute;top:50%;left:14px;transform:translateY(-50%);color:#94a3b8;font-size:14px;transition:color 0.3s ease;pointer-events:none}.th-input-group textarea ~ i{top:20px}.th-input{width:100%;height:44px;background:#F1F5F9;border:1px solid transparent;border-radius:12px;padding:0 16px 0 40px;font-size:16px !important;color:#0F172A;font-weight:500;transition:all 0.3s ease}.th-input::placeholder{color:#94a3b8;font-weight:400;font-size:14px}.th-textarea{height:auto;padding-top:12px;resize:none}.th-input:focus{background:#ffffff;border-color:#005CFF;box-shadow:0 0 0 3px rgba(0,92,255,0.1);outline:none}.th-input:focus ~ i{color:#005CFF}.th-submit-btn{width:100%;height:48px;background:#005CFF;color:#ffffff;border:none;border-radius:12px;font-size:15px;font-weight:800;text-transform:uppercase;display:flex;align-items:center;justify-content:center;gap:8px;cursor:pointer;transition:all 0.3s ease;margin-top:8px;outline:none !important}.th-submit-btn:hover{background:#004DE6;box-shadow:0 8px 24px -6px rgba(0,92,255,0.4);transform:translateY(-2px)}.th-secure-text{text-align:center;font-size:12px;color:#16A34A;font-weight:600;margin-top:12px;display:flex;align-items:center;justify-content:center;gap:6px}@media (max-width:767px){#b2bContactModal .modal-header{padding:16px}#b2bContactModal .modal-body{padding:16px;max-height:calc(100vh - 80px)}.th-b2b-head-text h5{font-size:16px}.th-b2b-head-text p{font-size:11px}.th-b2b-branch-grid{grid-template-columns:1fr;gap:12px}.th-form-grid{grid-template-columns:1fr;gap:0}.th-b2b-premium-link{font-size:12px;padding:10px}}</style>
<!-- Modal đọc bài viết (Ẩn) -->
<div class="article-modal-overlay" id="articleModal">
    <div class="article-modal-box">
        <div class="article-modal-header">
            <h3><i class="fas fa-newspaper"></i> Thông tin sản phẩm</h3>
            <button type="button" class="btn-close-article" onclick="closeArticleModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="article-modal-body th-apple-prose">
            {!! \App\Support\AppleProseNormalizer::render((method_exists($config, 'tr') ? $config->tr('description') : $config->description) ?: (method_exists($laptop, 'tr') ? $laptop->tr('description') : $laptop->description), method_exists($laptop, 'tr') ? $laptop->tr('name') : $laptop->name) !!}
        </div>
    </div>
</div>

@stop

@section('footer')
    <!-- THƯ VIỆN GỐC TỪ BẠN -->
    {{-- Đã nạp bản .min.js (defer) ở header/footer --}}
    {{-- Đã nạp bản .min.js (defer) ở header/footer --}}

    <!-- SCRIPT CHỨC NĂNG CHÍNH MỚI CHO PHẦN MỀM -->
    <script>
        // =========================================================
        // 1. JS TÍNH GIÁ TIỀN NHÂN THEO SỐ NĂM
        // =========================================================
        function updateSoftwarePrice() {
            let mainPriceEl = document.querySelector('.fpt-main-price');
            let oldPriceEl = document.querySelector('.fpt-original-price');

            if (!mainPriceEl) return;

            let baseNewPrice = parseInt(mainPriceEl.getAttribute('data-base-price')) || 0;
            let yearInput = document.querySelector('input[name="software_years"]:checked');
            let years = yearInput ? parseInt(yearInput.value) : 1;

            // THÊM DÒNG NÀY: Lưu giá trị "Số năm" vào bộ nhớ tạm của trình duyệt
            sessionStorage.setItem('software_selected_years', years);

            let finalNewPrice = baseNewPrice * years;
            mainPriceEl.innerText = new Intl.NumberFormat('vi-VN').format(finalNewPrice) + 'đ';

            if (oldPriceEl) {
                let baseOldPrice = parseInt(oldPriceEl.getAttribute('data-base-old-price')) || 0;
                if (baseOldPrice > 0) {
                    let finalOldPrice = baseOldPrice * years;
                    oldPriceEl.innerText = new Intl.NumberFormat('vi-VN').format(finalOldPrice) + 'đ';
                }
            }
        }

        // =========================================================
        // 2. TẠO PAYLOAD CHỨA GIÁ CẬP NHẬT VÀ GHI CHÚ GỬI GIỎ HÀNG
        // =========================================================
        function getSoftwarePayload(idConfig) {
            let yearInput = document.querySelector('input[name="software_years"]:checked');
            let years = yearInput ? parseInt(yearInput.value) : 1;
            
            // Đọc giá trị đang hiển thị trên web (đã nhân)
            let mainPriceEl = document.querySelector('.fpt-main-price');
            let calculatedPrice = mainPriceEl ? parseInt(mainPriceEl.innerText.replace(/[^\d]/g, '')) : 0;
            
            return {
                _token: $('input[name="_token"]').val() || $('meta[name="csrf-token"]').attr('content'),
                main_config_id: idConfig,
                software_years: years,
                calculated_price: calculatedPrice, // Truyền giá mới lên backend
                note: `Khách hàng chọn mua gói phần mềm thời hạn: ${years} năm.` // Tạo ghi chú tự động
            };
        }

        // =========================================================
        // 3. KHỞI TẠO NGUYÊN BẢN CỦA BẠN (SLIDER ẢNH & POPUP)
        // =========================================================
        $(document).ready(function () {
            
            // Xử lý Slider gốc
            var $sliderMain =$('.slider-main');
            var $sliderNav =$('.slider-nav');

            if ($sliderMain.length) {
                $('#total-slides').text($sliderMain.children('.slide-item').length);

                $sliderMain.slick({
                    slidesToShow: 1,
                    slidesToScroll: 1,
                    arrows: true,
                    fade: false,
                    infinite: false, 
                    asNavFor: '.slider-nav',
                    prevArrow: '<div class="slick-prev"><i class="fas fa-chevron-left"></i></div>',
                    nextArrow: '<div class="slick-next"><i class="fas fa-chevron-right"></i></div>'
                });

                // Đếm số thumb hiện tại để set thuộc tính show cho Slider Nav
                var thumbCount = $sliderNav.children('.thumb-wrapper').length;
                var showThumbs = thumbCount < 4 ? thumbCount : 4;

                $sliderNav.slick({
                    slidesToShow: showThumbs, 
                    slidesToScroll: 1,
                    asNavFor: '.slider-main',
                    dots: false,
                    arrows: thumbCount > 4, // Chỉ hiện mũi tên nếu ảnh nhiều hơn 4
                    centerMode: false,
                    infinite: false, 
                    focusOnSelect: true,
                    prevArrow: '<div class="slick-prev"><i class="fas fa-chevron-left"></i></div>',
                    nextArrow: '<div class="slick-next"><i class="fas fa-chevron-right"></i></div>',
                    responsive: [
                        { breakpoint: 1024, settings: { slidesToShow: showThumbs, arrows: false } },
                        { breakpoint: 768, settings: { slidesToShow: showThumbs < 4 ? showThumbs : 4, arrows: false } }
                    ]
                });

                $sliderMain.on('beforeChange', function (event, slick, currentSlide, nextSlide) {$('#current-slide').text(nextSlide + 1);
                });

                $sliderMain.magnificPopup({
                    delegate: '.slide-item:not(.slick-cloned)',
                    type: 'image',
                    tLoading: 'Đang tải...',
                    mainClass: 'mfp-img-mobile mfp-fade',
                    fixedContentPos: true, 
                    fixedBgPos: true,
                    gallery: {
                        enabled: true,
                        navigateByImgClick: true,
                        preload: [0, 1],
                        tCounter: '<span class="mfp-counter">%curr% / %total%</span>'
                    },
                    callbacks: {
                        elementParse: function (item) {
                            item.src = item.el.attr('data-mfp-src');
                        },
                        open: function() {
                            this.stScrollPos = window.pageYOffset;
                            $('html, body').css({
                                overflow: 'hidden',
                                position: 'fixed',
                                top: `-${this.stScrollPos}px`,
                                width: '100%'
                            });
                        },
                        close: function() {
                            $('html, body').css({
                                overflow: '',
                                position: '',
                                top: '',
                                width: ''
                            });
                            window.scrollTo(0, this.stScrollPos);
                        }
                    }
                });
            }

            // Slider Lịch sử
            if ($('.compact-slider').length) {$('.compact-slider').slick({
                    slidesToShow: 2, slidesToScroll: 1, autoplay: false, arrows: true, dots: false, infinite: false,
                    prevArrow: '<button type="button" class="slick-prev"></button>',
                    nextArrow: '<button type="button" class="slick-next"></button>',
                    responsive: [{ breakpoint: 768, settings: { slidesToShow: 1.2, arrows: false } }]
                });
            }
        });

        // =========================================================
        // 4. TABS & ACCORDION
        // =========================================================
        document.addEventListener('DOMContentLoaded', function() {
            let savedYears = sessionStorage.getItem('software_selected_years');
            if(savedYears) {
                let radioToSelect = document.querySelector(`input[name="software_years"][value="${savedYears}"]`);
                if(radioToSelect) {
                    radioToSelect.checked = true;
                }
            }

            // Gọi hàm tính tiền để nó lấy giá trị vừa được checked ở trên
            updateSoftwarePrice();
            
            const tabBtns = document.querySelectorAll('.tab-btn');
            const tabPanels = document.querySelectorAll('.tab-panel');
            tabBtns.forEach(btn => {
                btn.addEventListener('click', function () {
                    tabBtns.forEach(b => b.classList.remove('active'));
                    tabPanels.forEach(p => p.classList.remove('active'));
                    this.classList.add('active');
                    document.getElementById(this.getAttribute('data-target')).classList.add('active');
                });
            });

            const accHeaders = document.querySelectorAll('.accordion-header');
            accHeaders.forEach(header => {
                header.addEventListener('click', function () {
                    this.parentElement.classList.toggle('active');
                });
            });
        });

        // =========================================================
        // 5. AJAX MUA HÀNG & GIỎ HÀNG (TRUYỀN GHI CHÚ BẢN QUYỀN)
        // =========================================================
        function onSubmitCart(idConfig) {
            let payload = getSoftwarePayload(idConfig);

            let $btn =$('.btn-buy-now');
            let originalHtml = $btn.html();$btn.html('<div style="font-size: 15px; font-weight: bold;"><i class="fas fa-spinner fa-spin"></i> Đang xử lý...</div>').css('pointer-events', 'none');

            $.ajax({
                url: '/cart/buy-now', 
                type: 'POST', data: payload,
                success: function(res) {
                    if(res.success && res.redirect_url) window.location.href = res.redirect_url;
                    else { alert('Có lỗi xảy ra khi thêm giỏ hàng!'); $btn.html(originalHtml).css('pointer-events', 'auto'); }
                },
                error: function() {
                    alert("Lỗi kết nối máy chủ. Vui lòng thử lại!");
                    $btn.html(originalHtml).css('pointer-events', 'auto');
                }
            });
        }

        function onAddToCart(idConfig, btnElement) {
            let payload = getSoftwarePayload(idConfig);
            payload.is_ajax_add = 1; 

            let $btn =$(btnElement);
            let originalHtml = $btn.html(); 
            
            $btn.prop('disabled', true).css('pointer-events', 'none');$btn.html('<strong><i class="fas fa-spinner fa-spin"></i> ĐANG THÊM...</strong><span>Vui lòng đợi</span>');

            $.ajax({
                url: '/cart/buy-now', 
                type: 'POST', data: payload,
                success: function(res) {
                    if(res.success) {
                        $btn.html('<strong><i class="fas fa-check text-success"></i> ĐÃ THÊM</strong><span class="text-success">Vào giỏ hàng</span>');
                        let $cartCountEl =$('.th-cart-count');
                        $cartCountEl.text(res.total_items ? res.total_items : (parseInt($cartCountEl.first().text()) || 0) + 1);
                        setTimeout(() => { $btn.html(originalHtml).prop('disabled', false).css('pointer-events', 'auto'); }, 2000);
                    } else {
                        alert('Có lỗi xảy ra!'); $btn.html(originalHtml).prop('disabled', false).css('pointer-events', 'auto');
                    }
                },
                error: function() {
                    alert("Lỗi kết nối máy chủ!"); $btn.html(originalHtml).prop('disabled', false).css('pointer-events', 'auto');
                }
            });
        }

        // =========================================================
        // 6. CÁC HÀM TIỆN ÍCH KHÁC (B2B, Lịch sử, Modal)
        // =========================================================
        function SubmitCustomerRegister() {
            let form = $('#formB2bContact');
            let name = form.find('input[name="fullname"]').val().trim();
            let phone = form.find('input[name="phone"]').val().trim();
            if (!name || phone.length < 9) { alert('Vui lòng nhập đủ Họ tên và SĐT!'); return; }
            
            let btn = form.find('button');
            let oldText = btn.text();
            btn.prop('disabled', true).text('ĐANG GỬI...');

            $.ajax({
                url: "{{ route('ajax.b2b.contact') }}", type: 'POST', data: form.serialize(),
                success: function(res) {
                    alert(res.message || 'Gửi yêu cầu thành công!');
                    form[0].reset(); $('#b2bContactModal').modal('hide');
                    btn.prop('disabled', false).text(oldText);
                },
                error: function() { alert('Lỗi kết nối mạng!'); btn.prop('disabled', false).text(oldText); }
            });
        }

        function openArticleModal() {
            const modal = document.getElementById('articleModal');
            modal.style.display = 'flex'; setTimeout(() => modal.classList.add('show'), 10);
            document.body.style.overflow = 'hidden'; 
        }
        function closeArticleModal() {
            const modal = document.getElementById('articleModal');
            modal.classList.remove('show'); setTimeout(() => modal.style.display = 'none', 300);
            document.body.style.overflow = ''; 
        }

        function clearViewedHistory(id, btn) {
            if (id === 'all') $('#daxem').fadeOut(300);
            else $(btn).closest('.v-product-card-compact').fadeOut(300, function(){ $(this).remove(); });$.get('/laptopre/xoa-lich-su', {id: id});
        }
    </script>
    @include('laptop.partials.mobile-sticky-nav-script')
@stop

@section('header')
    @php
        $description =$laptop->description ?? 'Phần mềm bản quyền chính hãng';
        $imageArray = [url('/upload/' . $laptop->picture)];$currentPrice = $config->price_promotion ?: $config->price;
    @endphp
    <title>{{ $laptop->name }}</title>
    <meta name="description" content='{!! strip_tags($description) !!}' />
    <meta property="og:title" content="{!! $laptop->name !!}" />
    <meta property="og:description" content='{!! strip_tags($description) !!}' />
    <meta property="og:image" content="{{ url('/upload/' . $laptop->picture) }}" />
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/detail-pc.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/slide.css') }}">
@stop

@section('dynamic')
    <script>
    dataLayer.push({
        'event': 'view_detail',
        'remarketing_data': {      
            'ecomm_prodid': '{{ $laptop->id }}',
            'ecomm_pagetype': 'product',
            'ecomm_totalvalue': {{ $currentPrice }}
        }
    });
    </script>
@endsection