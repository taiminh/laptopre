@extends('templates.laptop.master')
@push('preload')
    @if(!empty($laptop->picture))
    <link rel="preload" as="image" href="/upload/{{ $laptop->picture }}" fetchpriority="high">
    @endif
@endpush
@section('content')
        <main class="main-content">
            <div class="container p-0">
                <nav class="breadcrumb" aria-label="breadcrumb">
                    <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
                    <span class="separator">›</span>
                    @if($laptop->type == 'laptop')
                        @if ($laptop->parameter->where('slug_value', 'laptop-moi')->first())
                        <a href="{{ locale_url('/laptop-moi') }}">{{ ui('product.laptop_new_page', 'Laptop mới') }}</a>
                        @elseif ($laptop->parameter->where('slug_value', 'laptop-moi-nhap-khau')->first())
                        <a href="{{ locale_url('/laptop-moi-nhap-khau') }}">{{ ui('product.laptop_new_imported', 'Laptop mới nhập khẩu') }}</a>
                        @elseif  ($laptop->parameter->where('slug_value', 'laptop-moi-chinh-hang')->first())
                        <a href="{{ locale_url('/laptop-moi-chinh-hang') }}">{{ ui('product.laptop_new_official', 'Laptop mới chính hãng') }}</a>
                        @elseif ($laptop->parameter->where('slug_value', 'laptop-cu-re-hon-toi-70')->first())
                        <a href="{{ locale_url('/laptop-cu') }}">{{ ui('home.cat_laptop_used', 'Laptop cũ') }}</a>
                        @endif
                    @else
                        @php
                            $category = App\Model\Category::withTranslation()->where('slug', 'like', $laptop->type)->first();
                        @endphp
                        <a href="{{ locale_url('/' . $laptop->type) }}">{{ $category ? $category->tr('name') : $laptop->type }}</a>
                    @endif
                    @if ($laptop->parameter->where('slug_name', 'hang-san-xuat')->first())
                        @if($laptop->parameter->where('slug_value', 'laptop-cu-re-hon-toi-70')->first())
                        <span class="separator">›</span>
                        <a href="{{ locale_url('/' . (@$category->slug ?? $laptop->type) . '-' . $laptop->parameter->where('slug_name', 'hang-san-xuat')->first()->slug_value . '-cu') }}">{{ @$category ? $category->tr('name') : 'Laptop' }} {{ $laptop->parameter->where('slug_name', 'hang-san-xuat')->first()->tr('value') }}</a>
                        @else
                        <span class="separator">›</span>
                        <a href="{{ locale_url('/' . (@$category->slug ?? $laptop->type) . '-' . $laptop->parameter->where('slug_name', 'hang-san-xuat')->first()->slug_value) }}">{{ @$category ? $category->tr('name') : 'Laptop' }} {{ $laptop->parameter->where('slug_name', 'hang-san-xuat')->first()->tr('value') }}</a>
                        @endif
                    @endif
                </nav>

                @php
                    $hasGallerySection = $config->color && $config->color->picture && $config->color->picture->count() > 0;

                    if (isset($upsaleGroups) && $upsaleGroups->count() > 0) {
                        $upsaleGroups = $upsaleGroups->map(function ($groupItems) {
                            return $groupItems->filter(function ($item) {
                                if (empty($item->countdown_at)) {
                                    return true; // Rỗng = Luôn hiển thị khi active
                                }
                                try {
                                    return \Carbon\Carbon::parse($item->countdown_at)->isFuture();
                                } catch (\Exception $e) {
                                    return true;
                                }
                            })->values();
                        })->filter(function ($groupItems) {
                            return $groupItems->count() > 0;
                        });
                    }
                    $hasAnyCombo = isset($upsaleGroups) && $upsaleGroups->count() > 0;

                    $allPolicies = [];
                    for ($i = 1; $i <= 6; $i++) {
                        $title = $laptop->{'p_title' . $i};
                        if (!empty($title)) {
                            $allPolicies[] = (object) [
                                'id'        => null,
                                'slot'      => $i,
                                'icon_html' => '<span class="policy-image-icon" style="display: inline-flex; align-items: center; justify-content: center; font-size: 18px; color: #1b7ad8;"><i class="fa fa-dot-circle"></i></span>',
                                'title'     => $title,
                                'link'      => null,
                            ];
                        }
                    }
                    if (isset($laptop->policies) && $laptop->policies->count() > 0) {
                        $isPolicyEn = (current_locale() === 'en');
                        foreach ($laptop->policies as $item) {
                            if (strtolower(trim((string) ($item->type ?? ''))) !== 'active') {
                                continue;
                            }
                            $iconHtml = !empty($item->font_awesome)
                                ? '<span class="policy-image-icon" style="display: inline-flex; align-items: center; justify-content: center; font-size: 18px; color: #1b7ad8;">' . $item->font_awesome . '</span>'
                                : '<span class="policy-image-icon" style="display: inline-flex; align-items: center; justify-content: center; font-size: 18px; color: #1b7ad8;"><i class="fa fa-dot-circle"></i></span>';

                            $policyTitle = ($isPolicyEn && !empty($item->question_en)) ? $item->question_en : $item->question;

                            $allPolicies[] = (object) [
                                'id'        => $item->id,
                                'slot'      => null,
                                'icon_html' => $iconHtml,
                                'title'     => $policyTitle,
                                'link'      => $item->link ?? null,
                            ];
                        }
                    }

                    $hasSpecsTab = ($laptop->type == 'laptop' || $laptop->type == 'may-ban' || $laptop->type == 'man-hinh-may-tinh' || !empty($config->beauty_param));
                    $hasSameProductsSection = isset($sameLaptops) && $sameLaptops->count() > 0;
                    $detailPromoOverlay = \App\Support\ProductOverlayResolver::match($laptop, $config);
                    $detailBadgeUrl = $detailPromoOverlay ? $detailPromoOverlay->normalizedBadgeUrl() : '';
                @endphp
                <div id="nav-anchor"></div>
                <div id="mobile-sticky-nav" class="mobile-sticky-nav">
                    <div class="sticky-nav-scroll">
                        @if($hasGallerySection)
                        <a href="#hinh-anh" class="sticky-nav-link active">{{ ui('product.highlights', 'Hình ảnh') }}</a>
                        @endif
                        <a href="#cau-hinh" class="sticky-nav-link {{ !$hasGallerySection ? 'active' : '' }}">{{ ui('product.configuration', 'Cấu hình') }}</a>
                        <a href="#gia-khuyen-mai" class="sticky-nav-link">{{ ui('product.price_sale', 'Giá/ Khuyến mãi') }}</a>
                        @if($hasAnyCombo)
                        <a href="#combo" class="sticky-nav-link">{{ ui('product.combo_deals', 'Mua kèm') }}</a>
                        @endif
                        <a href="#chinh-sach" class="sticky-nav-link">{{ ui('header.faq_policy', 'Chính sách') }}</a>
                        <a href="#thong-so" class="sticky-nav-link">{{ $hasSpecsTab ? ui('product.specs_short', 'Thông số') : ui('product.description', 'Thông tin sản phẩm') }}</a>
                        @if($hasSameProductsSection)
                        <a href="#cungdong" class="sticky-nav-link">{{ ui('product.similar_products', 'Sản phẩm tương tự') }}</a>
                        @endif
                        <a href="#thuonghieu" class="sticky-nav-link">{{ ui('common.warranty', 'Cam kết chất lượng') }}</a>
                    </div>
                </div>

                <div class="two-column-layout mt-2">
                    
                    <div class="left-column">
                        @if ($config->color->picture->count())
                        <div class="product-gallery border-box-radius" id="hinh-anh">
                            @php
                                $nhuCaus = $laptop->parameter->where('slug_name', 'nhu-cau');
                            @endphp

                            @if($nhuCaus->count())
                            <div class="usecase-dropdown-wrapper">
                                <div class="usecase-trigger">
                                    <i class="fas fa-clipboard-check"></i> {{ ui('product.view_suitable_needs', 'Xem nhu cầu phù hợp') }} <i class="fas fa-angle-down ml-1"></i>
                                </div>
                                <div class="gallery-badges dropdown-badges">

                                    @foreach($nhuCaus as $nc)
                                        @php
                                            $val = strtolower($nc->slug_value);
                                            $icon = 'fa-laptop'; // Icon mặc định
                                            $cssClass = 'badge-default'; // Màu mặc định

                                            // 1. NHÓM GIÁO DỤC (Màu Xanh dương)
                                            if (in_array($val, ['sinh-vien', 'hoc-sinh'])) {
                                                $icon = ($val == 'sinh-vien') ? 'fa-user-graduate' : 'fa-shopping-bag';
                                                $cssClass = 'badge-edu';
                                            } 
                                            // 2. NHÓM SÁNG TẠO / MEDIA (Màu Tím/Hồng)
                                            elseif (in_array($val, ['content-writer', 'do-hoa-thiet-ke', 'live-stream', 'bien-tap-video'])) {
                                                if ($val == 'content-writer') $icon = 'fa-pen-nib';
                                                elseif ($val == 'do-hoa-thiet-ke') $icon = 'fa-palette';
                                                elseif ($val == 'live-stream') $icon = 'fa-video';
                                                elseif ($val == 'bien-tap-video') $icon = 'fa-film';
                                                $cssClass = 'badge-creative';
                                            }
                                            // 3. NHÓM KỸ THUẬT / IT (Màu Xanh lá)
                                            elseif (in_array($val, ['lap-trinh-vien', 'may-ao', 'nha-quan-tri-mang', 'dien-dien-tu-dong'])) {
                                                if ($val == 'lap-trinh-vien') $icon = 'fa-code';
                                                elseif ($val == 'may-ao') $icon = 'fa-server';
                                                elseif ($val == 'nha-quan-tri-mang') $icon = 'fa-network-wired';
                                                elseif ($val == 'dien-dien-tu-dong') $icon = 'fa-microchip';
                                                $cssClass = 'badge-tech';
                                            }
                                            // 4. NHÓM KINH DOANH / VĂN PHÒNG (Màu Cam/Vàng)
                                            elseif (in_array($val, ['ke-toan', 'van-phong', 'ban-hang', 'doanh-nhan', 'doanh-nghiep', 'startup-business'])) {
                                                if ($val == 'ke-toan') $icon = 'fa-calculator';
                                                elseif ($val == 'van-phong') $icon = 'fa-briefcase';
                                                elseif ($val == 'ban-hang') $icon = 'fa-store';
                                                elseif ($val == 'doanh-nhan') $icon = 'fa-user-tie';
                                                elseif ($val == 'doanh-nghiep') $icon = 'fa-building';
                                                elseif ($val == 'startup-business') $icon = 'fa-rocket';
                                                $cssClass = 'badge-business';
                                            }
                                            // 5. NHÓM GAMING (Màu Đỏ)
                                            elseif ($val == 'laptop-choi-game') {
                                                $icon = 'fa-gamepad';
                                                $cssClass = 'badge-gaming';
                                            }
                                        @endphp
                                        @if(!empty($nc->value))
                                        <span class="badge-usecase {{ $cssClass }}">
                                            <i class="fas {{ $icon }}"></i> {{ method_exists($nc, 'tr') ? $nc->tr('value') : $nc->value }}
                                        </span>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                            @endif

                            <div class="slider-main popup-gallery">
                                <div class="slide-item {{ $detailBadgeUrl !== '' ? 'has-promo-badge' : '' }}" data-mfp-src="/upload/{{ $laptop->picture }}" title="{{ $laptop->tr('name') }}">
                                    <img class="bk-product-image" src="/upload/{{ $laptop->picture }}" alt="{{ $laptop->tr('name') }}" width="600" height="450" fetchpriority="high" decoding="sync">
                                    @if($detailBadgeUrl !== '')
                                        <img src="{{ $detailBadgeUrl }}" alt="" class="th-promo-badge-overlay" aria-hidden="true" decoding="async">
                                    @endif
                                </div>
                                @foreach ($config->color->picture->sortBy('position') as $key => $picture)
                                <div class="slide-item {{ $detailBadgeUrl !== '' ? 'has-promo-badge' : '' }}" data-mfp-src="/upload/{{ $picture->url }}" title="{{ $laptop->tr('name') }}">
                                    <img data-src="/upload/{{ $picture->url }}" alt="{{ $laptop->tr('name') }} - {{ $loop->iteration }}" class="lazyload" loading="lazy" decoding="async" width="600" height="450">
                                    @if($detailBadgeUrl !== '')
                                        <img src="{{ $detailBadgeUrl }}" alt="" class="th-promo-badge-overlay" aria-hidden="true" loading="lazy" decoding="async">
                                    @endif
                                </div>
                                @endforeach
                                <div class="slide-item" data-mfp-src="/templates/laptopre/assets/images/dong-goi.jpg" title="{{ ui('product.packaging', 'Đóng gói') }}">
                                    <img class="lazyload" loading="lazy" decoding="async" data-src="/templates/laptopre/assets/images/dong-goi.jpg" alt="{{ $laptop->tr('name') }} - {{ ui('product.packaging', 'Đóng gói') }}" width="600" height="450">
                                </div>
                            </div>

                            <div class="image-counter">
                                <span id="current-slide">1</span>/<span id="total-slides">{{ $config->color->config->first()->color->first()->picture->count() }}</span>
                            </div>

                            <div class="slider-nav">
                                
                                <div class="thumb-wrapper">
                                    <div class="item-thumb special-box" title="{{ ui('product.highlights', 'Nổi bật') }}">
                                        <i class="fas fa-star"></i>
                                        <span>{{ ui('product.highlights', 'Nổi bật') }}</span>
                                    </div>
                                </div>
                                
                                @foreach ($config->color->picture->sortBy('position') as $key => $picture)
                                    <div class="thumb-wrapper">
                                        <div class="item-thumb">
                                            <img class="lazyload" loading="lazy" decoding="async" data-src="/upload/{{ $picture->url }}" alt="{{ $laptop->tr('name') }} thumbnail {{ $loop->iteration }}" width="80" height="60">
                                        </div>
                                    </div>
                                @endforeach
                                <!-- <div class="thumb-wrapper">
                                    <div class="item-thumb special-box" title="Xem Video Review">
                                        <i class="fas fa-play-circle"></i>
                                        <span>Video</span>
                                    </div>
                                </div> -->

                                <div class="thumb-wrapper">
                                    <div class="item-thumb special-box" title="{{ ui('product.in_the_box', 'Trong hộp có gì') }}">
                                        <i class="fas fa-box-open"></i>
                                        <span>{{ ui('product.packaging', 'Đóng gói') }}</span>
                                    </div>
                                </div>
                                
                            </div>
                        </div>
                        @endif
                        
                        @if(($laptop->type == 'laptop' || $laptop->type == 'may-ban' || $laptop->type == 'man-hinh-may-tinh') && $config->noibat_param)
                        <div class="th-highlight-specs border-box-radius">
                            <div class="specs-header">
                                <h2 class="specs-title primary-color">{{ ui('product.highlights', 'Thông số nổi bật') }}</h2>
                                <!-- Gọi hàm scrollToSpecs thay cho setTimeout cũ -->
                                <a href="#thong-so" class="btn-view-all" onclick="scrollToSpecs(event)">{{ ui('product.view_all_specs', 'Xem tất cả thông số') }}</a>
                            </div>
                            
                            {!! method_exists($config, 'tr') ? $config->tr('noibat_param') : $config->noibat_param !!}
                        </div>
                        @endif
                        <div class="th-policy-tgdd border-box-radius" id="chinh-sach">
                            <h2 class="policy-heading primary-color">{{ ui('product.privileges_title', 'Đặc quyền khi mua hàng tại Thanh Hương Technology') }}</h2>
                            
                            <div class="th-prv-teaser-minimal">
                                <img src="{{ current_locale() === 'en' ? '/templates/laptopre/assets/images/trang-chu/cat-en.jpg' : '/templates/laptopre/assets/images/trang-chu/cat.jpg' }}" alt="{{ ui('product.privileges_title', 'Đặc quyền khi mua hàng tại Thanh Hương Technology') }}" loading="lazy" decoding="async" width="720" height="123" style="width: 100%; height: auto; border-radius: 8px;" />
                                <button type="button" class="btn-prv-discover mt-2" data-toggle="modal" data-target="#modalHeSinhThaiPremium">
                                    {{ ui('product.explore_protection', 'Khám Phá Trọn Bộ Hệ Sinh Thái Bảo Vệ') }} <i class="fas fa-arrow-right ml-1"></i>
                                </button>
                            </div>

                            @php
                                $ecosystemWarrantyKey = 'default';
                                foreach (['laptop-moi', 'laptop-moi-chinh-hang', 'laptop-moi-nhap-khau', 'laptop-cu-re-hon-toi-70'] as $wSlug) {
                                    if ($laptop->parameter->where('slug_value', $wSlug)->first()) {
                                        $ecosystemWarrantyKey = $wSlug;
                                        break;
                                    }
                                }
                            @endphp

                            @if(count($allPolicies) > 0)
                            <!-- ĐƯỜNG KẺ PHÂN CÁCH TRƯỚC KHI VÀO POLICY -->
                            <div class="th-policy-divider"></div>

                            <!-- DANH SÁCH CAM KẾT (POLICY) -->
                            <ul class="policy-list" id="policyListContainer">
                                @foreach ($allPolicies as $index => $policy)
                                    <li class="{{ $index >= 4 ? 'd-none hidden-policy' : '' }}">
                                        {!! $policy->icon_html !!}
                                        <div class="policy-text">
                                            {!! $policy->title !!}
                                            @if(!empty($policy->link))
                                                <a href="{{ $policy->link }}" target="_blank" style="color: #1b7ad8; cursor: pointer;">({{ ui('common.view_details', 'Xem chi tiết') }})</a>
                                            @else
                                                <a href="javascript:void(0)"
                                                    class="js-open-detail-policy"
                                                    data-policy-id="{{ $policy->id ?? '' }}"
                                                    data-product-id="{{ $laptop->id }}"
                                                    data-slot="{{ $policy->slot ?? '' }}"
                                                    data-policy-title="{{ trim(strip_tags($policy->title)) }}"
                                                    style="color: #1b7ad8; cursor: pointer;">({{ ui('common.view_details', 'Xem chi tiết') }})</a>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>

                            @if (count($allPolicies) > 4)
                                <button type="button" class="toggle-policy-btn" data-expanded="false" onclick="togglePolicyContent(this)">
                                    {{ ui('product.view_all_privileges', 'Xem thêm tất cả đặc quyền') }} <i class="fa fa-angle-down"></i>
                                </button>
                            @endif
                            @endif

                            <!-- MODAL POLICY DYNAMIC (NẠP QUA AJAX KHI BẤM) -->
                            <div class="modal fade th-policy-modal" id="modal-policy-dynamic" tabindex="-1" role="dialog" aria-labelledby="modalPolicyDynamicTitle" aria-hidden="true">
                                <div class="modal-dialog modal-answer modal-dialog-centered modal-dialog-scrollable" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title text-white" id="modalPolicyDynamicTitle"></h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="{{ ui('common.close', 'Đóng') }}">
                                                <span aria-hidden="true">&times; <span class="close-css">{{ ui('common.close', 'Đóng') }}</span></span>
                                            </button>
                                        </div>
                                        <div class="modal-body" id="modalPolicyDynamicBody">
                                            <div class="th-lazy-loading-box"><i class="fas fa-spinner fa-spin"></i> {{ ui('common.loading', 'Đang tải...') }}</div>
                                        </div>
                                        <div class="modal-footer mx-auto">
                                            <button type="button" class="btn btn-secondary btn-sm mx-auto" data-dismiss="modal">{{ ui('common.close', 'Đóng') }}</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ======================================================= -->
                        <!-- MODAL ĐẶC QUYỀN CAO CẤP (NẠP QUA AJAX KHI MỞ)           -->
                        <!-- ======================================================= -->
                        <div class="modal fade th-prm-modal" id="modalHeSinhThaiPremium" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-scrollable modal-dialog-centered" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <div class="th-b2b-head-left"></div>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#000">
                                            <span aria-hidden="true">× <span class="close-css">{{ ui('common.close', 'Đóng') }}</span></span>
                                        </button>
                                    </div>
                                    <div class="modal-body th-prm-body" id="ecosystemModalBody" data-loaded="0">
                                        <div class="th-lazy-loading-box"><i class="fas fa-spinner fa-spin"></i> {{ ui('common.loading', 'Đang tải...') }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="product-tabs border-box-radius" id="thong-so">
                            <div class="tabs-header">
                                @if($config->beauty_param)
                                <button class="tab-btn active" data-target="specs">{{ ui('product.specifications', 'Thông số kỹ thuật') }}</button>
                                @endif
                                <button class="tab-btn @if(!$config->beauty_param) active @endif" data-target="info">{{ ui('product.description', 'Thông tin sản phẩm') }}</button>
                                <button class="tab-btn" data-target="reviews">{{ ui('product.reviews', 'Đánh giá sản phẩm') }}</button>
                                <button class="tab-btn" data-target="qa">{{ ui('product.faq_tab', 'Câu hỏi thường gặp') }}</button>
                            </div>
                            <div class="tabs-content">
                                {!! \App\Support\HtmlImageAltHelper::ensureAlt($config->tr('beauty_param'), $laptop->tr('name')) !!}

                                <div class="tab-panel @if(!$config->beauty_param) active @endif" id="info">
                                    <div class="article-preview-container">
                                        <div class="article-content-inner th-apple-prose">
                                            {!! \App\Support\AppleProseNormalizer::render($config->tr('description'), $laptop->tr('name')) !!}
                                        </div>
                                        <div class="article-fade"></div>
                                    </div>
                                    <button type="button" class="btn-read-more" onclick="openArticleModal()">
                                        {{ ui('product.read_more_article', 'Xem thêm bài viết') }} <i class="fas fa-chevron-down"></i>
                                    </button>
                                </div>

                                <div class="article-modal-overlay" id="articleModal">
                                    <div class="article-modal-box">
                                        <div class="article-modal-header">
                                            <h3><i class="fas fa-newspaper"></i> {{ ui('product.description', 'Thông tin sản phẩm') }}</h3>
                                            <button type="button" class="btn-close-article" onclick="closeArticleModal()">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                        <div class="article-modal-body th-apple-prose" id="articleModalBody" data-cloned="0"></div>
                                    </div>
                                </div>

                                @php
                                    $approvedReviews = isset($reviews) ? collect($reviews)->filter(function ($r) {
                                        return (int) ($r->active ?? 0) === 1 && (int) ($r->is_auto ?? 0) === 0;
                                    })->values() : collect();
                                    $reviewCount = $approvedReviews->count();
                                    $avgRating = $reviewCount > 0 ? round($approvedReviews->avg('review'), 1) : 0;
                                @endphp
                                <div class="tab-panel" id="reviews">
                                    <div class="product-reviews th-rv-wrap" style="padding: 0;">
                                        <div class="th-rv-head">
                                            <h2 class="mb-0">{{ ui('product.reviews', 'Đánh giá') }} {{ $laptop->tr('name') }}</h2>
                                            <button type="button" class="th-rv-toggle-btn" id="btnToggleReviewForm">
                                                <i class="fas fa-pen"></i> {{ ui('product.write_review', 'Viết đánh giá') }}
                                            </button>
                                        </div>

                                        @if($reviewCount > 0)
                                        <div class="th-rv-summary">
                                            <div class="th-rv-score-box">
                                                <div class="th-rv-score-num">{{ number_format($avgRating, 1) }}<span>/5</span></div>
                                                <div class="th-rv-score-stars">
                                                    @for($s = 1; $s <= 5; $s++)
                                                        <i class="fas fa-star {{ $s <= round($avgRating) ? 'is-on' : 'is-off' }}"></i>
                                                    @endfor
                                                </div>
                                                <div class="th-rv-score-meta">{{ $reviewCount }} {{ ui('product.reviews_count', 'đánh giá') }}</div>
                                            </div>

                                            <div class="th-rv-bars">
                                                @for($star = 5; $star >= 1; $star--)
                                                    @php
                                                        $starCnt = $approvedReviews->where('review', $star)->count();
                                                        $starPct = $reviewCount > 0 ? round(($starCnt / $reviewCount) * 100) : 0;
                                                    @endphp
                                                    <div class="th-rv-bar-row">
                                                        <span class="th-rv-bar-label">{{ $star }} <i class="fas fa-star"></i></span>
                                                        <div class="th-rv-bar-track">
                                                            <div class="th-rv-bar-fill" style="width: {{ $starPct }}%"></div>
                                                        </div>
                                                        <span class="th-rv-bar-pct">{{ $starPct }}%</span>
                                                    </div>
                                                @endfor
                                            </div>
                                        </div>
                                        @endif

                                        <div id="thReviewGlobalMsg" class="th-rv-alert"></div>

                                        <div class="th-rv-form-card" id="thReviewFormCard">
                                            <form id="thReviewAjaxForm" action="{{ route('laptop.laptop.review', $laptop->id) }}" method="POST" enctype="multipart/form-data" novalidate>
                                                @csrf
                                                <input type="hidden" name="config_id" value="{{ $config->id }}">
                                                <input type="hidden" name="rating" id="thReviewRatingVal" value="5">

                                                <div id="thReviewFormMsg" class="th-rv-alert"></div>

                                                <div class="th-rv-star-picker">
                                                    <span class="th-rv-star-picker-label">{{ ui('product.your_rating', 'Đánh giá của bạn:') }}</span>
                                                    <div class="th-rv-stars-input" id="thReviewStarPicker">
                                                        @for($s = 1; $s <= 5; $s++)
                                                            <button type="button" class="th-rv-star-btn is-active" data-val="{{ $s }}" aria-label="{{ $s }} sao"><i class="fas fa-star"></i></button>
                                                        @endfor
                                                    </div>
                                                    <span class="th-rv-star-text" id="thReviewStarText">{{ ui('product.star_5', 'Rất hài lòng') }}</span>
                                                </div>

                                                <div class="th-rv-grid-2">
                                                    <input type="text" name="name" id="thReviewName" class="th-rv-input" placeholder="{{ ui('cart.fullname_req', 'Họ và tên (*)') }}" value="{{ session('current_customer_name', '') }}" maxlength="100" required>
                                                    <input type="tel" name="phone" id="thReviewPhone" class="th-rv-input" placeholder="{{ ui('cart.phone_req', 'Số điện thoại (*)') }}" value="{{ session('current_customer_phone', '') }}" maxlength="15" required>
                                                </div>

                                                <textarea name="description" id="thReviewDesc" class="th-rv-textarea" placeholder="{{ ui('product.comment_placeholder', 'Chia sẻ cảm nhận của bạn về sản phẩm (tối thiểu 5 ký tự)...') }}" maxlength="1500" required></textarea>

                                                <div class="th-rv-actions-row">
                                                    <div>
                                                        <label for="picture" class="th-rv-upload-btn">
                                                            <i class="fas fa-camera"></i> {{ ui('product.add_photo_video', 'Thêm ảnh/video') }}
                                                        </label>
                                                        <input type="file" id="picture" name="picture[]" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime" multiple style="display: none;" />
                                                    </div>

                                                    <button type="submit" id="btnSubmitReviewAjax" class="th-rv-submit-btn">
                                                        <i class="far fa-paper-plane"></i> {{ ui('product.send_comment', 'Gửi đánh giá') }}
                                                    </button>
                                                </div>

                                                <div class="th-rv-upload-hint">
                                                    <i class="fas fa-info-circle mr-1"></i>
                                                    {{ ui('product.review_media_hint', 'Tối đa 3 ảnh (≤ 3MB/ảnh) & 1 video (≤ 15MB). Đánh giá sẽ hiển thị sau khi quản trị viên duyệt.') }}
                                                </div>

                                                <div id="file-summary" class="th-rv-file-summary">
                                                    <i class="fas fa-check-circle mr-1"></i>
                                                    <span id="summary-text"></span>
                                                </div>
                                                <div id="media-preview" class="th-rv-preview-grid"></div>
                                            </form>
                                        </div>

                                        <div class="th-rv-list" id="thApprovedReviewList">
                                            @forelse($approvedReviews as $rvIndex => $review)
                                                @php
                                                    $firstChar = mb_strtoupper(mb_substr(trim((string) $review->name), 0, 1, 'UTF-8'), 'UTF-8') ?: 'K';
                                                    $mediaItems = $review->media_list;
                                                @endphp
                                                <div class="th-rv-item {{ $rvIndex >= 5 ? 'is-hidden-extra' : '' }}">
                                                    <div class="th-rv-avatar">{{ $firstChar }}</div>
                                                    <div class="th-rv-item-body">
                                                        <div class="th-rv-item-top">
                                                            <span class="th-rv-item-name">{{ $review->name }}</span>
                                                            <span class="th-rv-item-stars">
                                                                @for ($i = 1; $i <= 5; $i++)
                                                                    <i class="fas fa-star" style="color: {{ $i <= (int) $review->review ? '#f59e0b' : '#cbd5e1' }};"></i>
                                                                @endfor
                                                            </span>
                                                            <span class="th-rv-item-date">{{ date('d/m/Y', strtotime($review->created_at)) }}</span>
                                                        </div>
                                                        <p class="th-rv-item-text">{{ $review->description }}</p>

                                                        @if(!empty($mediaItems))
                                                        <div class="th-rv-item-media">
                                                            @foreach($mediaItems as $mItem)
                                                                @if($mItem['is_video'])
                                                                    <video class="th-rv-media-video" controls preload="metadata">
                                                                        <source src="{{ $mItem['url'] }}">
                                                                    </video>
                                                                @else
                                                                    <a href="{{ $mItem['url'] }}" target="_blank" class="th-rv-media-thumb">
                                                                        <img src="{{ $mItem['url'] }}" alt="{{ $review->name }}" loading="lazy" decoding="async">
                                                                    </a>
                                                                @endif
                                                            @endforeach
                                                        </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="th-rv-empty">
                                                    <p class="mb-2">{{ ui('product.no_reviews_yet', 'Chưa có đánh giá nào cho sản phẩm này. Hãy là người đầu tiên chia sẻ trải nghiệm!') }}</p>
                                                    <button type="button" class="th-rv-toggle-btn" onclick="var c=document.getElementById('thReviewFormCard'); if(c){ c.classList.add('is-open'); var nm=document.getElementById('thReviewName'); if(nm) nm.focus(); }">
                                                        <i class="fas fa-pen"></i> {{ ui('product.write_first_review_btn', 'Viết đánh giá đầu tiên') }}
                                                    </button>
                                                </div>
                                            @endforelse
                                        </div>

                                        @if($reviewCount > 5)
                                            <button type="button" class="th-rv-more-btn" id="btnShowMoreReviews">
                                                {{ ui('common.view_more', 'Xem thêm') }} ({{ $reviewCount - 5 }}) <i class="fas fa-chevron-down ml-1"></i>
                                            </button>
                                        @endif

                                        @php
                                            $rvI18n = [
                                                'star_1'           => ui('product.star_1', 'Rất tệ'),
                                                'star_2'           => ui('product.star_2', 'Không hài lòng'),
                                                'star_3'           => ui('product.star_3', 'Bình thường'),
                                                'star_4'           => ui('product.star_4', 'Hài lòng'),
                                                'star_5'           => ui('product.star_5', 'Rất hài lòng'),
                                                'err_img_size'     => ui('product.err_img_size', 'Mỗi ảnh không được vượt quá 3MB!'),
                                                'err_vid_size'     => ui('product.err_vid_size', 'Video không được vượt quá 15MB!'),
                                                'err_file_type'    => ui('product.err_file_type', 'Chỉ hỗ trợ ảnh (JPG, PNG, WEBP) và video (MP4, MOV, WEBM).'),
                                                'max_3_images'     => ui('product.max_3_images', 'Bạn chỉ được phép tải lên tối đa 3 ảnh!'),
                                                'max_1_video'      => ui('product.max_1_video', 'Bạn chỉ được phép tải lên tối đa 1 video!'),
                                                'err_total_size'   => ui('product.err_total_size', 'Tổng dung lượng ảnh và video không được vượt quá 20MB!'),
                                                'img_unit'         => ui('product.img_unit', 'ảnh'),
                                                'alert_enter_name' => ui('cart.alert_enter_name', 'Vui lòng nhập Họ và Tên!'),
                                                'alert_enter_phone'=> ui('cart.alert_enter_phone', 'Vui lòng nhập Số điện thoại hợp lệ!'),
                                                'err_desc_short'   => ui('product.err_desc_short', 'Nội dung nhận xét cần ít nhất 5 ký tự.'),
                                                'sending'          => ui('common.sending', 'Đang gửi...'),
                                                'error_try_again'  => ui('common.error_try_again', 'Có lỗi xảy ra, vui lòng thử lại sau!'),
                                            ];
                                        @endphp
                                    </div>
                                </div>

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

                    <div class="right-column">
                        <div class="sidebar border-box-radius" id="cau-hinh">
                            <div class="sidebar-content">

                                <div class="fpt-exclusive-badge">
                                    <i class="fas fa-star"></i> {{ ui('product.exclusive_price_brand', 'Độc quyền giá tại Thanh Hương Technology') }}
                                </div>

                                <h1 class="fpt-product-title bk-product-name">{{ $laptop->tr('name') }}</h1>

                                <div class="fpt-product-meta">
                                    <span class="fpt-meta-sku">{{ ui('product.sku', 'Mã sản phẩm') }}: {{ explode(';', $config->masanpham ?? $laptop->masanpham ?? 'N/A')[0] }}</span>
                                    <span class="fpt-meta-divider">|</span>
                                    
                                    <div class="fpt-meta-status">
                                        @if ($laptop->status == 1)
                                            <span class="status-pill in-stock" style="font-size: 11px; padding: 2px 6px;">
                                                <i class="fas fa-check-circle"></i> {{ ui('common.in_stock', 'Còn hàng') }}
                                            </span>
                                        @elseif ($laptop->status == 0)
                                            <span class="status-pill out-of-stock" style="font-size: 11px; padding: 2px 6px;">
                                                <i class="fas fa-times-circle"></i> {{ ui('common.out_of_stock', 'Hết hàng') }}
                                            </span>
                                        @elseif ($laptop->status == 2)
                                            <span class="status-pill coming-soon" style="font-size: 11px; padding: 2px 6px;">
                                                <i class="fas fa-truck"></i> {{ ui('product.coming_soon', 'Hàng sắp về') }}
                                            </span>
                                        @elseif ($laptop->status == 3)
                                            <span class="status-pill call-us" style="font-size: 11px; padding: 2px 6px;">
                                                <i class="fas fa-phone-alt"></i> {{ ui('product.call_us', 'Vui lòng gọi') }}
                                            </span>
                                        @elseif ($laptop->status == 4)
                                            <span class="status-pill temp-out-of-stock" style="font-size: 11px; padding: 2px 6px;">
                                                <i class="fas fa-hourglass-half"></i> {{ ui('product.temp_out_of_stock', 'Tạm hết hàng') }}
                                            </span>
                                        @endif
                                    </div>

                                    @php
                                        $__rvList = isset($reviews) ? collect($reviews)->filter(function ($r) {
                                            return (int) ($r->active ?? 0) === 1 && (int) ($r->is_auto ?? 0) === 0;
                                        }) : collect();
                                        $__rvCnt = $__rvList->count();
                                    @endphp
                                    <span class="fpt-meta-divider">|</span>
                                    @if($__rvCnt > 0)
                                    <a href="#reviews" class="fpt-meta-rating text-decoration-none js-scroll-reviews" style="color: inherit;">
                                        <i class="fa fa-star"></i> {{ number_format((float) $__rvList->avg('review'), 1) }}
                                        <span>({{ $__rvCnt }} {{ ui('product.reviews_count', 'đánh giá') }})</span>
                                    </a>
                                    @else
                                    <a href="#reviews" class="fpt-meta-rating text-decoration-none js-scroll-reviews" data-open-form="1" style="color: #1b7ad8; font-weight: 500;">
                                        <i class="far fa-star" style="color: #94a3b8;"></i>
                                        <span>{{ ui('product.write_first_review_short', 'Chưa có đánh giá') }}</span>
                                    </a>
                                    @endif
                                </div>

                                @php
                                    // 1. NGUỒN 1: Khuyến mãi gắn theo sản phẩm ($laptop->promotion)
                                    $productPromotions = ($laptop && $laptop->promotion) ? $laptop->promotion : collect();

                                    // 2. NGUỒN 2: Khuyến mãi từ bảng promotions có upsale = 0 và product_arr chứa $config->id
                                    $currentConfigId = isset($config) ? (int) $config->id : 0;
                                    $configPromotions = collect();

                                    if ($currentConfigId > 0) {
                                        $configPromotions = \App\Model\Promotion::withTranslation()->where('upsale', 0)
                                            ->whereNotNull('product_arr')
                                            ->where('product_arr', '!=', '')
                                            ->get()
                                            ->filter(function ($promo) use ($currentConfigId) {
                                                $cleanStr = str_replace([';', ' ', "\r", "\n"], [',', '', '', ''], (string) $promo->product_arr);
                                                $configIds = array_map('intval', array_filter(explode(',', $cleanStr)));
                                                return in_array($currentConfigId, $configIds, true);
                                            });
                                    }

                                    // Gộp 2 nguồn, loại bỏ trùng ID (nếu vừa tích ở sản phẩm vừa điền trong product_arr) và đánh lại index từ 0
                                    $mergedPromotions = $configPromotions
                                        ->concat($productPromotions)
                                        ->unique('id')
                                        ->values();
                                @endphp

                                
                                <!-- CODE MODAL BÀI VIẾT BẠN ĐÃ CÓ (Bỏ qua đoạn này không đổi) -->
                                @php
                                $hssv_policy = App\Model\Policy::withTranslation()->where('id', 85)->first();
                                @endphp
                                @if($hssv_policy)
                                <div class="modal fade" id="hssvArticleModal" tabindex="-1" role="dialog" aria-hidden="true">
                                    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered" role="document">
                                        <div class="modal-header" style="background: #48a3f6; border-radius: 12px 12px 0 0; padding: 15px 20px; width:100%">
                                            <h5 class="modal-title" style="color: #fff; font-weight: bold; font-size: 16px;">
                                                <i class="fas fa-bullhorn text-warning mr-2"></i> {{ method_exists($hssv_policy, 'tr') ? $hssv_policy->tr('question') : @$hssv_policy->question }}
                                            </h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; opacity: 1; text-shadow: none;">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-content" style="border-radius: 12px; border: none;">
                                            <div class="modal-body th-apple-prose" style="padding: 25px;">
                                                {!! \App\Support\AppleProseNormalizer::render(method_exists($hssv_policy, 'tr') ? $hssv_policy->tr('answer') : @$hssv_policy->answer, $laptop->tr('name')) !!}
                                            </div>
                                            <div class="modal-footer justify-content-center" style="border-top: 1px solid #eaecf0; padding: 15px; background: #f8f9fa; border-radius: 0 0 12px 12px;">
                                                <button type="button" class="btn btn-secondary px-5" data-dismiss="modal" style="border-radius: 30px; font-weight: 600;">{{ ui('common.close', 'Đóng') }}</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endif
                                
                                {{-- BANNER QUẢNG CÁO ĐỘNG (THAY THẾ BLACK FRIDAY & BACK TO SCHOOL CỨNG) --}}
                                @include('laptop.partials._detail_banner_slot', ['productType' => $laptop->type ?? 'laptop'])

                                
                                <div class="variant-group mt-3 @if($laptop->color->count() <= 1) d-none @endif">
                                <span class="variant-title">{{ ui('product.color_label', 'Màu sắc:') }} </span>
                                <div class="variant-list">
                                    @foreach($laptop->color as $key => $color)
                                        @php
                                            // 1. Tìm cấu hình đầu tiên (đang được kích hoạt) của màu này
                                            $firstConfig = $color->config->where('active', 1)->first();
                                            
                                            // 2. Khởi tạo Link chuyển hướng đến cấu hình đầu tiên đó
                                            $colorUrl = $firstConfig ? locale_url(route('laptop.laptop.detail', ['type' => $laptop->type, 'detail' => $firstConfig->slug ?: $laptop->slug], false)) : 'javascript:void(0)';
                                            
                                            // 3. Kiểm tra xem cấu hình đang xem ($config) có nằm trong màu này không để kích hoạt class 'active'
                                            $isActiveColor = (isset($config) && $color->config->contains('id', $config->id));
                                        @endphp
                                        
                                        <!-- Sử dụng thẻ <a> để load link cấu hình mới -->
                                        <a href="{{ $colorUrl }}" class="variant-btn {{ $isActiveColor ? 'active' : '' }}" style="text-decoration: none; color: inherit; cursor: pointer;">
                                            
                                            <!-- GIỮ NGUYÊN thẻ input ẩn này để Script "Mua Ngay / Thêm Giỏ" lấy đúng ID màu gửi lên Server -->
                                            <input type="radio" name="colorSelect" value="{{ $color->id }}" class="d-none" {{ $isActiveColor ? 'checked' : '' }}>
                                            
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <div class="bk-product-property" style="width: 18px; height: 18px; border-radius: 4px; background: {{$color->code}}; border: 1px solid #ddd;"></div>
                                                <span class="variant-name">{{ $color->tr('name') }}</span>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                                
                                @if($laptop->type == 'phan-mem')
                                <div class="sidebar-section" id="thongsodai">
                                    <h3 class="h3-title">{{ ui('product.software_info', 'Thông tin phần mềm') }}</h3>
                                    
                                    <div class="specs-content-wrapper specs-limit-height">
                                        <div class="specs-table-scroll th-apple-prose">
                                            {!! \App\Support\AppleProseNormalizer::render(method_exists($config, 'tr') ? $config->tr('long_param') : $config->long_param, $laptop->tr('name')) !!}
                                        </div>
                                        <div class="specs-fade-out"></div>
                                    </div>
                                    
                                    <button type="button" class="btn-view-all-specs mt-2" data-toggle="modal" data-target="#modalSpecsPhanMem">
                                        {{ ui('common.view_details', 'Xem chi tiết') }} <i class="fas fa-chevron-down ml-1"></i>
                                    </button>
                                </div>

                                <div class="modal fade" id="modalSpecsPhanMem" tabindex="-1" role="dialog" aria-labelledby="modalSpecsPhanMemTitle" aria-hidden="true">
                                    <div class="modal-dialog modal-lg modal-dialog-scrollable d-block" role="document">
                                        <div class="modal-header bg-primary" style="border-radius: 12px 12px 0 0;">
                                            <h5 class="modal-title font-weight-bold text-white" id="modalSpecsPhanMemTitle">
                                                <i class="fas fa-cogs mr-2"></i> {{ ui('product.detailed_info', 'Chi tiết thông tin') }}
                                            </h5>
                                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-content" style="border-radius: 12px;">
                                            <div class="modal-body p-4">
                                                <div class="specs-content-wrapper full-height">
                                                    <div class="specs-table-scroll th-apple-prose">
                                                        {!! \App\Support\AppleProseNormalizer::render(method_exists($config, 'tr') ? $config->tr('long_param') : $config->long_param, $laptop->tr('name')) !!}
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer justify-content-center">
                                                <button type="button" class="btn btn-secondary px-5" data-dismiss="modal" style="border-radius: 30px;">{{ ui('common.close', 'Đóng') }}</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endif
                                <div class="variant-group mt-3">
                                    <span class="variant-title">{{ ui('product.configuration', 'Cấu hình') }}: </span>
                                    @php
                                        $detailNoGiftVal = (isset($no_gifts) && $no_gifts->count() > 0) ? (int) $no_gifts->first()->price : \App\Support\MerchantPricing::defaultNoGiftAmount();
                                        $detailTargetedPromos = \App\Support\MerchantPricing::configTargetedPromotions();
                                    @endphp
                                    <div class="variant-list">
                                        @foreach ($config->color->config->where('active', 1) as $key => $this_config)
                                            @php
                                                $isActive = ($config && $config->id == $this_config->id) ? 'active' : '';
                                                $configUrl = locale_url(route('laptop.laptop.detail', ['type' => $laptop->type, 'detail' => $this_config->slug ?: $laptop->slug], false));
                                                $thisConfigMp = \App\Support\MerchantPricing::calculate($this_config, $laptop, $detailTargetedPromos, $detailNoGiftVal);
                                                $thisConfigEffPrice = $thisConfigMp['effective'] > 0 ? $thisConfigMp['effective'] : ($this_config->price_promotion ?: ($this_config->price ?? 0));
                                                $configDisplayName = method_exists($this_config, 'tr') ? $this_config->tr('name') : $this_config->name;
                                                if (function_exists('current_locale') && current_locale() === 'en') {
                                                    $configDisplayName = str_ireplace(
                                                        ['Mới 100% chính hãng', 'Mới 100% nhập khẩu', 'Mới 100%', 'Chính hãng', 'Nhập khẩu'],
                                                        ['100% Brand New Official', '100% Brand New Imported', '100% Brand New', 'Official', 'Imported'],
                                                        $configDisplayName
                                                    );
                                                }

                                                // Chỉ lấy Tên cấu hình, bỏ Giá
                                                $textToCopy = $configDisplayName;
                                            @endphp
                                            
                                            <div class="variant-btn th-config-variant-card {{ $isActive }}" style="position: relative; display: flex; flex-direction: column; width: 100%; padding: 9px 11px; gap: 4px;">
                                                
                                                <!-- Dòng 1: Tên cấu hình + Nút copy -->
                                                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 8px;">
                                                    <a href="{{ $configUrl }}" class="stretched-link" style="text-decoration: none; color: inherit; flex: 1;">
                                                        <span class="variant-name" style="line-height: 1.36;">{{ $configDisplayName }}</span>
                                                    </a>
                                                    <button type="button" 
                                                            class="btn-copy-config" 
                                                            data-text="{{ $textToCopy }}&#10;{{ number_format($thisConfigEffPrice, 0, ',', '.') }}đ" 
                                                            onclick="copyConfigText(this, event)" 
                                                            data-toggle="tooltip" 
                                                            data-placement="top" 
                                                            title="Copy text"
                                                            style="position: relative; z-index: 2; background: transparent; border: none; color: #888; cursor: pointer; outline: none; padding: 1px 4px; font-size: 14px; flex-shrink: 0;">
                                                        <i class="far fa-copy"></i>
                                                    </button>
                                                </div>

                                                <!-- Dòng 2: Giá (trái) + Nút Chi tiết (phải) -->
                                                <div style="display: flex; align-items: center; justify-content: space-between; width: 100%; margin-top: 2px;">
                                                    <span class="variant-price" style="pointer-events: none; color: #1b7ad8; font-weight: 700; font-size: 14.5px;">
                                                        {{ number_format($thisConfigEffPrice, 0, ',', '.') }}đ
                                                    </span>
                                                    
                                                    <!-- Nút xem chi tiết cấu hình -->
                                                    <a href="{{ !$isActive ? ($configUrl . '#thong-so') : '#thong-so' }}"
                                                    @if($isActive) onclick="scrollToSpecs(event)" @endif
                                                    class="btn-config-detail"
                                                    style="position: relative; z-index: 2; font-size: 12px; font-weight: 500; padding: 2px 10px; border: 1px solid #dcdfe4; border-radius: 4px; color: #555; text-decoration: none; background: #fff; transition: all 0.2s; white-space: nowrap;"
                                                    onmouseover="this.style.borderColor='#1b7ad8'; this.style.color='#1b7ad8';"
                                                    onmouseout="this.style.borderColor='#dcdfe4'; this.style.color='#555';">
                                                        {{ ui('common.details', 'Chi tiết') }}
                                                    </a>
                                                </div>
                                                
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                @php
                                    $detailMp = \App\Support\MerchantPricing::calculate($config, $laptop, $detailTargetedPromos, $detailNoGiftVal);
                                    $detailOrigPrice = max((float) ($config->price ?? 0), (float) $detailMp['base']);
                                    $detailFinalPrice = $detailMp['effective'] > 0 ? $detailMp['effective'] : $detailOrigPrice;
                                    $detailDiscountPct = ($detailOrigPrice > 0 && $detailFinalPrice > 0 && $detailOrigPrice > $detailFinalPrice)
                                        ? (int) round((($detailOrigPrice - $detailFinalPrice) / $detailOrigPrice) * 100)
                                        : 0;
                                @endphp
                                <div class="fpt-price-box" id="gia-khuyen-mai">
                                    <div class="fpt-price-header">
                                        {{ ui('product.only_price_at', 'Giá duy nhất tại') }} <span>Thanh Hương Technology</span>
                                    </div>
                                    <div class="fpt-price-content">
                                        <div class="fpt-price-left">
                                            <div class="fpt-main-price bk-product-price"
                                                 data-good-price="{{ isset($config->good_price) ? $config->good_price : 1 }}"
                                                 data-base-price="{{ (int) round($detailMp['base']) }}"
                                                 data-effective-price="{{ (int) round($detailFinalPrice) }}"
                                                 data-original-price="{{ (int) round($detailOrigPrice) }}">
                                                {{ number_format($detailFinalPrice, 0, ',', '.') }}đ
                                            </div>
                                            <div class="fpt-sub-price" @if($detailOrigPrice <= $detailFinalPrice) style="display: none;" @endif>
                                                <span class="fpt-original-price" data-base-old-price="{{ (int) round($detailOrigPrice) }}">{{ number_format($detailOrigPrice, 0, ',', '.') }}đ</span>
                                                <span class="fpt-discount-percent" @if($detailDiscountPct <= 0) style="display: none;" @endif>-{{ $detailDiscountPct }}%</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @php
                                    // =========================================================
                                    // TÍNH TOÁN QUÀ TẶNG CHO PC LẮP RÁP (LẤY TỪ CHƯƠNG TRÌNH BUILD PC)
                                    // =========================================================
                                    $is_pc_lap_rap = $laptop->parameter->where('slug_value', 'pc-lap-rap')->first();
                                    $gift_pc_lap_rap = null;

                                    $isDetailEn = function_exists('current_locale') && current_locale() === 'en';
                                    if ($is_pc_lap_rap) {
                                        $mocQuaTang = $isDetailEn ? [
                                            5000000 => 'Office Mouse + Large Mousepad Combo, OR 1-Year Kaspersky/ESET Antivirus Card',
                                            10000000 => 'Semi-Mechanical Gaming Keyboard / RGB LED Gaming Mouse, OR 128GB to 256GB SSD Upgrade',
                                            20000000 => 'Entry-level Mechanical Gaming Keyboard Combo, OR 8GB DDR4 RAM / 512GB NVMe SSD',
                                            30000000 => '7.1 Gaming Headset / Popular Gaming Mouse, OR 16GB RAM / 512GB NVMe SSD Upgrade',
                                            40000000 => 'Mid-range Mechanical Keyboard, OR Official Windows 11 Home Key',
                                            50000000 => '19-21.5" Monitor, Single-Function Printer, OR 16GB RAM / 1TB Gen 4 SSD',
                                            60000000 => '22-24" Gaming Monitor (75/100Hz), OR Windows 11 Pro + Office 365',
                                            80000000 => '24-27" 144/165Hz Monitor, Multi-Function Printer, OR Hi-End Gear / 32GB RAM',
                                            200000000 => '2K/4K Graphics Monitor, Premium Ergonomic Chair, OR Color Multi-Function Printer',
                                            300000000 => 'Ultrawide 34" 2K 144Hz Monitor + Flagship Gear Combo',
                                            500000000 => 'Samsung Odyssey G9/OLED 49" Monitor System, OR Synology NAS System',
                                        ] : [
                                            5000000 => 'Combo chuột văn phòng + lót chuột cỡ lớn, HOẶC thẻ diệt virus Kaspersky/ESET 1 năm',
                                            10000000 => 'Bàn phím bán cơ Gaming/chuột Gaming LED RGB, HOẶC nâng cấp SSD 128GB lên 256GB',
                                            20000000 => 'Combo bàn phím cơ Gaming Entry-level, HOẶC RAM 8GB DDR4/SSD NVMe 512GB',
                                            30000000 => 'Tai nghe Gaming 7.1/chuột Gaming quốc dân, HOẶC nâng cấp RAM 16GB/SSD 512GB NVMe',
                                            40000000 => 'Bàn phím cơ trung cấp gõ êm, HOẶC Key Windows 11 Home chính hãng',
                                            50000000 => 'Màn hình 19-21.5", máy in đơn năng, HOẶC RAM 16GB/SSD 1TB Gen 4',
                                            60000000 => 'Màn hình Gaming 22-24" (75/100Hz), HOẶC Windows 11 Pro + Office 365',
                                            80000000 => 'Màn hình 24-27" 144/165Hz, máy in đa năng, HOẶC Gear Hi-End/RAM 32GB',
                                            200000000 => 'Màn hình đồ hoạ 2K/4K, ghế công thái học cao cấp, HOẶC máy in màu đa năng',
                                            300000000 => 'Trọn bộ màn hình Ultrawide 34" 2K 144Hz + combo Gear cao cấp nhất',
                                            500000000 => 'Hệ thống màn hình Samsung Odyssey G9/OLED 49", HOẶC hệ thống NAS Synology',
                                        ];

                                        $giaHienTai = $config->price_promotion ?: $config->price;
                                        foreach ($mocQuaTang as $moc => $qua) {
                                            if ($giaHienTai >= $moc) {
                                                $gift_pc_lap_rap = $qua;
                                            }
                                        }
                                    }
                                @endphp

                                @php
                                    $lenovo_tab_arr1 = [11622, 11623, 11624, 11625];
                                    $lenovo_tab_arr2 = [11626, 11627];
                                    $lenovo_tab_arr3 = [10993, 10996, 11620, 11621];
                                    $lenovoTabLink   = locale_url('/tin-tuc/chuong-trinh-khuyen-mai-lenovo-tab-xin-qua-slay-hoc-hang-say-299');
                                @endphp

                                @if (isset($config) && in_array((int) $config->id, $lenovo_tab_arr1, true))
                                    <div class="pg-step-box" style="margin-bottom: 10px;">
                                        <div style="border: 1px solid #fecaca; background: #fff5f5; border-radius: 8px;">
                                            <div class="pg-step-content" style="padding: 10px;">
                                                <div class="more-gift" style="color: #d70018; font-size: 14px; display: flex; align-items: flex-start; gap: 10px; padding: 5px;">
                                                    <i class="fa fa-gift" style="font-size: 18px; margin-top: 3px;"></i>
                                                    <div style="flex: 1;">
                                                        <strong style="font-weight: 700; text-transform: uppercase;">{{ $isDetailEn ? 'FREE GIFTS INCLUDED:' : 'Tặng ngay:' }}</strong>
                                                        <ul style="margin: 6px 0 6px 0; padding-left: 20px; font-weight: 500; list-style-type: disc; color: #333;">
                                                            @if($isDetailEn)
                                                                <li>In-box bundle including keyboard and stylus pen.</li>
                                                                <li>01 Lenovo Bluetooth Mouse worth 390,000 VND.</li>
                                                                <li>01 Exclusive Lenovo x EN Tote Bag worth 199,000 VND.</li>
                                                            @else
                                                                <li>Bộ quà kèm theo máy gồm bàn phím và bút.</li>
                                                                <li>01 Mouse Bluetooth Lenovo, trị giá 390.000 VNĐ.</li>
                                                                <li>01 Túi tote độc quyền Lenovo x ÉN, trị giá 199.000 VNĐ.</li>
                                                            @endif
                                                        </ul>
                                                        <div style="font-weight: 600;">
                                                            {{ $isDetailEn ? 'Total extra gift value: 589,000 VND (plus keyboard & stylus).' : 'Tổng giá trị quà tặng thêm: 589.000 VNĐ (kèm bàn phím & bút theo máy).' }}
                                                            <a href="{{ $lenovoTabLink }}" target="_blank" style="color: #1b7ad8; text-decoration: underline; font-size: 13px; font-weight: 500; margin-left: 5px;">({{ ui('common.view_details', 'Xem chi tiết') }})</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @elseif (isset($config) && in_array((int) $config->id, $lenovo_tab_arr2, true))
                                    <div class="pg-step-box" style="margin-bottom: 10px;">
                                        <div style="border: 1px solid #fecaca; background: #fff5f5; border-radius: 8px;">
                                            <div class="pg-step-content" style="padding: 10px;">
                                                <div class="more-gift" style="color: #d70018; font-size: 14px; display: flex; align-items: flex-start; gap: 10px; padding: 5px;">
                                                    <i class="fa fa-gift" style="font-size: 18px; margin-top: 3px;"></i>
                                                    <div style="flex: 1;">
                                                        <strong style="font-weight: 700; text-transform: uppercase;">{{ $isDetailEn ? 'FREE GIFTS INCLUDED:' : 'Tặng ngay:' }}</strong>
                                                        <ul style="margin: 6px 0 6px 0; padding-left: 20px; font-weight: 500; list-style-type: disc; color: #333;">
                                                            @if($isDetailEn)
                                                                <li>In-box bundle including keyboard and stylus pen.</li>
                                                                <li>01 Lenovo Yoga Bluetooth Mouse worth 690,000 VND.</li>
                                                                <li>01 Exclusive Lenovo x EN Tote Bag worth 199,000 VND.</li>
                                                            @else
                                                                <li>Bộ quà kèm theo máy gồm bàn phím và bút.</li>
                                                                <li>01 Mouse Bluetooth Lenovo Yoga, trị giá 690.000 VNĐ.</li>
                                                                <li>01 Túi tote độc quyền Lenovo x ÉN, trị giá 199.000 VNĐ.</li>
                                                            @endif
                                                        </ul>
                                                        <div style="font-weight: 600;">
                                                            {{ $isDetailEn ? 'Total extra gift value: 889,000 VND (plus keyboard & stylus).' : 'Tổng giá trị quà tặng thêm: 889.000 VNĐ (kèm bàn phím & bút theo máy).' }}
                                                            <a href="{{ $lenovoTabLink }}" target="_blank" style="color: #1b7ad8; text-decoration: underline; font-size: 13px; font-weight: 500; margin-left: 5px;">({{ ui('common.view_details', 'Xem chi tiết') }})</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @elseif (isset($config) && in_array((int) $config->id, $lenovo_tab_arr3, true))
                                    <div class="pg-step-box" style="margin-bottom: 10px;">
                                        <div style="border: 1px solid #fecaca; background: #fff5f5; border-radius: 8px;">
                                            <div class="pg-step-content" style="padding: 10px;">
                                                <div class="more-gift" style="color: #d70018; font-size: 14px; display: flex; align-items: flex-start; gap: 10px; padding: 5px;">
                                                    <i class="fa fa-gift" style="font-size: 18px; margin-top: 3px;"></i>
                                                    <div style="flex: 1;">
                                                        <strong style="font-weight: 700; text-transform: uppercase;">{{ $isDetailEn ? 'FREE GIFTS INCLUDED:' : 'Tặng ngay:' }}</strong>
                                                        <ul style="margin: 6px 0 6px 0; padding-left: 20px; font-weight: 500; list-style-type: disc; color: #333;">
                                                            @if($isDetailEn)
                                                                <li>01 Folio case and 01 Legion crossbody bag included.</li>
                                                                <li>01 Lenovo LEGION Gaming thermal bottle worth 390,000 VND.</li>
                                                            @else
                                                                <li>01 Folio case và 01 túi đeo chéo Legion kèm máy.</li>
                                                                <li>01 Bình giữ nhiệt Lenovo LEGION Gaming, trị giá 390.000 VNĐ.</li>
                                                            @endif
                                                        </ul>
                                                        <div style="font-weight: 600;">
                                                            {{ $isDetailEn ? 'Total extra gift value: 390,000 VND (plus Folio case & crossbody bag).' : 'Tổng giá trị quà tặng thêm: 390.000 VNĐ (kèm Folio case & túi đeo chéo theo máy).' }}
                                                            <a href="{{ $lenovoTabLink }}" target="_blank" style="color: #1b7ad8; text-decoration: underline; font-size: 13px; font-weight: 500; margin-left: 5px;">({{ ui('common.view_details', 'Xem chi tiết') }})</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if (!empty($detailPromoOverlay) && $detailPromoOverlay->hasPrivilegeBox())
                                    @php
                                        $ovIsXmas    = method_exists($detailPromoOverlay, 'isChristmasTheme') ? $detailPromoOverlay->isChristmasTheme() : false;
                                        $ovPrivTitle = rtrim((string) $detailPromoOverlay->resolvedPrivilegeTitle($isDetailEn), ':： ');
                                        $ovPrivLines = $detailPromoOverlay->resolvedPrivilegeLines($isDetailEn);
                                        $ovPrivNote  = $detailPromoOverlay->resolvedPrivilegeNote($isDetailEn);
                                        $ovRegUrl    = trim((string) $detailPromoOverlay->register_url);
                                        $ovDetailUrl = $detailPromoOverlay->resolvedDetailUrl();
                                        if ($ovIsXmas && ($ovDetailUrl === '' || preg_match('#/khuyen-mai$#i', $ovDetailUrl))) {
                                            $ovDetailUrl = locale_url('/cau-hoi-thuong-gap/dai-tiec-sale-giang-sinh-san-deal-hot-tiet-kiem-den-1000000d');
                                        }
                                        $ovEyebrow   = $ovIsXmas
                                            ? ($isDetailEn ? 'CHRISTMAS SALE · DEC 20 – 27, 2026' : 'SALE GIÁNG SINH · 20/12 – 27/12/2026')
                                            : ($isDetailEn ? 'EXCLUSIVE CAMPAIGN PRIVILEGE' : 'ĐẶC QUYỀN ƯU ĐÃI CHÍNH HÃNG');
                                    @endphp
                                    <div class="pg-step-box th-priv-showcase is-collapsible {{ $ovIsXmas ? 'is-xmas-theme' : 'is-brand-theme' }}">
                                        @if($ovIsXmas)
                                            <div class="th-priv-snow" aria-hidden="true">
                                                <span class="th-pflake pf1">❄</span>
                                                <span class="th-pflake pf2">✦</span>
                                                <span class="th-pflake pf3">❅</span>
                                                <span class="th-pflake pf4">❄</span>
                                                <span class="th-pflake pf5">✦</span>
                                            </div>
                                        @endif
                                        <button type="button"
                                                class="th-priv-head th-priv-toggle js-th-priv-toggle"
                                                aria-expanded="false"
                                                aria-controls="thPrivCollapseBody"
                                                data-label-closed="{{ $isDetailEn ? 'Details' : 'Chi tiết' }}"
                                                data-label-open="{{ $isDetailEn ? 'Collapse' : 'Thu gọn' }}">
                                            <span class="th-priv-head-main">
                                                <span class="th-priv-eyebrow">
                                                    <i class="fas {{ $ovIsXmas ? 'fa-snowflake' : 'fa-bolt' }}" aria-hidden="true"></i>
                                                    <span>{{ $ovEyebrow }}</span>
                                                </span>
                                                @if($ovPrivTitle !== '')
                                                    <span class="th-priv-title">{{ $ovPrivTitle }}</span>
                                                @endif
                                            </span>
                                            <span class="th-priv-toggle-pill" aria-hidden="true">
                                                <span class="js-th-priv-toggle-txt">{{ $isDetailEn ? 'Details' : 'Chi tiết' }}</span>
                                                <i class="fas fa-chevron-down th-priv-chevron"></i>
                                            </span>
                                        </button>

                                        <div class="th-priv-collapse" id="thPrivCollapseBody" aria-hidden="true">
                                            <div class="th-priv-collapse-inner">
                                                <div class="th-priv-body">
                                                    @if(!empty($ovPrivLines))
                                                        <ul class="th-priv-list">
                                                            @foreach($ovPrivLines as $ovIdx => $ovLine)
                                                                <li class="th-priv-item">
                                                                    <span class="th-priv-ico" aria-hidden="true">
                                                                        <i class="fas {{ $ovIdx === 0 ? 'fa-gift' : 'fa-check' }}"></i>
                                                                    </span>
                                                                    <span class="th-priv-txt">{{ $ovLine }}</span>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    @endif

                                                    @if($ovPrivNote !== '' || $ovRegUrl !== '' || $ovDetailUrl !== '')
                                                        <div class="th-priv-foot">
                                                            <div class="th-priv-meta">
                                                                @if($ovPrivNote !== '')
                                                                    <span class="th-priv-note"><i class="far fa-calendar-check" aria-hidden="true"></i> {{ $ovPrivNote }}</span>
                                                                @endif
                                                                @if($ovRegUrl !== '')
                                                                    <span class="th-priv-reg">
                                                                        {{ $isDetailEn ? 'Register gift at:' : 'Đăng ký nhận quà:' }}
                                                                        <a href="{{ $ovRegUrl }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#i', '', $ovRegUrl) }}</a>
                                                                    </span>
                                                                @endif
                                                            </div>
                                                            @if($ovDetailUrl !== '')
                                                                <a href="{{ $ovDetailUrl }}" target="_blank" rel="noopener" class="th-priv-cta">
                                                                    <span>{{ ui('common.view_details', 'Xem chi tiết') }}</span>
                                                                    <i class="fas fa-angle-right" aria-hidden="true"></i>
                                                                </a>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                <!-- KHỐI KHUYẾN MÃI & QUÀ TẶNG V2 (CLEAN UI) -->
                                @if (($mergedPromotions->count() > 0 || ($laptop->gift->count() && isset($no_gifts) && $no_gifts->count() > 0) || $gift_pc_lap_rap))
                                <div class="promo-gift-section-v2" id="khuyen-mai-qua-tang">
                                    <div class="promo-header-v2">
                                        <h3 id="promo-total-value">{{ ui('product.promo_up_to', 'Khuyến mãi trị giá lên đến ...') }}</h3>
                                        <p id="b2s-countdown-text">Giá và khuyến mãi dự kiến áp dụng đến 23:59 | 31/10</p>
                                    </div>

                                    <div class="promo-list-v2">
                                        @php $step_num = 1; @endphp

                                        <!-- BƯỚC 1: KHUYẾN MÃI (TRỪ TIỀN) -->
                                        @if ($mergedPromotions->count() > 0)
                                        <div class="promo-item-v2">
                                            <div class="promo-number-v2">{{ $step_num++ }}</div>
                                            <div class="promo-box-v2">
                                                <span class="promo-box-title-v2">{{ ui('product.choose_1_promo', 'Chọn 1 trong các khuyến mãi:') }}</span>
                                                <div class="promo-options-wrap" id="promoOptions">
                                                    @foreach($mergedPromotions as $key => $promo)
                                                    <label class="promo-radio-row fpt-promo-item">
                                                        <input type="radio" name="promoSelect" value="{{ $promo->id }}" data-discount="{{ $promo->price ?? 0 }}" data-percent="{{ $promo->percent ?? 0 }}" {{ $key == 0 ? 'checked' : '' }}>
                                                        <div class="promo-text-v2">
                                                            <span>
                                                                {{ method_exists($promo, 'tr') ? $promo->tr('name') : $promo->name }}
                                                                @if(!empty($promo->link))
                                                                    <a href="{{ locale_url($promo->link) }}" target="_blank" onclick="event.stopPropagation();" style="color: #1b7ad8; text-decoration: underline; font-size: 13px; margin-left: 4px;">({{ ui('common.view_details', 'Xem chi tiết') }})</a>
                                                                @endif
                                                            </span>
                                                            <div class="active-extra-text">
                                                                @if(isset($config->good_price) && $config->good_price == 0)
                                                                    ({{ ui('product.deducted_at_checkout', 'Sẽ được giảm trừ tại trang thanh toán') }})
                                                                @elseif(!empty($promo->text_active))
                                                                    ({{ method_exists($promo, 'tr') ? $promo->tr('text_active') : $promo->text_active }})
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                        @endif

                                        <!-- BƯỚC 2: QUÀ TẶNG KÈM THEO -->
                                        @if($laptop->gift->count() && isset($no_gifts))
                                        <div class="promo-item-v2">
                                            <div class="promo-number-v2">{{ $step_num++ }}</div>
                                            <div class="promo-box-v2">
                                                <span class="promo-box-title-v2">{{ ui('product.choose_1_gift', 'Chọn 1 trong các quà:') }}</span>
                                                <div class="promo-options-wrap" id="giftOptions">
                                                    
                                                    @if(isset($no_gifts) && $no_gifts->count() > 0 && $laptop->type == 'laptop')
                                                        @foreach($no_gifts as $key => $no_gift)
                                                        <label class="promo-radio-row fpt-promo-item">
                                                            <input type="radio" name="giftSelectOption" value="{{ $no_gift->id }}" data-discount="{{ $no_gift->price }}" {{ $key == 0 ? 'checked' : '' }}>
                                                            <div class="promo-text-v2">
                                                                <span>{{ method_exists($no_gift, 'tr') ? $no_gift->tr('title') : $no_gift->title }}</span>
                                                            </div>
                                                        </label>
                                                        @endforeach
                                                    @endif

                                                    @if($laptop->gift->count() > 0)
                                                        @php $isGiftChecked = (!isset($no_gifts) || $no_gifts->count() == 0) ? 'checked' : ''; @endphp
                                                        <label class="promo-radio-row fpt-promo-item align-items-start">
                                                            <input type="radio" name="giftSelectOption" value="has_gift" {{ $isGiftChecked }} style="margin-top: 10px;">
                                                            <div class="promo-text-v2 w-100">
                                                                <span style="display:block; margin-bottom: 4px; margin-top: 8px;">{{ ui('product.receive_gift_bundle', 'Nhận bộ quà tặng kèm:') }}</span>
                                                                <ul class="pg-gift-list-v2">
                                                                    @foreach ($laptop->gift as $index => $gift)
                                                                    <li>{{ method_exists($gift, 'tr') ? $gift->tr('name') : $gift->name }}</li>
                                                                    @endforeach
                                                                </ul>
                                                            </div>
                                                        </label>
                                                    @endif

                                                </div>
                                            </div>
                                        </div>
                                        @endif
                                        @if($laptop->type == 'laptop' || $laptop->type == 'may-ban')
                                            @foreach($morePromotions as $promo)
                                            <div class="promo-item-v2 align-items-center">
                                                <div class="promo-number-v2">{{ $step_num++ }}</div>
                                                <div class="promo-text-inline">
                                                    {!! \App\Support\AppleProseNormalizer::render(method_exists($promo, 'tr') ? $promo->tr('description') : $promo->description, $laptop->tr('name')) !!}
                                                </div>
                                            </div>
                                            @endforeach
                                        @endif
                                    </div>
                                </div>
                                @endif
                                
                                <div class="b2b-contact-wrapper mt-3">
                                    <button type="button" class="btn btn-block p-2 d-flex align-items-center justify-content-center" data-toggle="modal" data-target="#b2bContactModal" style="border: 1px solid #48a3f6; background: #f4f9fd; color: #1b7ad8; border-radius: 5px; font-weight: 600; cursor: pointer; transition: all 0.3s;">
                                        <i class="fas fa-building mr-2" style="font-size: 18px;"></i>
                                        <div class="text-left">
                                            <div style="font-size: 14px;">{{ ui('product.ask_b2b_quote', 'ƯU ĐÃI RIÊNG CHO DOANH NGHIỆP/DỰ ÁN') }}</div>
                                            <div style="font-size: 11px; font-weight: normal; color: #555;">Full VAT, CO/CQ &amp; B2B Wholesale Quote</div>
                                        </div>
                                    </button>
                                </div>
                                <div class="purchase-action-wrapper mt-3">
                                    {{ csrf_field() }}
                                    @if ($laptop->status == 1)
                                        
                                        <!-- THAY THẾ KHỐI NÀY: Bọc 2 nút vào Flexbox để nằm ngang -->
                                        <div style="display: flex; gap: 10px; width: 100%;">
                                            <button type="button" class="btn-add-cart" onClick="onAddToCart({{ $config->id }}, this)">
                                                <strong><i class="fas fa-cart-plus"></i> {{ mb_strtoupper(ui('common.add_to_cart', 'Thêm vào giỏ hàng')) }}</strong>
                                                <span>{{ ui('cart.continue_shopping', 'Thêm để mua tiếp') }}</span>
                                            </button>

                                            <button type="button" class="btn-buy-now" style="flex: 1; margin-bottom: 0;" onClick="onSubmitCart({{ $config->id }})">
                                                {{ mb_strtoupper(ui('common.buy_now', 'Mua ngay')) }}
                                                <span>{{ ui('product.buy_now_sub', 'Giao hàng tận nơi hoặc nhận tại cửa hàng') }}</span>
                                            </button>
                                        </div>

                                    @elseif (in_array($laptop->status, [2, 3, 4]))
                                        <a href="tel:0949121368" class="btn-buy-now d-block text-center text-decoration-none p-1" style="background: #f39c12; border-color: #e67e22;">
                                            {{ mb_strtoupper(ui('product.call_to_order', 'Gọi đặt hàng')) }}
                                            <span>{{ ui('product.call_us', 'Vui lòng gọi') }}</span>
                                        </a>
                                    @elseif ($laptop->status == 0)
                                        <button class="btn-buy-now" style="background: #95a5a6; border-color: #7f8c8d; cursor: not-allowed;" disabled>
                                            {{ mb_strtoupper(ui('common.out_of_stock', 'Hết hàng')) }}
                                            <span>{{ ui('common.no_results', 'Vui lòng tham khảo các sản phẩm khác') }}</span>
                                        </button>
                                    @endif
                                    <!--
                                    <div class='bk-btn btn--half'></div>
                                         <button type="button" class="btn-installment" onclick="onSubmitInstallment({{$config->id}}, '{{ route('laptop.cart.tragop', [$laptop->slug,$config->id]) }}')">
                                            TRẢ GÓP 0%
                                            <span>Duyệt nhanh qua điện thoại</span>
                                        </button>
                                        
                                        <div class='bk-btn btn--half'></div>
                                        <button class="btn-installment-card">
                                            TRẢ GÓP QUA THẺ
                                            <span>Visa, Master, JCB</span>
                                        </button> -->
                                </div>

                                <a href="https://zalo.me/{{ $laptop->telephone?$laptop->telephone->zalo:App\Model\Telephone::first()->zalo }}" target="_blank" class="chat_zalo" style="text-decoration: none;">
                                    <img loading="lazy" src="/templates/laptopre/assets/images/zalo.png" alt="zalo-icon" class="zalo-icon-img">
                                    <span>{{ ui('product.chat_consult_now', 'Chat để được tư vấn ngay (8:00 - 20:00)') }} <i class="fas fa-long-arrow-alt-right ml-1"></i></span>
                                    <input type="hidden" value="1" class="bk-product-qty">
                                </a>
                            </div>
                        </div>
                        
                    @if($hasAnyCombo)
                    <div class="sidebar-section border-box-radius z-combo-section" id="combo" data-main-config="{{ $config->id }}">
                        <div class="z-combo-section-head">
                            <div class="z-combo-section-title-wrap">
                                <span class="z-combo-head-icon"><i class="fas fa-bolt"></i></span>
                                <h3 class="h3-title mb-0">{{ !empty($upsaleMetaTexts['upsale_main_title']) ? $upsaleMetaTexts['upsale_main_title'] : ui('product.upsale_title', 'Ưu đãi mua kèm giá sốc') }}</h3>
                            </div>
                            <span class="z-combo-head-hint"><i class="far fa-hand-point-up"></i> {{ ui('product.upsale_hint', 'Chạm vào thẻ để chọn') }}</span>
                        </div>

                        <div class="z-combo-wrapper">
                            @foreach($upsaleGroups as $groupKey => $groupItems)
                                @php
                                    $firstUp = $groupItems->first();
                                    $firstCfg = $firstUp->config ?? null;
                                    $firstProd = $firstCfg->color->product ?? null;
                                @endphp

                                @if($firstCfg && $firstProd)
                                    @php
                                        $rawLabel = $upsaleTabLabels[$groupKey] ?? $groupKey;
                                        $cleanGroupName = preg_replace('/^[0-9.]+\s*/', '', $rawLabel);
                                        $firstName = $firstCfg->tr('name') ?: $firstProd->tr('name');
                                        $firstDetailUrl = function_exists('locale_url')
                                            ? locale_url(route('laptop.laptop.detail', ['type' => $firstProd->type, 'detail' => $firstCfg->slug ?: $firstProd->slug], false))
                                            : route('laptop.laptop.detail', ['type' => $firstProd->type, 'detail' => $firstCfg->slug ?: $firstProd->slug]);

                                        // Tính giá gốc và giá sau giảm của sản phẩm đầu tiên
                                        $originPrice = (int) $firstUp->origin_price;
                                        $dealPrice   = (int) $firstUp->calculated_upsale_price;
                                        $savedAmount = max(0, $originPrice - $dealPrice);

                                        // Chuỗi hiển thị trên Badge (-5% hoặc -50.000đ)
                                        $firstBadgeText = '';
                                        if ($savedAmount > 0) {
                                            $firstBadgeText = ($firstUp->discount_type === 'percent')
                                                ? '-' . rtrim(rtrim(number_format($firstUp->discount_value, 1, '.', ''), '0'), '.') . '%'
                                                : '-' . number_format($savedAmount, 0, ',', '.') . 'đ';
                                        }

                                        // Chuỗi ISO Countdown của sản phẩm đầu tiên (nếu có)
                                        $firstCountdownIso = '';
                                        if (!empty($firstUp->countdown_at)) {
                                            try {
                                                $dtFirst = \Carbon\Carbon::parse($firstUp->countdown_at);
                                                if ($dtFirst->isFuture()) {
                                                    $firstCountdownIso = $dtFirst->format('Y-m-d\TH:i:s');
                                                }
                                            } catch (\Exception $e) {
                                                $firstCountdownIso = '';
                                            }
                                        }

                                        // Tìm mức giảm cao nhất trong nhóm (theo % hoặc theo số tiền) để làm tiêu đề Header
                                        $maxPercentInGroup = 0;
                                        $maxFixedInGroup   = 0;
                                        foreach ($groupItems as $gItem) {
                                            $gOrigin = (int) $gItem->origin_price;
                                            $gDeal   = (int) $gItem->calculated_upsale_price;
                                            $gSave   = max(0, $gOrigin - $gDeal);
                                            if ($gItem->discount_type === 'percent' && $gItem->discount_value > $maxPercentInGroup) {
                                                $maxPercentInGroup = $gItem->discount_value;
                                            } elseif ($gItem->discount_type === 'fixed' && $gSave > $maxFixedInGroup) {
                                                $maxFixedInGroup = $gSave;
                                            }
                                        }
                                    @endphp

                                    <div class="z-combo-item-group" id="group-{{ $groupKey }}" data-group="{{ $groupKey }}">
                                        <input type="checkbox"
                                            name="buy_upsale[{{ $groupKey }}]"
                                            id="chk_{{ $groupKey }}"
                                            class="z-combo-checkbox"
                                            data-group="{{ $groupKey }}"
                                            value="{{ $firstCfg->id }}">

                                        <input type="hidden"
                                            name="qty_upsale[{{ $groupKey }}]"
                                            id="qty_input_{{ $groupKey }}"
                                            value="1">

                                        <label for="chk_{{ $groupKey }}" class="z-combo-card" id="card_{{ $groupKey }}">
                                            <div class="z-combo-card-header">
                                                @php
                                                    $customTabTitle = $upsaleMetaTexts['upsale_tab_' . $groupKey] ?? '';
                                                @endphp
                                                <span class="z-header-title">
                                                    <i class="fas fa-tag mr-1"></i>
                                                    @if(!empty($customTabTitle))
                                                        {{ $customTabTitle }}
                                                    @elseif($maxFixedInGroup > 0)
                                                        {{ ui('product.upsale_buy_with', 'Mua kèm') }} {{ $cleanGroupName }} {{ ui('product.upsale_save_up_to', 'giảm đến') }} {{ number_format($maxFixedInGroup, 0, ',', '.') }}đ
                                                    @elseif($maxPercentInGroup > 0)
                                                        {{ ui('product.upsale_buy_with', 'Mua kèm') }} {{ $cleanGroupName }} {{ ui('product.upsale_save_up_to', 'giảm đến') }} {{ rtrim(rtrim(number_format($maxPercentInGroup, 1, '.', ''), '0'), '.') }}%
                                                    @else
                                                        {{ ui('product.upsale_buy_with', 'Mua kèm') }} {{ $cleanGroupName }} {{ ui('product.upsale_special_price', 'giá ưu đãi') }}
                                                    @endif
                                                </span>

                                                <span class="z-combo-state-pill">
                                                    <span class="z-state-unselected">
                                                        <span class="z-fake-checkbox"></span> {{ ui('product.upsale_select', 'Chọn mua') }}
                                                    </span>
                                                    <span class="z-state-selected">
                                                        <i class="fas fa-check-circle"></i> {{ ui('product.upsale_selected', 'Đã chọn') }}
                                                    </span>
                                                </span>
                                            </div>

                                            <div class="z-combo-card-body">
                                                <div class="z-combo-img-box">
                                                    <img src="/upload/{{ $firstProd->picture ?? '' }}"
                                                        alt="{{ $firstName }}"
                                                        class="z-combo-img"
                                                        id="img-preview-{{ $groupKey }}"
                                                        loading="lazy">
                                                    <span class="z-combo-hot-dot" id="hot-preview-{{ $groupKey }}" style="{{ $firstUp->is_hot ? '' : 'display:none;' }}">HOT</span>
                                                </div>

                                                <div class="z-combo-info">
                                                    <a href="{{ $firstDetailUrl }}"
                                                    target="_blank"
                                                    class="z-combo-name"
                                                    id="name-preview-{{ $groupKey }}"
                                                    onclick="event.stopPropagation()">
                                                        {{ $firstName }}
                                                    </a>

                                                    <div class="z-combo-prices">
                                                        <span class="z-combo-price-new"
                                                            id="price-preview-{{ $groupKey }}"
                                                            data-raw-price="{{ $dealPrice }}"
                                                            data-raw-saved="{{ $savedAmount }}"
                                                            data-qty="1">
                                                            {{ number_format($dealPrice, 0, ',', '.') }}đ
                                                        </span>

                                                        <span class="z-combo-price-old"
                                                            id="old-price-preview-{{ $groupKey }}"
                                                            data-raw-oldprice="{{ $originPrice }}"
                                                            style="{{ $originPrice > $dealPrice ? '' : 'display:none;' }}">
                                                            {{ number_format($originPrice, 0, ',', '.') }}đ
                                                        </span>

                                                        <span class="z-combo-discount-badge"
                                                            id="badge-preview-{{ $groupKey }}"
                                                            style="{{ !empty($firstBadgeText) ? '' : 'display:none;' }}">
                                                            {{ $firstBadgeText }}
                                                        </span>
                                                    </div>

                                                    <!-- ĐỒNG HỒ COUNTDOWN TRÊN THẺ SIDEBAR (ẨN NẾU RỖNG) -->
                                                    <div class="z-combo-countdown js-upsale-countdown"
                                                        id="countdown-preview-{{ $groupKey }}"
                                                        data-countdown="{{ $firstCountdownIso }}"
                                                        style="{{ !empty($firstCountdownIso) ? '' : 'display:none;' }}">
                                                        <i class="fas fa-stopwatch"></i>
                                                        <span>{{ ui('product.upsale_ends_in', 'Kết thúc sau:') }}</span>
                                                        <span class="z-cd-timer" data-role="timer">--:--:--</span>
                                                    </div>
                                                </div>
                                            </div>

                                            @if($groupItems->count() > 1)
                                                <button type="button"
                                                        class="z-combo-btn-change"
                                                        onclick="event.preventDefault(); event.stopPropagation(); openComboModal('{{ $groupKey }}')">
                                                    <i class="fas fa-exchange-alt mr-1"></i>
                                                    {{ ui('product.upsale_swap_other', 'Đổi sản phẩm khác') }} ({{ $groupItems->count() }} {{ ui('product.upsale_options', 'lựa chọn') }})
                                                </button>
                                            @endif
                                        </label>
                                    </div>
                                @endif
                            @endforeach
                        </div>

                        <div class="z-combo-summary-bar" id="zComboSummaryBar" style="display: none;">
                            <div class="z-combo-summary-info">
                                <div class="z-combo-summary-line">
                                    <i class="fas fa-shopping-basket mr-1"></i>
                                    {{ ui('product.upsale_chosen', 'Đã chọn') }} <strong id="zComboTotalCount">0</strong> {{ ui('product.upsale_items_unit', 'món mua kèm') }}:
                                    <strong class="z-combo-summary-total" id="zComboTotalPrice">0đ</strong>
                                </div>
                                <div class="z-combo-summary-save" id="zComboTotalSavedWrap" style="display: none;">
                                    <i class="fas fa-piggy-bank mr-1"></i> {{ ui('product.upsale_you_save', 'Tiết kiệm thêm') }} <strong id="zComboTotalSaved">0đ</strong>
                                </div>
                            </div>
                            <button type="button" class="z-combo-quick-buy-btn" onclick="onSubmitCart({{ $config->id }}, this)">
                                <i class="fas fa-bolt mr-1"></i> {{ ui('product.upsale_buy_bundle', 'Mua kèm ngay') }}
                            </button>
                        </div>
                    </div>

                    <!-- ==================== MODAL CHỌN SẢN PHẨM MUA KÈM ==================== -->
                    <div class="modal fade z-combo-modal" id="zComboModal" tabindex="-1" role="dialog" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered z-modal-dialog" role="document">
                            <div class="modal-content z-modal-content">

                                <div class="modal-header z-modal-header">
                                    <div class="z-modal-head-text">
                                        <h5 class="z-modal-title"><i class="fas fa-gift text-primary mr-1"></i> {{ ui('product.upsale_modal_title', 'Chọn sản phẩm mua kèm ưu đãi') }}</h5>
                                        <span class="z-modal-subtitle">{{ ui('product.upsale_modal_subtitle', 'Giá ưu đãi áp dụng khi mua kèm máy chính (tối đa 1 sản phẩm / nhóm)') }}</span>
                                    </div>
                                    <button type="button" class="z-modal-close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>

                                <div id="zComboModalDynamicWrap" data-loaded="0" data-url="{{ locale_url('/laptopre/upsale-modal/' . $config->id) }}">
                                    <div class="th-lazy-loading-box"><i class="fas fa-spinner fa-spin"></i> {{ ui('common.loading', 'Đang tải...') }}</div>
                                </div>

                                <div class="modal-footer z-modal-footer">
                                    <div class="z-modal-summary">
                                        <div class="z-summary-label">{{ ui('product.upsale_currently_selecting', 'Đang chọn:') }} <strong id="z-modal-selected-name">...</strong></div>
                                        <div class="z-summary-price">
                                            {{ ui('product.upsale_deal_price', 'Giá mua kèm:') }} <strong class="text-danger" id="z-modal-selected-price">0đ</strong>
                                            <span class="z-summary-saved" id="z-modal-selected-saved"></span>
                                            <span class="z-summary-countdown js-upsale-countdown"
                                                id="z-modal-selected-countdown"
                                                data-countdown=""
                                                style="display: none;">
                                                <i class="fas fa-stopwatch"></i> <span data-role="timer">--:--:--</span>
                                            </span>
                                        </div>
                                    </div>
                                    <button type="button" class="z-modal-footer-btn" id="btnConfirmZCombo" data-dismiss="modal">
                                        <i class="fas fa-check-circle mr-1"></i> {{ ui('product.upsale_confirm', 'Xác nhận chọn') }}
                                    </button>
                                </div>

                            </div>
                        </div>
                    </div>
                    @endif
                        @php
                            $validViewedProducts = [];
                            if (session()->has('view_products') && is_iterable(session()->get('view_products'))) {
                                foreach (session()->get('view_products') as $__vp) {
                                    if (is_object($__vp) && !($__vp instanceof \__PHP_Incomplete_Class) && !empty($__vp->slug) && !empty($__vp->type)) {
                                        $validViewedProducts[] = $__vp;
                                    }
                                }
                            }
                        @endphp
                        @if(count($validViewedProducts) > 0)
                        <div class="viewed-products-section border-box-radius" id="daxem">
                            <div class="viewed-header-compact">
                                <h3 class="v-title">{{ ui('product.viewed_products', 'Sản phẩm đã xem') }}</h3>
                                <a href="javascript:void(0)" class="v-clear-history" onclick="clearViewedHistory('all')">{{ ui('product.clear_history', 'Xóa lịch sử') }}</a>
                            </div>
                            <div class="viewed-products-slider compact-slider">
                                @foreach($validViewedProducts as $product)
                                <div class="v-product-card-compact">
                                    <div class="v-card-inner">
                                        <a href="{{ locale_url(route('laptop.laptop.detail', ['type' => $product->type, 'detail' => $product->slug], false)) }}" class="v-product-link-compact">
                                            <div class="v-product-img-compact">
                                                <img src="/upload/{{ $product->picture }}" alt="{{ $product->tr('name') }}" loading="lazy" decoding="async" width="70" height="70">
                                            </div>
                                            <div class="v-product-info-compact">
                                                <h4 class="v-product-name-compact">{{ $product->tr('name') }}</h4>
                                                <div class="v-price-new-compact">{{ number_format($product->min_price, 0, ',', '.') }}đ</div>
                                            </div>
                                        </a>
                                        <button class="v-btn-remove" title="{{ ui('product.remove_from_history', 'Xóa khỏi lịch sử') }}" onclick="clearViewedHistory({{ $product->id }}, this)">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                @if($sameLaptops->count())
                <div class="related-products border-box-radius" id="cungdong">
                    <h2>{{ ui('product.same_price_products', 'Các sản phẩm cùng mức giá') }}</h2>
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
                                    'showInStock' => true,
                                ])
                            @endif
                        @endforeach
                    </div>
                </div>
                @endif

                <div class="features-section border-box-radius" id="thuonghieu">
                    <div class="features-grid">
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img loading="lazy" src="/templates/laptopre/assets/images/thuonghieu.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">{{ ui('product.trust_brand_title', 'Thương hiệu đảm bảo') }}</p>
                                <p class="feature-desc">{{ ui('product.trust_brand_desc', 'Nhập khẩu, bảo hành chính hãng') }}</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img loading="lazy" src="/templates/laptopre/assets/images/doi-tra.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">{{ ui('product.trust_return_title', 'Đổi trả dễ dàng') }}</p>
                                <p class="feature-desc">{{ ui('product.trust_return_desc', 'Theo chính sách đổi trả tại Thanh Hương') }}</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img loading="lazy" src="/templates/laptopre/assets/images/giao-hang.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">{{ ui('product.trust_shipping_title', 'Giao hàng miễn phí') }}</p>
                                <p class="feature-desc">{{ ui('product.trust_shipping_desc', 'Trên toàn quốc') }}</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img loading="lazy" src="/templates/laptopre/assets/images/chat-luong.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">{{ ui('product.trust_quality_title', 'Sản phẩm chất lượng') }}</p>
                                <p class="feature-desc">{{ ui('product.trust_quality_desc', 'Đảm bảo tương thích và độ bền cao') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        <div id='bk-modal'></div>
        <div class="mobile-action-bar d-flex d-md-none">
            @php $isMobBarEn = function_exists('current_locale') && current_locale() === 'en'; @endphp
            @if ($laptop->status == 1)  
                <a href="javascript:void(0)" class="m-btn btn-cart-outline" onclick="onAddToCart({{ $config->id }}, this)">
                    <i class="fas fa-cart-plus"></i>
                    <span>{{ ui('product.add_to_cart_short', $isMobBarEn ? 'Add' : 'Thêm giỏ') }}</span>
                </a>

                <a href="javascript:void(0)" onclick="onSubmitCart({{ $config->id }})" class="m-btn btn-buy-now">
                    <strong>{{ mb_strtoupper(ui('common.buy_now', 'Mua ngay')) }}</strong>
                    <span>{{ $isMobBarEn ? 'Home delivery' : 'Giao tận nơi' }}</span>
                </a>
            @elseif (in_array($laptop->status, [2, 3, 4]))
                <a href="tel:0949121368" class="btn-buy-now d-block text-center text-decoration-none p-1" style="background: #f39c12; border-color: #e67e22;">
                    {{ $isMobBarEn ? 'CALL FOR CONSULTATION' : 'GỌI TƯ VẤN ĐẶT HÀNG' }}
                    <span>{{ $isMobBarEn ? 'Contact us for suitable alternatives' : 'Liên hệ để tìm sản phẩm thay thế phù hợp' }}</span>
                </a>
            @elseif ($laptop->status == 0)
                <button class="btn-buy-now" style="background: #95a5a6; border-color: #7f8c8d; cursor: not-allowed;" disabled>
                    {{ mb_strtoupper(ui('common.out_of_stock', 'Hết hàng')) }}
                    <span>{{ $isMobBarEn ? 'Please browse other products' : 'Vui lòng tham khảo các sản phẩm khác' }}</span>
                </button>
            @endif
        </div>

        <div class="m-sheet-overlay" id="install-overlay"></div>
        <div class="m-bottom-sheet" id="install-sheet">
            <div class="sheet-header">
                <b>{{ $isMobBarEn ? 'Select installment method' : 'Chọn hình thức trả chậm' }}</b>
                <button class="sheet-close" id="btn-close-install"><i class="fas fa-times"></i></button>
            </div>
            <div class="sheet-body">
                <a href="#" class="sheet-option">
                    <div class="sheet-icon-wrap" style="background: #e3f2fd; color: #1b7ad8;">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <div class="sheet-info">
                        <strong>{{ $isMobBarEn ? 'Via Credit Card (0%)' : 'Qua thẻ tín dụng (0%)' }}</strong>
                        <span>Visa, Mastercard, JCB, Amex</span>
                    </div>
                    <i class="fas fa-chevron-right sheet-arrow"></i>
                </a>

                <a href="#" class="sheet-option">
                    <div class="sheet-icon-wrap" style="background: #e8f5e9; color: #2e7d32;">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="sheet-info">
                        <strong>{{ $isMobBarEn ? 'Via Finance Company (0%)' : 'Qua công ty tài chính (0%)' }}</strong>
                        <span>{{ $isMobBarEn ? '5-minute fast approval' : 'Duyệt hồ sơ trong 5 phút' }}</span>
                    </div>
                    <i class="fas fa-chevron-right sheet-arrow"></i>
                </a>

                <a href="#" class="sheet-option">
                    <div class="sheet-icon-wrap" style="background: #fff3e0; color: #f57c00;">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="sheet-info">
                        <strong>{{ $isMobBarEn ? 'Buy Now Pay Later' : 'Mua trước trả sau' }} <span class="badge badge-danger ml-1" style="font-size: 9px; padding: 3px 5px;">{{ $isMobBarEn ? 'NEW' : 'MỚI' }}</span></strong>
                        <span>MWG Paylater, Kredivo, Home Paylater</span>
                    </div>
                    <i class="fas fa-chevron-right sheet-arrow"></i>
                </a>
            </div>
        </div>

<!-- MODAL HTML -->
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
                        <h5>{{ ui('product.b2b_modal_title', 'Nhận Báo Giá Doanh Nghiệp') }}</h5>
                        <p>{{ ui('product.b2b_modal_sub', 'Cam kết giá tốt nhất - Phản hồi trong 15 phút') }}</p>
                    </div>
                </div>
                <!-- Nút close nằm gọn góc phải -->
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff">
                    <span aria-hidden="true">× <span class="close-css">{{ ui('common.close', 'Đóng') }}</span></span>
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
                            <i class="fas fa-headset"></i> {{ ui('product.b2b_4_branches', 'Hỗ trợ khẩn cấp qua 4 chi nhánh') }}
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
                    <a href="{{ locale_url('/ban-hang-doanh-nghiep') }}" target="_blank" class="th-b2b-premium-link">
                        <i class="fas fa-medal"></i> {{ ui('product.b2b_view_benefits', 'Xem quyền lợi dành riêng cho Doanh nghiệp & Đại lý') }}
                    </a>

                    <!-- ĐƯỜNG PHÂN CÁCH -->
                    <div class="th-b2b-divider">
                        <span>{{ ui('product.b2b_or_fill_form', 'Hoặc điền form tư vấn') }}</span>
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
                        <span class="th-radio-label">{{ ui('cart.salutation', 'Danh xưng:') }}</span>
                        <label class="th-radio-wrap">
                            <input type="radio" name="gender" value="Anh" {{ $b2bGenderVal === 'Anh' ? 'checked' : '' }}>
                            <span>{{ ui('cart.mr', 'Anh') }}</span>
                        </label>
                        <label class="th-radio-wrap">
                            <input type="radio" name="gender" value="Chị" {{ $b2bGenderVal === 'Chị' ? 'checked' : '' }}>
                            <span>{{ ui('cart.ms', 'Chị') }}</span>
                        </label>
                    </div>

                    <div class="th-form-grid">
                        <div class="th-input-group">
                            <input type="text" name="fullname" class="th-input" placeholder="{{ ui('cart.fullname_req', 'Họ và tên (*)') }}" value="{{ $b2bFullnameVal }}" required>
                            <i class="far fa-user"></i>
                        </div>
                        <div class="th-input-group">
                            <input type="tel" name="phone" class="th-input" placeholder="{{ ui('cart.phone_req', 'Số điện thoại (*)') }}" value="{{ $b2bPhoneVal }}" required>
                            <i class="fas fa-phone-alt"></i>
                        </div>
                    </div>

                    <div class="th-input-group">
                        <input type="text" name="company" class="th-input" placeholder="{{ ui('product.b2b_company_ph', 'Tên Công ty / Tổ chức (Tùy chọn)') }}" value="{{ $b2bCompanyVal }}">
                        <i class="far fa-building"></i>
                    </div>

                    <div class="th-input-group">
                        <input type="text" name="masothue" class="th-input" placeholder="{{ ui('product.b2b_tax_ph', 'Mã số thuế (Tùy chọn)') }}" value="{{ $b2bTaxVal }}">
                        <i class="fas fa-hashtag"></i>
                    </div>

                    <div class="th-input-group">
                        <input type="email" name="email" class="th-input" placeholder="{{ ui('product.b2b_email_ph', 'Email nhận báo giá (Tùy chọn)') }}" value="{{ $b2bEmailVal }}">
                        <i class="far fa-envelope"></i>
                    </div>
                    
                    <div class="th-input-group">
                        <textarea name="note" class="th-input th-textarea" rows="2" placeholder="{{ ui('product.b2b_note_ph', 'Ghi chú (VD: Cần mua 10 máy, cần xuất VAT...)') }}"></textarea>
                        <i class="far fa-comment-dots"></i>
                    </div>

                    <!-- NÚT GỬI & SECURITY TEXT -->
                    <button type="button" class="th-submit-btn" onclick="SubmitCustomerRegister()">
                        <i class="far fa-paper-plane"></i> {{ mb_strtoupper(ui('product.b2b_submit', 'Gửi yêu cầu ngay')) }}
                    </button>
                    
                    <div class="th-secure-text">
                        <i class="fas fa-shield-alt"></i> {{ ui('product.b2b_privacy_note', 'Thông tin được cam kết bảo mật tuyệt đối.') }}
                    </div>
                    
                </div>
            </form>
        </div>
    </div>
</div>
    @stop
    @section('footer')
    @php
        $ecoKey = 'default';
        foreach (['laptop-moi', 'laptop-moi-chinh-hang', 'laptop-moi-nhap-khau', 'laptop-cu-re-hon-toi-70'] as $wSlug) {
            if ($laptop->parameter->where('slug_value', $wSlug)->first()) {
                $ecoKey = $wSlug;
                break;
            }
        }
        $detailJsCfg = [
            'urls' => [
                'policy'      => locale_url('/laptopre/detail-policy'),
                'ecosystem'   => locale_url('/laptopre/detail-ecosystem?w=' . $ecoKey),
                'upsaleModal' => locale_url('/laptopre/upsale-modal/' . $config->id),
                'b2bContact'  => route('ajax.b2b.contact'),
            ],
            'i18n' => [
                'loading'           => ui('common.loading', 'Đang tải...'),
                'sending'           => ui('common.sending', 'Đang gửi...'),
                'sending_upper'     => mb_strtoupper(ui('common.sending', 'Đang gửi...')),
                'processing'        => ui('common.processing', 'Đang xử lý...'),
                'redirecting'       => ui('common.redirecting', 'Đang chuyển hướng...'),
                'please_wait'       => ui('common.please_wait', 'Vui lòng đợi'),
                'adding'            => ui('product.adding_to_cart', 'Đang thêm...'),
                'adding_upper'      => mb_strtoupper(ui('product.adding_to_cart', 'Đang thêm...')),
                'added_upper'       => mb_strtoupper(ui('product.added_to_cart', 'Đã thêm')),
                'to_cart'           => ui('product.to_cart', 'Vào giỏ hàng'),
                'added_full'        => ui('product.added_to_cart_full', 'Đã thêm vào giỏ'),
                'error_try_again'   => ui('common.error_try_again', 'Có lỗi xảy ra, vui lòng thử lại sau!'),
                'server_error'      => ui('common.server_error', 'Lỗi kết nối mạng, vui lòng thử lại sau!'),
                'alert_enter_name'  => ui('cart.alert_enter_name', 'Vui lòng nhập Họ và Tên!'),
                'alert_enter_phone' => ui('cart.alert_enter_phone', 'Vui lòng nhập Số điện thoại hợp lệ!'),
                'b2b_send_success'  => ui('product.b2b_send_success', 'Gửi yêu cầu thành công! Chúng tôi sẽ sớm liên hệ.'),
                'policy_more'       => ui('product.view_all_privileges', 'Xem thêm tất cả đặc quyền'),
                'policy_collapse'   => ui('product.collapse_privileges', 'Thu gọn danh sách đặc quyền'),
                'promo_incl'        => ui('product.price_includes_promo_prefix', 'Giá trên đã bao gồm khuyến mãi'),
                'promo_excl'        => ui('product.price_excludes_promo_prefix', 'Giá trên chưa bao gồm khuyến mãi'),
                'and_priv'          => ui('product.and_service_privileges', 'và đặc quyền dịch vụ'),
                'exclusive_priv'    => ui('product.exclusive_privileges_for_you', 'Đặc quyền dịch vụ dành riêng cho bạn'),
                'promo_ends_in'     => ui('product.promo_ends_in', 'Khuyến mãi kết thúc sau'),
                'rv'                => $rvI18n ?? [],
            ],
        ];
    @endphp
    <script>window.TH_DETAIL_CFG = @json($detailJsCfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);</script>
    <script src="/templates/laptopre/assets/js/detail-page.js?v={{ @filemtime(public_path('templates/laptopre/assets/js/detail-page.js')) ?: 1 }}" defer></script>
    <script src="https://pc.baokim.vn/js/bk_plus_v2.popup.js" defer></script>
        <div id="imageModal" class="img-modal" style="display: none;">
            <span class="close-modal" id="closeModal">×</span>
            <img alt="Ảnh phóng to" loading="lazy" class="img-modal-content" id="modalImageSrc">
        </div>

    @stop
    @section('header')
    @php
        $trProdName = (string) $laptop->tr('name');
        $trProdDesc = (string) $laptop->tr('description');
        $cleanDesc = html_entity_decode(html_entity_decode($trProdDesc !== '' ? $trProdDesc : $trProdName, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');
        $cleanDesc = strip_tags($cleanDesc);
        $cleanDesc = preg_replace('/\s+/', ' ', trim($cleanDesc));
        // SEO: giới hạn meta description ~160 ký tự, cắt tại khoảng trắng gần nhất
        if (mb_strlen($cleanDesc) > 160) {
            $cut = mb_substr($cleanDesc, 0, 157);
            $sp = mb_strrpos($cut, ' ');
            $cleanDesc = rtrim(mb_substr($cut, 0, $sp !== false && $sp > 100 ? $sp : 157), ' ,.;:-') . '…';
        }
        $seoProdTitle = (($laptop->type == 'laptop' && stripos(ltrim($trProdName), 'laptop') !== 0) ? 'Laptop ' : '') . $trProdName;
    @endphp
        <title>{{ $seoProdTitle }}</title>

        <meta name="description" content="{{ $cleanDesc }}" />
        <meta property="og:title" content="{{ $seoProdTitle }}" />
        <meta property="og:description" content='{{ $cleanDesc }}' />
        <meta property="og:image" content="{{ url('/upload/' . ltrim((string) $laptop->picture, '/')) }}" />
        <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
        <meta itemprop="name" content="Thanh Hương Technology" />
        <meta itemprop="description" content='{{ $cleanDesc }}' />
        <meta itemprop="image" content= "/upload/{{ $laptop->picture }}" />
        <meta property="og:locale" content="{{ current_locale() === 'en' ? 'en_US' : 'vi_VN' }}" />
        <meta property="og:type" content="article" />
        <!-- Og Image -->
        <meta property="og:image:secure_url" content="{{ url('/upload/' . ltrim((string) $laptop->picture, '/')) }}" />
        <meta property="og:image:type" content="image/png" />
        <meta property="og:image:width" content="1200" />
        <meta property="og:image:height" content="627" />
        <meta property="og:image:alt" content="{{ $trProdName }}" />
        @php
            // 1. Xử lý mã định danh MPN
            $rawMasanpham = $config->masanpham ?? $laptop->masanpham ?? '';
            $mpnCode = trim(explode(';', $rawMasanpham)[0]);
            
            // Tạo SKU dự phòng nếu máy không có mã (dùng ID sản phẩm)
            $skuCode = !empty($mpnCode) ? $mpnCode : 'TH-' . ($config->id ?? $laptop->id ?? rand(1000,9999));

            // 2. Xử lý vòng lặp mảng hình ảnh
            $imageArray = [];
            $imageArray[] = url('/upload/' . $laptop->picture);

            if (isset($config->color->picture) && $config->color->picture->count() > 0) {
                foreach ($config->color->picture->sortBy('position') as $picture) {
                    $imageArray[] = url('/upload/' . $picture->url);
                }
            }
            $imageArray = array_values(array_unique($imageArray));

            // 3. Xử lý giá tiền Schema đồng bộ theo MerchantPricing (good_price=0 giữ full giá, good_price=1 trừ 1 promo + 1 no_gift)
            $schemaPricing = \App\Support\MerchantPricing::calculate(
                $config,
                $laptop,
                null,
                (isset($no_gifts) && $no_gifts->count() > 0) ? (int) $no_gifts->first()->price : 0
            );
            $currentPrice = $schemaPricing['effective'] > 0
                ? $schemaPricing['effective']
                : ($config->price_promotion ?? $laptop->min_price ?? 0);
        @endphp

        <script type="application/ld+json">
        {
            "@context": "https://schema.org/",
            "@type": "Product",
            "name": "{{ $trProdName }}",
            "description": "{{ $cleanDesc }}",
            "image": {!! json_encode($imageArray, JSON_UNESCAPED_SLASHES) !!},
            "sku": "{{ $skuCode }}",
            
            @if(!empty($mpnCode))
            "mpn": "{{ $mpnCode }}",
            "identifier": {
                "@type": "PropertyValue",
                "propertyID": "mpn",
                "value": "{{ $mpnCode }}"
            },
            @endif

            "brand": {
                "@type": "Brand",
                "name": "{{ $laptop->parameter->where('slug_name', 'hang-san-xuat')->count() ? $laptop->parameter->where('slug_name', 'hang-san-xuat')->first()->tr('value') : 'Thanh Hương' }}"
            },
            {!! \App\Support\ProductSchema::ratingJson($laptop, $reviews ?? []) !!}
            "offers": {
                "@type": "Offer",
                "url": "{{ url()->current() }}",
                "priceCurrency": "VND",
                "price": {{ $currentPrice }},
                "itemCondition": "https://schema.org/NewCondition",
                "availability": "{{ \App\Support\ProductSchema::availability($laptop->status ?? 1) }}",
                "seller": {
                    "@type": "Organization",
                    "name": "Thanh Hương Technology"
                }
            }
        }
        </script>
    @php
    // Khởi tạo mảng Schema với cấp đầu tiên là Trang chủ
    $breadcrumbList = [
        [
            "@type" => "ListItem",
            "position" => 1,
            "name" => ui('common.home', 'Trang chủ'),
            "item" => locale_url('/')
        ]
    ];
    $position = 2; 

    // Cấp 2: Danh mục loại sản phẩm
    if ($laptop->type == 'laptop') {
        if ($laptop->parameter->where('slug_value', 'laptop-moi')->first()) {
            $breadcrumbList[] = [
                "@type" => "ListItem",
                "position" => $position++,
                "name" => ui('product.laptop_new_page', 'Laptop mới'),
                "item" => locale_url('/laptop-moi')
            ];
        } elseif ($laptop->parameter->where('slug_value', 'laptop-moi-nhap-khau')->first()) {
            $breadcrumbList[] = [
                "@type" => "ListItem",
                "position" => $position++,
                "name" => ui('product.laptop_new_imported', 'Laptop mới nhập khẩu'),
                "item" => locale_url('/laptop-moi-nhap-khau')
            ];
        } elseif ($laptop->parameter->where('slug_value', 'laptop-moi-chinh-hang')->first()) {
            $breadcrumbList[] = [
                "@type" => "ListItem",
                "position" => $position++,
                "name" => ui('product.laptop_new_official', 'Laptop mới chính hãng'),
                "item" => locale_url('/laptop-moi-chinh-hang')
            ];
        } elseif ($laptop->parameter->where('slug_value', 'laptop-cu-re-hon-toi-70')->first()) {
            $breadcrumbList[] = [
                "@type" => "ListItem",
                "position" => $position++,
                "name" => ui('home.cat_laptop_used', 'Laptop cũ'),
                "item" => locale_url('/laptop-cu')
            ];
        }
    } else {
        $category = App\Model\Category::withTranslation()->where('slug', 'like', $laptop->type)->first();
        if ($category) {
            $breadcrumbList[] = [
                "@type" => "ListItem",
                "position" => $position++,
                "name" => $category->tr('name'),
                "item" => locale_url('/' . $laptop->type)
            ];
        }
    }

    // Cấp 3: Danh mục theo Hãng sản xuất
    $brandParam = $laptop->parameter->where('slug_name', 'hang-san-xuat')->first();
    if ($brandParam) {
        $isOld = $laptop->parameter->where('slug_value', 'laptop-cu-re-hon-toi-70')->first();
        $baseSlug = isset($category) ? $category->slug : $laptop->type;
        $baseName = isset($category) ? $category->tr('name') : 'Laptop';

        if ($isOld) {
            $breadcrumbList[] = [
                "@type" => "ListItem",
                "position" => $position++,
                "name" => $baseName . ' ' . $brandParam->tr('value') . (current_locale() === 'en' ? ' Used' : ' Cũ'),
                "item" => locale_url('/' . $baseSlug . '-' . $brandParam->slug_value . '-cu')
            ];
        } else {
            $breadcrumbList[] = [
                "@type" => "ListItem",
                "position" => $position++,
                "name" => $baseName . ' ' . $brandParam->tr('value'),
                "item" => locale_url('/' . $baseSlug . '-' . $brandParam->slug_value)
            ];
        }
    }

    // Cấp 4: Tên sản phẩm hiện tại (rất quan trọng cho trang chi tiết)
    $breadcrumbList[] = [
        "@type" => "ListItem",
        "position" => $position++,
        "name" => $trProdName,
        "item" => url()->current()
    ];
@endphp

<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": {!! json_encode($breadcrumbList, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
}
</script>
        <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
        <link rel="stylesheet" href="{{ min_asset('css/detail-pc.css') }}">
        <link rel="stylesheet" href="{{ min_asset('css/slide.css') }}">
        {{-- slick.min.css & magnific-popup.min.css đã được nạp thống nhất tại header.blade.php --}}
        {{-- Đã nạp bản .min.js (defer) ở header/footer --}}
        {{-- Đã nạp bản .min.js (defer) ở header/footer --}}
        @if(config('services.tiktok.pixel_id'))
        <script>
            (function() {
                var m = window.location.search.match(/[?&]ttclid=([^&]+)/);
                if (m && m[1]) {
                    document.cookie = "ttclid=" + encodeURIComponent(m[1]) + "; path=/; max-age=2592000; SameSite=Lax";
                }
            })();
            if (!window.TiktokAnalyticsObject) {
                !function (w, d, t) {
                    w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js",o=n&&n.partner;ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=document.createElement("script");n.type="text/javascript",n.async=!0,n.src=r+"?sdkid="+e+"&lib="+t;e=document.getElementsByTagName("script")[0];e.parentNode.insertBefore(n,e)};
                    ttq.load('{{ config("services.tiktok.pixel_id") }}');
                    ttq.page();
                }(window, document, 'ttq');
            }
        </script>
        @endif
    @stop
    
    @section('dynamic')
        @php
            $isCatalogItem = \App\Services\TiktokEventsService::isCatalogLaptop($laptop);
            $ttPricing = \App\Support\MerchantPricing::calculate($config, $laptop, $detailTargetedPromos ?? null, $detailNoGiftVal ?? null);
            $tiktokViewPrice = (int) round($ttPricing['effective'] > 0 ? $ttPricing['effective'] : ($config->price ?? 0));

            $shouldFireTiktokVc = config('services.tiktok.pixel_id') && $isCatalogItem && ($tiktokViewPrice > 0);
            $tiktokItemPayload = null;
            $vcEventId = '';
            $hashedSessionPhoneVc = '';

            if ($shouldFireTiktokVc) {
                $tiktokSku = \App\Services\TiktokEventsService::resolveContentId($config, $laptop);
                $tiktokBrandName = \App\Services\TiktokEventsService::resolveBrand($laptop);
                $tiktokProductName = trim($laptop->name . (!empty($config->name) ? ' (' . $config->name . ')' : ''));

                $tiktokItemPayload = [
                    'content_id'       => $tiktokSku,
                    'content_type'     => 'product',
                    'content_name'     => $tiktokProductName,
                    'content_category' => $laptop->type ?? 'laptop',
                    'brand'            => $tiktokBrandName,
                    'price'            => $tiktokViewPrice,
                    'quantity'         => 1,
                ];

                $vcEventId = 'vc_' . $config->id . '_' . uniqid();
                $sessionPhoneForTt = session()->get('current_customer_phone', '');

                \App\Services\TiktokEventsService::track(
                    'ViewContent',
                    $vcEventId,
                    [$tiktokItemPayload],
                    $tiktokViewPrice,
                    [
                        'phone'       => $sessionPhoneForTt,
                        'external_id' => $sessionPhoneForTt,
                    ],
                    $laptop->name
                );

                if (!empty($sessionPhoneForTt)) {
                    $normPhoneVc = \App\Services\TiktokEventsService::normalizePhoneE164($sessionPhoneForTt);
                    $hashedSessionPhoneVc = $normPhoneVc ? \App\Services\TiktokEventsService::hashSha256($normPhoneVc) : '';
                }
            }
        @endphp

        <script>
            window.dataLayer = window.dataLayer || [];
            dataLayer.push({
                'event': 'view_detail',
                'remarketing_data': {
                    'ecomm_prodid': '{{ $laptop->id }}',
                    'ecomm_pagetype': 'product',
                    'ecomm_totalvalue': {{ $laptop->max_price ?? 0 }}
                }
            });
        </script>

        <script>
            (function() {
                var m = window.location.search.match(/[?&]ttclid=([^&]+)/);
                if (m && m[1]) {
                    document.cookie = "ttclid=" + encodeURIComponent(m[1]) + "; path=/; max-age=2592000; SameSite=Lax";
                }
            })();

            window.tiktokCurrentProduct = @json($tiktokItemPayload);

            window.fireTiktokBrowserSafe = function(eventName, payload, eventId, identifyObj) {
                var pixelId = '{{ config("services.tiktok.pixel_id") }}';
                if (!pixelId || !payload) return;
                var attempts = 0, bootstrapped = false;
                var timer = setInterval(function() {
                    attempts++;
                    if (attempts === 8 && typeof window.ttq === 'undefined' && !bootstrapped) {
                        bootstrapped = true;
                        !function (w, d, t) {
                            w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var s=d.createElement("script");s.type="text/javascript",s.async=!0,s.src=r+"?sdkid="+e+"&lib="+t;var f=d.getElementsByTagName("script")[0];f.parentNode.insertBefore(s,f)};
                            ttq.load(pixelId);
                            ttq.page();
                        }(window, document, 'ttq');
                    }
                    if (typeof window.ttq !== 'undefined' && typeof window.ttq.track === 'function') {
                        clearInterval(timer);
                        try {
                            var tracker = (window.ttq._i && window.ttq._i[pixelId] && typeof window.ttq.instance === 'function')
                                ? window.ttq.instance(pixelId)
                                : window.ttq;
                            if (identifyObj && Object.keys(identifyObj).length > 0 && typeof tracker.identify === 'function') {
                                tracker.identify(identifyObj);
                            }
                            tracker.track(eventName, payload, eventId ? { event_id: String(eventId) } : {});
                        } catch (e) {}
                    } else if (attempts >= 25) {
                        clearInterval(timer);
                    }
                }, 200);
            };

            @if($shouldFireTiktokVc)
            window.fireTiktokBrowserSafe(
                'ViewContent',
                {
                    content_id: window.tiktokCurrentProduct.content_id,
                    contents: [window.tiktokCurrentProduct],
                    content_type: 'product',
                    value: {{ $tiktokViewPrice }},
                    currency: 'VND'
                },
                '{{ $vcEventId }}',
                {!! $hashedSessionPhoneVc ? "{ phone_number: '" . $hashedSessionPhoneVc . "' }" : "null" !!}
            );
            @endif
        </script>
        @php
            $recBrandParam = $laptop->parameter->where('slug_name', 'hang-san-xuat')->first();
            $recNeedParams = $laptop->parameter->whereIn('slug_name', ['nhu-cau', 'dong-may'])->pluck('slug_value')->filter()->values()->all();
            $recPriceVal   = (int) (($config->price_promotion ?? 0) > 0 ? $config->price_promotion : ($config->price ?? 0));
            $recSpecStr    = implode(' ', array_filter([
                (string) ($laptop->name ?? ''),
                (string) ($laptop->config_public_1 ?? ''),
                (string) ($laptop->config_public_2 ?? ''),
                (string) ($laptop->config_public_3 ?? ''),
                (string) ($laptop->config_public_4 ?? ''),
                (string) ($config->name ?? ''),
            ]));
            $recOrigPrice  = (int) ($config->price ?? 0);
            $recIsSale     = ((int) ($laptop->flash_sale ?? 0) === 1)
                || ($recOrigPrice > $recPriceVal && $recPriceVal > 0 && (($recOrigPrice - $recPriceVal) / $recOrigPrice) >= 0.13);
            $recSignalData = [
                'id'       => (int) $laptop->id,
                'title'    => (string) ($laptop->name ?? ''),
                'brand'    => $recBrandParam ? strtolower(trim((string) $recBrandParam->slug_value)) : '',
                'price'    => $recPriceVal,
                'needs'    => $recNeedParams,
                'cpu_tier' => \App\Support\HomeRecommendationEngine::detectCpuTier($recSpecStr),
                'ram_gb'   => \App\Support\HomeRecommendationEngine::detectRamGb($recSpecStr),
                'ssd_gb'   => \App\Support\HomeRecommendationEngine::detectSsdGb($recSpecStr),
                'has_dgpu' => \App\Support\HomeRecommendationEngine::detectDiscreteGpu($recSpecStr),
                'type'     => strtolower(trim((string) ($laptop->type ?? 'laptop'))),
                'is_sale'  => $recIsSale ? 1 : 0,
            ];
        @endphp
        <script>
            window.TH_PAGE_REC_SIGNAL = @json($recSignalData);
        </script>
    @endsection
