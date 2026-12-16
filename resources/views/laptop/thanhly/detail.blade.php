    @extends('templates.laptop.master')
    @section('content')
    <style>
        #bk-btn-installment,
        #bk-btn-installment-amigo,
        #bk-btn-paynow,
        .bk-btn-installment,
        .bk-btn-installment-amigo,
        .bk-btn-paynow {
            width: 100%;
            margin-bottom: 0px;
            padding: .375rem .75rem;
        }
        /* =========================================
        CUSTOM CSS CHO NÚT THANH TOÁN BẢO KIM
        ========================================= */

        /* Hộp chứa 2 nút: Dùng Flexbox để chia đều 50/50 và tạo khoảng cách */
        .bk-btn-box {
            display: flex;
            gap: 10px; /* Khoảng cách giữa 2 nút */
            width: 100%;
            margin-top: 15px;
        }

        /* Cấu trúc chung của cả 2 nút */
        .bk-btn-box button {
            flex: 1; /* Mỗi nút chiếm 1 nửa */
            display: flex !important;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 10px 5px !important;
            border: none !important;
            border-radius: 8px !important; /* Bo góc mềm mại */
            color: #ffffff !important;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        /* --- NÚT MUA NGAY (Màu Đỏ Gradient) --- */
        .bk-btn-box .bk-btn-paynow {
            background: linear-gradient(180deg, #48a3f6, #1370b9) !important;
            box-shadow: 0 4px 10px rgba(225, 27, 30, 0.2) !important;
        }
        .bk-btn-box .bk-btn-paynow:hover {
            background: linear-gradient(180deg, #1775bf, #4267b2) !important;
            transform: translateY(-1px);
        }

        /* --- NÚT TRẢ GÓP (Màu Xanh Gradient) --- */
        .bk-btn-box .bk-btn-installment {
            background: linear-gradient(180deg, #288ad6, #0159A0) !important;
            box-shadow: 0 4px 10px rgba(1, 89, 160, 0.2) !important;
        }
        .bk-btn-box .bk-btn-installment:hover {
            background: linear-gradient(180deg, #0159A0, #00457d) !important;
            transform: translateY(-1px);
        }

        /* --- ĐỊNH DẠNG CHỮ BÊN TRONG --- */
        .bk-btn-box button strong {
            font-size: 15px !important;
            font-weight: 700 !important;
            text-transform: uppercase; /* In hoa dòng tiêu đề */
            margin-bottom: 3px;
            display: block;
            letter-spacing: 0.5px;
        }

        .bk-btn-box button span {
            font-size: 12px !important;
            font-weight: 400 !important;
            line-height: 1.3;
            display: block;
            opacity: 0.9; /* Làm chữ phụ mờ đi một chút cho sang */
        }

        /* --- RESPONSIVE CHO MOBILE --- */
        @media (max-width: 576px) {
            .bk-btn-box {
                gap: 8px; /* Thu hẹp khoảng cách trên mobile */
            }
            .bk-btn-box button strong {
                font-size: 13px !important;
            }
            .bk-btn-box button span {
                font-size: 11px !important;
            }
        }
    </style>
        <main class="main-content">
            <div class="container p-0">
                <nav class="breadcrumb" aria-label="breadcrumb">
                    <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
                    <span class="separator">›</span>
                    <a href="#">Hàng thanh lý</a>
                </nav>

                @php
                    $hasGallerySection = $laptop->color && $laptop->color->first() && $laptop->color->first()->picture && $laptop->color->first()->picture->count() > 0;
                    $hasComboSection = $laptop->products && $laptop->products->where('active', 1)->count() > 0;
                    $hasSameProductsSection = isset($sameLaptops) && $sameLaptops->count() > 0;

                    $allPolicies = [];
                    for ($i = 1; $i <= 6; $i++) {
                        $title = $laptop->{'p_title' . $i};
                        $desc  = $laptop->{'p_description' . $i};
                        if (!empty($title)) {
                            $allPolicies[] = (object) [
                                'icon_html' => '<span class="policy-image-icon" style="display: inline-flex; align-items: center; justify-content: center; font-size: 18px; color: #0159a0;"><i class="fa fa-dot-circle"></i></span>',
                                'title'     => $title,
                                'content'   => $desc,
                                'link'      => null,
                            ];
                        }
                    }
                    if (isset($laptop->policies) && $laptop->policies->count() > 0) {
                        foreach ($laptop->policies as $item) {
                            if (strtolower(trim((string) ($item->type ?? ''))) !== 'active') {
                                continue;
                            }
                            $iconHtml = !empty($item->font_awesome)
                                ? '<span class="policy-image-icon" style="display: inline-flex; align-items: center; justify-content: center; font-size: 18px; color: #0159a0;">' . $item->font_awesome . '</span>'
                                : '<span class="policy-image-icon" style="display: inline-flex; align-items: center; justify-content: center; font-size: 18px; color: #0159a0;"><i class="fa fa-dot-circle"></i></span>';

                            $policyTitle = (function_exists('current_locale') && current_locale() === 'en' && !empty($item->question_en))
                                ? $item->question_en
                                : $item->question;
                            $policyContent = (function_exists('current_locale') && current_locale() === 'en' && !empty($item->answer_en))
                                ? $item->answer_en
                                : $item->answer;

                            $allPolicies[] = (object) [
                                'icon_html' => $iconHtml,
                                'title'     => $policyTitle,
                                'content'   => $policyContent,
                                'link'      => $item->link ?? null,
                            ];
                        }
                    }
                @endphp

                <div id="nav-anchor"></div>
                <div id="mobile-sticky-nav" class="mobile-sticky-nav">
                    <div class="sticky-nav-scroll">
                        @if($hasGallerySection)
                        <a href="#hinh-anh" class="sticky-nav-link active">Hình ảnh</a>
                        @endif
                        <a href="#cau-hinh" class="sticky-nav-link {{ !$hasGallerySection ? 'active' : '' }}">Cấu hình</a>
                        <a href="#gia-khuyen-mai" class="sticky-nav-link">Giá/ Khuyến mãi</a>
                        @if($hasComboSection)
                        <a href="#combo" class="sticky-nav-link">Mua kèm</a>
                        @endif
                        @if(count($allPolicies) > 0)
                        <a href="#chinh-sach" class="sticky-nav-link">Chính sách</a>
                        @endif
                        <a href="#thong-so" class="sticky-nav-link">Thông số</a>
                        @if($hasSameProductsSection)
                        <a href="#cungdong" class="sticky-nav-link">Sản phẩm cùng mức giá</a>
                        @endif
                        <a href="#thuonghieu" class="sticky-nav-link">Cam kết chất lượng</a>
                    </div>
                </div>

                <div class="two-column-layout mt-2">
                    
                    <div class="left-column">
                        @if ($laptop->color->first()->picture->count())
                        <div class="product-gallery border-box-radius" id="hinh-anh">
                            @php
                                $nhuCaus = $laptop->parameter->where('slug_name', 'nhu-cau');
                            @endphp
                            @if($nhuCaus->count())
                            <div class="usecase-dropdown-wrapper">
                                <div class="usecase-trigger">
                                    <i class="fas fa-clipboard-check"></i> Xem nhu cầu phù hợp <i class="fas fa-angle-down ml-1"></i>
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
                                            <i class="fas {{ $icon }}"></i> {{ $nc->value }}
                                        </span>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                            @endif
                        <script>
                            document.addEventListener('DOMContentLoaded', function() {
                                const usecaseWrappers = document.querySelectorAll('.usecase-dropdown-wrapper');

                                usecaseWrappers.forEach(wrapper => {
                                    const trigger = wrapper.querySelector('.usecase-trigger');
                                    
                                    trigger.addEventListener('click', function(e) {
                                        // Chỉ áp dụng click đóng mở trên giao diện điện thoại/tablet (dưới 992px)
                                        if (window.innerWidth < 992) {
                                            e.preventDefault();
                                            e.stopPropagation();
                                            
                                            // Đóng các khối khác nếu có nhiều sản phẩm trên 1 trang
                                            usecaseWrappers.forEach(w => {
                                                if (w !== wrapper) w.classList.remove('is-open');
                                            });

                                            // Bật/tắt khối hiện tại
                                            wrapper.classList.toggle('is-open');
                                        }
                                    });
                                });

                                // Khi người dùng chạm ra ngoài khoảng trắng thì tự động đóng menu lại
                                document.addEventListener('click', function(e) {
                                    if (window.innerWidth < 992) {
                                        if (!e.target.closest('.usecase-dropdown-wrapper')) {
                                            usecaseWrappers.forEach(w => w.classList.remove('is-open'));
                                        }
                                    }
                                });
                            });
                        </script>

                            <div class="slider-main popup-gallery">
                                <div class="slide-item" data-mfp-src="/upload/{{ $laptop->picture }}" title="{{ $laptop->name }}">
                                    <img class="bk-product-image" src="/upload/{{ $laptop->picture }}" alt="{{$laptop->id}}">
                                </div>
                                @foreach ($laptop->color->first()->picture->sortBy('position') as $key => $picture)
                                <div class="slide-item" data-mfp-src="/upload/{{ $picture->url }}" title="{{ $laptop->name }}">
                                    <img data-src="/upload/{{ $picture->url }}" alt="{{$picture->id}}" class="lazyload" loading="lazy">
                                </div>
                                @endforeach
                                <div class="slide-item" data-mfp-src="/templates/laptopre/assets/images/dong-goi.jpg" title="Đóng gói">
                                    <img class="lazyload" loading="lazy" data-src="/templates/laptopre/assets/images/dong-goi.jpg" alt="{{$laptop->name}}">
                                </div>
                            </div>

                            <div class="image-counter">
                                <span id="current-slide">1</span>/<span id="total-slides">{{ $laptop->color->first()->config->first()->color->first()->picture->count() }}</span>
                            </div>

                            <div class="slider-nav">
                                
                                <div class="thumb-wrapper">
                                    <div class="item-thumb special-box" title="Xem điểm nổi bật">
                                        <i class="fas fa-star"></i>
                                        <span>Nổi bật</span>
                                    </div>
                                </div>
                                
                                @foreach ($laptop->color->first()->picture->sortBy('position') as $key => $picture)
                                    <div class="thumb-wrapper">
                                        <div class="item-thumb">
                                            <img class="lazyload" loading="lazy" data-src="/upload/{{ $picture->url }}" alt="{{$picture->id}}">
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
                                    <div class="item-thumb special-box" title="Trong hộp có gì">
                                        <i class="fas fa-box-open"></i>
                                        <span>Đóng gói</span>
                                    </div>
                                </div>
                                
                            </div>
                        </div>
                        @endif
                        
                        @if(($laptop->type == 'laptop' || $laptop->type == 'may-ban' || $laptop->type == 'man-hinh-may-tinh') && $config->noibat_param)
                        <div class="th-highlight-specs border-box-radius">
                            <div class="specs-header">
                                <h2 class="specs-title">Thông số nổi bật</h2>
                                <!-- Gọi hàm scrollToSpecs thay cho setTimeout cũ -->
                                <a href="#thong-so" class="btn-view-all" onclick="scrollToSpecs(event)">Xem tất cả thông số</a>
                            </div>
                            
                            {!! method_exists($config, 'tr') ? $config->tr('noibat_param') : $config->noibat_param !!}
                        </div>
                        @endif
                        @if(count($allPolicies) > 0)
                        <div class="th-policy-tgdd border-box-radius" id="chinh-sach">
                            <h2 class="policy-heading">Cam kết khi mua hàng tại Thanh Hương Technology</h2>

                            <!-- DANH SÁCH CAM KẾT -->
                            <ul class="policy-list" id="policyListContainer">
                                @foreach ($allPolicies as $index => $policy)
                                    {{-- Nếu index >= 4 (tức là từ mục thứ 5 trở đi), thêm class d-none và hidden-policy để ẩn --}}
                                    <li class="{{ $index >= 4 ? 'd-none hidden-policy' : '' }}">
                                        
                                        {!! $policy->icon_html !!}
                                        
                                        <div class="policy-text">
                                            {!! $policy->title !!}
                                            
                                            @if(!empty($policy->link))
                                                <a href="{{ $policy->link }}" target="_blank" style="color: #0159a0; cursor: pointer;">(Xem chi tiết)</a>
                                            @else
                                                <a data-toggle="modal" data-target="#modal-policy-{{ $index }}" style="color: #0159a0; cursor: pointer;">(Xem chi tiết)</a>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>

                            <!-- NÚT XEM THÊM (Chỉ hiển thị nếu tổng số chính sách > 4) -->
                            @if (count($allPolicies) > 3)
                                <button type="button" class="toggle-policy-btn" data-expanded="false" onclick="togglePolicyContent(this)">
                                    Xem thêm tất cả cam kết <i class="fa fa-angle-down"></i>
                                </button>
                            @endif

                            <!-- ======================================================= -->
                            <!-- DANH SÁCH MODAL (Đưa ra ngoài thẻ ul để chuẩn HTML)     -->
                            <!-- ======================================================= -->
                            @foreach ($allPolicies as $index => $policy)
                                <div class="modal fade" id="modal-policy-{{ $index }}" tabindex="-1" role="dialog" aria-hidden="true">
                                    <div class="modal-dialog modal-answer" role="document">
                                        <div class="modal-header">
                                            <h5 class="modal-title text-white">{!! strip_tags($policy->title) !!}</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times; <span class="close-css">Đóng</span></span>
                                            </button>
                                        </div>
                                        <div class="modal-content">
                                            <div class="modal-body th-apple-prose">
                                                {!! \App\Support\AppleProseNormalizer::render($policy->content, strip_tags($policy->title ?? $laptop->name)) !!}
                                            </div>
                                            <div class="modal-footer mx-auto">
                                                <button type="button" class="btn btn-secondary mx-auto" data-dismiss="modal">Đóng</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                        </div>
                        @endif
                        <script>
                            function togglePolicyContent(el) {
                                let parentSection = document.getElementById('chinh-sach');
                                if (!parentSection) return;

                                let hiddenItems = parentSection.querySelectorAll('.hidden-policy');
                                let isExpanded = el.getAttribute('data-expanded') === 'true';

                                if (isExpanded) {
                                    // Thu gọn: Ẩn lại các cam kết từ số 5 trở đi
                                    hiddenItems.forEach(item => item.classList.add('d-none'));
                                    el.innerHTML = 'Xem thêm tất cả cam kết <i class="fa fa-angle-down"></i>';
                                    el.setAttribute('data-expanded', 'false');
                                    
                                    // Cuộn mượt màn hình lên đầu khối Chính sách để khách dễ theo dõi sau khi thu gọn
                                    parentSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                                } else {
                                    // Mở rộng: Hiển thị tất cả cam kết
                                    hiddenItems.forEach(item => item.classList.remove('d-none'));
                                    el.innerHTML = 'Thu gọn danh sách cam kết <i class="fa fa-angle-up"></i>';
                                    el.setAttribute('data-expanded', 'true');
                                }
                            }
                        </script>
                        <div class="product-tabs border-box-radius" id="thong-so">
                            <div class="tabs-header">
                                @if($config->beauty_param)
                                <button class="tab-btn active" data-target="specs">Thông số kĩ thuật</button>
                                @endif
                                <button class="tab-btn @if(!$config->beauty_param) active @endif" data-target="info">Thông tin sản phẩm</button>
                                <button class="tab-btn" data-target="reviews">Đánh giá sản phẩm</button>
                                <button class="tab-btn" data-target="qa">Câu hỏi thường gặp</button>
                            </div>
                            <div class="tabs-content">
                                {!! method_exists($config, 'tr') ? $config->tr('beauty_param') : $config->beauty_param !!}

                                <div class="tab-panel @if(!$config->beauty_param) active @endif" id="info">
                                    <div class="article-preview-container">
                                        <div class="article-content-inner th-apple-prose">
                                            {!! \App\Support\AppleProseNormalizer::render(method_exists($config, 'tr') ? $config->tr('description') : $config->description, method_exists($laptop, 'tr') ? $laptop->tr('name') : $laptop->name) !!}
                                        </div>
                                        <div class="article-fade"></div>
                                    </div>
                                    <button type="button" class="btn-read-more" onclick="openArticleModal()">
                                        Xem thêm bài viết <i class="fas fa-chevron-down"></i>
                                    </button>
                                </div>

                                <div class="article-modal-overlay" id="articleModal">
                                    <div class="article-modal-box">
                                        <div class="article-modal-header">
                                            <h3><i class="fas fa-newspaper"></i> Thông tin sản phẩm</h3>
                                            <button type="button" class="btn-close-article" onclick="closeArticleModal()">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                        <div class="article-modal-body th-apple-prose">
                                            @php $__modalCfg = @$laptop->color->first() ? @$laptop->color->first()->config->first() : null; @endphp
                                            {!! \App\Support\AppleProseNormalizer::render($__modalCfg ? (method_exists($__modalCfg, 'tr') ? $__modalCfg->tr('description') : $__modalCfg->description) : '', method_exists($laptop, 'tr') ? $laptop->tr('name') : $laptop->name) !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-panel" id="reviews">
                                    <div class="product-reviews" style="padding: 0;">
                                        <h2>Đánh giá {{ $laptop->name }}</h2>

                                        @php $__grTab = $laptop->genuineReview; @endphp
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
                                                    <span class="percentage">{{ $laptop->review->count() ? ($laptop->review->where('review', 5)->count() / $laptop->review->count()) * 100 : 0 }}%</span>
                                                </div>
                                                <div class="rating-row">
                                                    <span class="star-count">4</span>
                                                    <i class="fa fa-star"></i>
                                                    <div class="progress-bar">
                                                        <div class="progress-fill" style="width: {{ $laptop->review->count() ? ($laptop->review->where('review', 4)->count() / $laptop->review->count()) * 100 : 0 }}%"></div>
                                                    </div>
                                                    <span class="percentage">{{ $laptop->review->count() ? ($laptop->review->where('review', 4)->count() / $laptop->review->count()) * 100 : 0 }}%</span>
                                                </div>
                                                <div class="rating-row">
                                                    <span class="star-count">3</span>
                                                    <i class="fa fa-star"></i>
                                                    <div class="progress-bar">
                                                        <div class="progress-fill" style="width: {{ $laptop->review->count() ? ($laptop->review->where('review', 3)->count() / $laptop->review->count()) * 100 : 0 }}%"></div>
                                                    </div>
                                                    <span class="percentage">{{ $laptop->review->count() ? ($laptop->review->where('review', 3)->count() / $laptop->review->count()) * 100 : 0 }}%</span>
                                                </div>
                                                <div class="rating-row">
                                                    <span class="star-count">2</span>
                                                    <i class="fa fa-star"></i>
                                                    <div class="progress-bar">
                                                        <div class="progress-fill" style="width: {{ $laptop->review->count() ? ($laptop->review->where('review', 2)->count() / $laptop->review->count()) * 100 : 0 }}%"></div>
                                                    </div>
                                                    <span class="percentage">{{ $laptop->review->count() ? ($laptop->review->where('review', 2)->count() / $laptop->review->count()) * 100 : 0 }}%</span>
                                                </div>
                                                <div class="rating-row">
                                                    <span class="star-count">1</span>
                                                    <i class="fa fa-star"></i>
                                                    <div class="progress-bar">
                                                        <div class="progress-fill" style="width: {{ $laptop->review->count() ? ($laptop->review->where('review', 1)->count() / $laptop->review->count()) * 100 : 0 }}%"></div>
                                                    </div>
                                                    <span class="percentage">{{ $laptop->review->count() ? ($laptop->review->where('review', 1)->count() / $laptop->review->count()) * 100 : 0 }}%</span>
                                                </div>
                                            </div>
                                        </div>

                                        <style>
                                            .comment-module {
                                                width: 100%;
                                                max-width: 600px;
                                                box-sizing: border-box;
                                                font-family: inherit;
                                            }
                                            
                                            /* Vùng chứa input và nút gửi nằm cùng hàng */
                                            .comment-module .input-row {
                                                display: flex;
                                                gap: 10px;
                                                margin-bottom: 12px;
                                                align-items: center;
                                            }
                                            
                                            .comment-module .comment-input {
                                                flex: 1; /* Chiếm toàn bộ không gian còn lại */
                                                padding: 10px; 
                                                border: 1px solid #ddd; 
                                                border-radius: 20px;
                                                box-sizing: border-box; 
                                                outline: none; 
                                                font-size: 14px;
                                                width: 100%;
                                            }
                                            
                                            .comment-module .btn-primary:hover {
                                                background-color: #0056b3;
                                            }

                                            .comment-module .upload-text {
                                                display: inline-flex; align-items: center; gap: 8px; color: #57606a;
                                                background-color: #f6f8fa; padding: 8px 16px; border-radius: 6px;
                                                border: 1px solid #d0d7de; cursor: pointer; font-size: 14px; font-weight: 600;
                                                user-select: none;
                                            }
                                            .comment-module .upload-text i { color: #2da44e; }
                                            .comment-module .media-preview {
                                                display: grid; grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
                                                gap: 12px; margin-top: 12px;
                                            }
                                            .comment-module .preview-item {
                                                position: relative; width: 100%; padding-top: 100%; /* Tạo ô vuông */
                                                border-radius: 8px; overflow: hidden; border: 1px solid #ddd; background: #fafafa;
                                            }
                                            .comment-module .preview-item img, 
                                            .comment-module .preview-item video {
                                                position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover;
                                            }
                                            .comment-module .delete-btn {
                                                position: absolute; top: 4px; right: 4px; background: rgba(0,0,0,0.6); color: #fff;
                                                border: none; border-radius: 50%; width: 22px; height: 22px; cursor: pointer;
                                                display: flex; align-items: center; justify-content: center; padding: 0; z-index: 2;
                                            }
                                            .comment-module .file-summary {
                                                margin-top: 12px; font-size: 13px; color: #65676b; display: none; align-items: center; gap: 6px;
                                            }
                                            .comment-module .file-summary.has-files { display: flex; }
                                            
                                            /* Tối ưu Mobile */
                                            @media (max-width: 480px) {
                                                .comment-module .upload-text { width: 100%; justify-content: center; box-sizing: border-box; }
                                                .comment-module .media-preview { grid-template-columns: repeat(auto-fill, minmax(90px, 1fr)); gap: 8px; }
                                                .comment-module .delete-btn { width: 26px; height: 26px; font-size: 14px; top: 2px; right: 2px;}
                                                /* Giảm padding nút gửi trên điện thoại nhỏ nếu cần */
                                                .comment-module .btn-primary { font-size: 13px; }
                                            }
                                        </style>

                                        <div class="comment-module">
                                            <!-- Bọc input text và button gửi vào chung 1 hàng -->
                                            <div class="input-row">
                                                <input type="text" placeholder="Nhập nội dung bình luận..." class="comment-input" name="comment_text">
                                                <button type="button" class="btn btn-primary">Gửi bình luận</button>
                                            </div>
                                            
                                            <label for="picture" class="upload-text">
                                                <i class="fa fa-camera"></i> Thêm ảnh/video
                                            </label>
                                            <input type="file" id="picture" name="picture[]" accept="image/*, video/*" multiple style="display: none;" />
                                            
                                            <div id="file-summary" class="file-summary">
                                                <i class="fa fa-check-circle" style="color: #28a745;"></i>
                                                <span id="summary-text"></span>
                                            </div>
                                            
                                            <div id="media-preview" class="media-preview"></div>
                                        </div>

                                        <script>
                                            let selectedFilesArray = [];
                                            const fileInput = document.getElementById('picture');
                                            const previewDiv = document.getElementById('media-preview');
                                            const summaryDiv = document.getElementById('file-summary');
                                            const summaryText = document.getElementById('summary-text');

                                            fileInput.addEventListener('change', function(event) {
                                                const newFiles = Array.from(event.target.files);
                                                let tempArray = [...selectedFilesArray, ...newFiles];
                                                
                                                // Đếm thử trước khi cho phép thêm
                                                let imgCount = 0, vidCount = 0;
                                                for (let file of tempArray) {
                                                    if (file.type.startsWith('image/')) imgCount++;
                                                    else if (file.type.startsWith('video/')) vidCount++;
                                                }

                                                if (imgCount > 3) {
                                                    alert('Bạn chỉ được phép tải lên tối đa 3 ảnh!');
                                                    fileInput.value = ''; return;
                                                }
                                                if (vidCount > 1) {
                                                    alert('Bạn chỉ được phép tải lên tối đa 1 video!');
                                                    fileInput.value = ''; return;
                                                }

                                                selectedFilesArray = tempArray;
                                                updateUI();
                                            });

                                            function removeFile(index) {
                                                selectedFilesArray.splice(index, 1);
                                                updateUI();
                                            }

                                            function updateUI() {
                                                previewDiv.innerHTML = '';
                                                let imgCount = 0, vidCount = 0;

                                                selectedFilesArray.forEach((file, index) => {
                                                    const fileURL = URL.createObjectURL(file);
                                                    const container = document.createElement('div');
                                                    container.className = 'preview-item';

                                                    const delBtn = document.createElement('button');
                                                    delBtn.className = 'delete-btn';
                                                    delBtn.type = 'button';
                                                    delBtn.innerHTML = '<i class="fa fa-times"></i>';
                                                    delBtn.onclick = () => removeFile(index);

                                                    let mediaEl;
                                                    if (file.type.startsWith('image/')) {
                                                        imgCount++;
                                                        mediaEl = document.createElement('img');
                                                        mediaEl.src = fileURL;
                                                    } else if (file.type.startsWith('video/')) {
                                                        vidCount++;
                                                        mediaEl = document.createElement('video');
                                                        mediaEl.src = fileURL;
                                                        mediaEl.muted = true;
                                                    }

                                                    container.appendChild(delBtn);
                                                    if (mediaEl) container.appendChild(mediaEl);
                                                    previewDiv.appendChild(container);
                                                });

                                                if (selectedFilesArray.length > 0) {
                                                    summaryDiv.classList.add('has-files');
                                                    let textParts = [];
                                                    if (imgCount > 0) textParts.push(`${imgCount} ảnh`);
                                                    if (vidCount > 0) textParts.push(`${vidCount} video`);
                                                    summaryText.innerText = `Đã chọn ${textParts.join(' và ')}`;
                                                } else {
                                                    summaryDiv.classList.remove('has-files');
                                                }

                                                // Cập nhật lại list file thực tế vào input để khi submit form gửi đi chính xác
                                                const dataTransfer = new DataTransfer();
                                                selectedFilesArray.forEach(file => dataTransfer.items.add(file));
                                                fileInput.files = dataTransfer.files;
                                            }
                                        </script>
                                        @foreach($laptop->genuineReview as $review)
                                        <div class="comment-list">
                                            <div class="comment-item">
                                                <div class="avatar">{{ mb_strtoupper(mb_substr(trim((string) $review->name), 0, 1, 'UTF-8'), 'UTF-8') ?: 'K' }}</div>
                                                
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
                                                    @if ($review->picture != 'review/no-image.png')
                                                    <div class="comment-media">
                                                        
                                                        <div class="media-box">
                                                            <img src="/upload/{{ $review->picture }}" alt="Ảnh đánh giá">
                                                        </div>
                                                        

                                                        <!-- <div class="media-box video-box">
                                                            <video src="https://www.w3schools.com/html/mov_bbb.mp4"></video>
                                                            <div class="video-play-icon">
                                                                <i class="far fa-play-circle"></i>
                                                            </div>
                                                        </div> -->

                                                    </div>
                                                    @endif
                                                    
                                                    <div class="comment-actions">
                                                        <button class="action-btn">
                                                            <i class="fa fa-thumbs-up"></i> 0
                                                        </button>
                                                        <!-- <button class="action-btn">
                                                            <i class="fa fa-reply"></i> Trả lời
                                                        </button> -->
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>

                                @php
                                    $hangSanXuat = $laptop->parameter->where('slug_name', 'hang-san-xuat')->first()?->value;
                                    if ($hangSanXuat) {
                                        $policy_baohanh = App\Model\Policy::where('question', 'like', "%Bảo hành 12 tháng chính hãng {$hangSanXuat}%")->first();
                                    }
                                @endphp
                                <div class="tab-panel" id="qa">
                                    <div class="accordion">
                                        @if(@$policy_baohanh)
                                        <div class="accordion-item active">
                                            <div class="accordion-header">
                                                <span>{{ $policy_baohanh->question }}</span>
                                                <i class="fas fa-chevron-down ml-1"></i>
                                            </div>
                                            <div class="accordion-content">
                                                <div class="accordion-inner">
                                                    <div class="p-3 th-apple-prose">
                                                    {!! \App\Support\AppleProseNormalizer::render(method_exists($policy_baohanh, 'tr') ? $policy_baohanh->tr('answer') : $policy_baohanh->answer, method_exists($laptop, 'tr') ? $laptop->tr('name') : $laptop->name) !!}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        @endif
                                        <div class="accordion-item">
                                            <div class="accordion-header">
                                                <span>Chính sách đổi trả sản phẩm mới</span>
                                                <i class="fas fa-chevron-down ml-1"></i>
                                            </div>
                                            <div class="accordion-content">
                                                <div class="accordion-inner">
                                                    <div class="p-3">
                                                        <span class="">
                                                            <table border="1" cellspacing="0" style="border-collapse:collapse; height:105px; width:100%">
                                                                <tbody>
                                                                    <tr>
                                                                        <td style="height:17px; width:50%"><strong>NỘI DUNG CHÍNH SÁCH</strong></td>
                                                                        <td style="height:17px; text-align:center; width:50%"><strong>ĐIỀU KIỆN AP DỤNG</strong></td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td style="height:17px; width:50%">
                                                                        <p><strong>1)<span style="color:#3498db"> </span>ĐỔI TRẢ MIỄN PHÍ NẾU GIAO HÀNG GẶP SỰ CỐ:</strong><strong>Áp dụng đối với tất cả sản phẩm mới :&nbsp;</strong>&nbsp;Quý khách được<strong> quyền yêu cầu đổi ngay, miễn phí, hoặc trả và không mất phí,</strong> nếu trong quá trình chuyển giao sản phẩm gặp các sự cố sau:&nbsp;</p>

                                                                        <p style="text-align:justify">– Sản phẩm được chuyển/ giao cho khách hàng không đúng với thông tin và mẫu mã sản phẩm trên đơn đặt hàng của khách hàng (như: sản phẩm bị sai về màu sắc, số lượng, kích thước; cấu hình, không còn nguyên vẹn…).</p>

                                                                        <p style="text-align:justify">– Sản phẩm bị thiếu phụ kiện, quà tặng (nếu có) đi kèm.</p>

                                                                        <p style="text-align:justify">– Sản phẩm bị lỗi kỹ thuật do Nhà sản xuất (hỏng hóc về kỹ thuật, lỗi thiết kế, nội dung, khác biệt so với tiêu chuẩn chất lượng công bố của nhà sản xuất).</p>

                                                                        <p style="text-align:justify">– Sản phẩm bị lỗi trong quá trình vận chuyển trước khi đến tay khách hàng (như: sản phẩm có dấu hiệu bị biến dạng, trầy xước, móp méo, nứt vỡ, vấy bẩn,…).</p>

                                                                        <p style="text-align:justify">– Sản phẩm là hàng giả, hàng nhái, hàng fake.</p>

                                                                        <p style="text-align:justify">– &nbsp;Sản phẩm không đúng với số Serial/ iMEI.</p>

                                                                        <p style="text-align:justify">-- Sản phẩm không đúng quy cách, không đúng cam kết trên hợp đồng, không đúng thoả thuận với nhân viên qua zalo, tin nhắn hoặc bằng văn bản.&nbsp;</p>
                                                                        </td>
                                                                        <td style="height:17px; width:50%">&nbsp;Liên hệ với nhân viên bán hàng để thực hiện đổi hoặc trả ngay sản phẩm</td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td style="height:17px; width:50%">
                                                                        <p style="text-align:justify"><strong>2) CHÍNH SÁCH BẢO HÀNH ĐỔI MỚI : <span style="color:#e74c3c">ĐỔI MỚI 100% </span>TRONG<span style="color:#e67e22"> 1</span>&nbsp; THÁNG ĐẦU SỬ DỤNG.</strong></p>

                                                                        <p style="text-align:justify"><strong>ÁP DỤNG VỚI: &nbsp;</strong>Laptop mới&nbsp;- Màn hình lcd - thiết bị mạng - gear - phụ kiện</p>

                                                                        <p style="text-align:justify">&nbsp;</p>
                                                                        </td>
                                                                        <td style="height:17px; width:50%">
                                                                        <ul>
                                                                            <li style="text-align:justify">Sản phẩm còn nguyên vẹn, nguyên tem bảo hành, không móp méo biến dạng, trầy xước, nước vào.&nbsp;Quý khách cần dữ lại võ hộp để được áp dụng chính sách.&nbsp;</li>
                                                                            <li style="text-align:justify">Sản phẩm còn đầy đủ phụ kiện, quà tặng, tem, phiếu bảo hành của sản phẩm, tài liệu hướng dẫn sử dụng.</li>
                                                                            <li style="text-align:justify">Khách hàng giữ lại&nbsp;các giấy tờ mua bán&nbsp;thuận lợi việc đổi trả nhanh chóng.</li>
                                                                            <li style="text-align:justify">Sản phẩm gặp lỗi trong danh mục bảo hành của Hãng sản xuất.</li>
                                                                            <li style="text-align:justify">Áp dụng với sản phẩm chỉ dùng cho mục đích sử dụng cá nhân, không áp dụng việc sử dụng sản phẩm cho mục đích thương mại.&nbsp;</li>
                                                                            <li style="text-align:justify">Trường hợp linh kiện đã ngừng sản xuất, Thanh Hương Technology ẽ đổi sang sản phẩm tương đương.</li>
                                                                            <li style="text-align:justify">Sản phẩm đổi sẽ được kiểm tra nguyên nhân lỗi để đảm bảo sản phẩm lỗi là không do nguyên nhân: Vào, rời vỡ. chập cháy...</li>
                                                                        </ul>
                                                                        </td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td style="height:17px; width:50%">
                                                                        <p style="text-align:justify"><strong>3) Kể từ tháng thứ 2, trong thời hạn bảo hành có cam kết sẽ thực hiện như sau</strong></p>

                                                                        <ul>
                                                                            <li>Sản phẩm sẽ được nhận kiểm tra bảo hành, với cam kết thời gian bảo hành không quá 15 ngày kể từ lúc xác nhận lỗi, và không bảo hành lại trong thời gian 30 ngày kể từ lúc kết thúc bảo hành lần 1. Trường hợp vi phạm sẽ áp dụng hình thức "ĐỔI MÁY" như sau</li>
                                                                        </ul>

                                                                        <p style="text-align:justify">3.1. Quý khách được đổi máy (máy có cấu hình tương đương) trong trường hợp vị phạm cam kết bảo hành nêu trên</p>

                                                                        <p style="text-align:justify">&nbsp;Tháng thứ 2 đến tháng thứ 12: phí 10% giá trị hóa đơn/tháng.</p>

                                                                        <p style="text-align:justify">(VD: tháng thứ 2 phí 10%, tháng thứ 3 phí 20%...)</p>

                                                                        <p style="text-align:justify">Lưu ý: Nếu không có sản phẩm&nbsp; đổi cho Khách hàng thì áp dụng chính sách <strong>Bảo hành </strong>hoặc&nbsp;<strong>Hoàn tiền</strong>&nbsp;với mức phí giảm 50%.</p>

                                                                        <p style="text-align:justify"><strong>3.2) Lỗi phần mềm</strong>&nbsp;không áp dụng, mà chỉ khắc phục lỗi phần mềm</p>

                                                                        <p style="text-align:justify"><strong>3.3) Trường hợp Khách hàng muốn đổi full box</strong> (nguyên thùng, nguyên hộp): ngoài việc áp dụng mức phí đổi trả tại Mục 3.1 thì Khách hàng sẽ trả thêm phí lấy full box tương đương 20% giá trị hóa đơn</p>

                                                                        <p>&nbsp;</p>

                                                                        <p>&nbsp;</p>
                                                                        </td>
                                                                        <td style="height:17px; width:50%">
                                                                        <ul>
                                                                            <li style="text-align:justify">Sản phẩm gặp lỗi trong danh mục bảo hành của Hãng sản xuất.</li>
                                                                            <li style="text-align:justify">Thân máy không trầy xước màn hình (áp dụng cho Điện thoại, Tablet, Laptop, Màn hình máy tính, Máy tính để bàn)</li>
                                                                            <li style="text-align:justify">Sản phẩm chỉ dùng cho mục đích sử dụng cá nhân, không áp dụng việc sử dụng sản phẩm cho mục đích thương mại.&nbsp;</li>
                                                                        </ul>
                                                                        </td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td style="height:17px; width:50%">
                                                                        <p><strong>4) HOÀN TIỀN:</strong> Áp dụng cho sản phẩm lỗi và không lỗi</p>

                                                                        <p>- Tháng đầu tiên kể từ ngày mua: phí 20% giá trị hóa đơn</p>

                                                                        <p>- Tháng thứ 2 đến tháng thứ 12: phí 10% giá trị hóa đơn/tháng.</p>
                                                                        </td>
                                                                        <td style="height:17px; width:50%">
                                                                        <ul>
                                                                            <li style="text-align:justify">Sản phẩm đổi trả phải giữ nguyên 100% hình dạng ban đầu và đủ điều kiện bảo hành của hãng.&nbsp;</li>
                                                                            <li style="text-align:justify">Sản phẩm không gặp các biểu hiện lỗi do người dùng như: Rơi vỡ, vào nước, đập phá, công vênh, nứt vỡ, móp méo, chập cháy...</li>
                                                                            <li style="text-align:justify">Thân máy không trầy xước màn hình (áp dụng cho Điện thoại, Tablet, Laptop, Màn hình máy tính, Máy tính để bàn, đồng hồ)</li>
                                                                            <li style="text-align:justify">Sản phẩm chỉ dùng cho mục đích sử dụng cá nhân, không áp dụng việc sử dụng sản phẩm cho mục đích thương mại.</li>
                                                                            <li style="text-align:justify">Hoàn trả lại đầy đủ hộp, sạc, phụ kiện đi kèm:</li>
                                                                            <li style="text-align:justify">Mất hộp thu phí 2% giá trị hóa đơn đối với nhóm Điện thoại, Tablet, Laptop, Màn hình máy tính, Máy tính để bàn, Máy in</li>
                                                                            <li style="text-align:justify">Mất phụ kiện (Sạc (adatper), pin, cáp chuyển đổi đi kèm, bút...) thu phí theo giá bán tối thiểu trên website và chính hãng (tối đa 5% giá trị hóa đơn) cho tất cả nhóm sản phẩm</li>
                                                                            <li style="text-align:justify">Hoàn trả toàn bộ hàng khuyến mãi. Nếu mất hàng khuyến mãi sẽ thu phí theo mức giá đã được công bố.</li>
                                                                        </ul>
                                                                        </td>
                                                                    </tr>
                                                                </tbody>
                                                            </table>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="accordion-item">
                                            <div class="accordion-header">
                                                <span>Chính sách thanh toán</span>
                                                <i class="fas fa-chevron-down ml-1"></i>
                                            </div>
                                            <div class="accordion-content">
                                                <div class="accordion-inner">
                                                    <div class="p-3">
                                                        <span class="">
                                                            <h4>I. Thanh toán tại cửa hàng</h4>
                                                            <p>Quý khách có thể đến mua hàng & thanh toán trực tiếp tại Cửa hàng với các hình thức sau:</p>

                                                            <p>1) Thanh toán tiền mặt cho nhân viên thu ngân</p>

                                                            <p>2) Thanh toán chuyển khoản theo stk mà nhân viên thu ngân cung cấp</p>

                                                            <p>3) Cà thẻ ATM hoặc thẻ VISA, MasterCard để thanh toán qua hệ thông máy POS đặt tại cửa hàng </p>

                                                            <p>4) Thanh toán trả góp bằng CMND và Bằng Lái Xe (hoặc hộ khẩu) - làm thủ tục tầm 10 -30 phút tại cửa hàng</p>

                                                            <p>5) Thanh toán trả góp qua thẻ tín dụng VISA hoặc MasterCard được cấp bởi 50 ngân hàng trong nước (làm thủ tục mất tầm 3-5 phút)</p>

                                                            <h4>II. Tại nhà/nơi nhận hàng </h4>
                                                            <p>1) Thanh toán cho nhận viên giao hàng trực tiếp tại nhà bằng các hình thức  (tiền mặt, chuyển khoản theo Stk do nhân viên giao hàng cung cấp)</p>

                                                            <p>2) Thanh toán chuyển khoản trực tiếp vào số tài khoản của công ty do nhân viên bán hàng trực tiếp cung cấp.</p>

                                                            <p>3) Trường hợp quý khách muốn cà thẻ thanh toán tại nhà (Quý khách vui lòng yêu cầu nhân viên giao hàng mang theo máy cà thẻ) (chỉ áp dụng trong phạm vi 20 Km từ vị trí showroom của shop)</p>

                                                            <p>4) Quý khách chuyển khoản thanh toán 100% giá trị đơn hàng trước khi giao hàng. Khi nhận hàng quý khách chỉ thanh toán phí vận chuyển hoặc được miễn phí vận chuyển theo chính sách của shop (miễn phí ship cho Laptop, PC và đơn hàng trên 20.000.000đ; các đơn hàng còn lại phí ship COD tùy thuộc vào đơn vị vận chuyển/chuyển phát nhanh).</p></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="right-column">
                        <div class="sidebar border-box-radius" id="cau-hinh">
                            <div class="sidebar-content">

                                <div class="fpt-exclusive-badge">
                                    <i class="fas fa-star"></i> Độc quyền giá tại Thanh Hương Technology
                                </div>

                                <h1 class="fpt-product-title bk-product-name">{{ $laptop->name }}</h1>

                                <div class="fpt-product-meta">
                                    <span class="fpt-meta-sku">Mã SP: {{ $config->masanpham ?? $laptop->masanpham ?? 'Đang cập nhật' }}</span>
                                    <span class="fpt-meta-divider">|</span>
                                    
                                    <div class="fpt-meta-status">
                                        @if ($laptop->status == 1)
                                            <span class="status-pill in-stock" style="font-size: 11px; padding: 2px 6px;">
                                                <i class="fas fa-check-circle"></i> Còn hàng
                                            </span>
                                        @elseif ($laptop->status == 0)
                                            <span class="status-pill out-of-stock" style="font-size: 11px; padding: 2px 6px;">
                                                <i class="fas fa-times-circle"></i> Hết hàng
                                            </span>
                                        @elseif ($laptop->status == 2)
                                            <span class="status-pill coming-soon" style="font-size: 11px; padding: 2px 6px;">
                                                <i class="fas fa-truck"></i> Hàng sắp về
                                            </span>
                                        @elseif ($laptop->status == 3)
                                            <span class="status-pill call-us" style="font-size: 11px; padding: 2px 6px;">
                                                <i class="fas fa-phone-alt"></i> Vui lòng gọi
                                            </span>
                                        @elseif ($laptop->status == 4)
                                            <span class="status-pill temp-out-of-stock" style="font-size: 11px; padding: 2px 6px;">
                                                <i class="fas fa-hourglass-half"></i> Tạm hết hàng
                                            </span>
                                        @endif
                                    </div>

                                    @php $__gr = $laptop->genuineReview; @endphp
                                    <span class="fpt-meta-divider">|</span>
                                    @if($__gr->count() > 0)
                                    <a href="#reviews" class="fpt-meta-rating text-decoration-none js-scroll-reviews" style="color:inherit;"><i class="fa fa-star"></i> {{ number_format((float) $__gr->avg('review'), 1) }} <span>({{ $__gr->count() }} {{ ui('product.reviews_count', 'đánh giá') }})</span></a>
                                    @else
                                    <a href="#reviews" class="fpt-meta-rating text-decoration-none js-scroll-reviews" style="color:#0159a0;font-weight:500;"><i class="far fa-star" style="color:#94a3b8;"></i> <span>{{ ui('product.write_first_review_short', 'Chưa có đánh giá') }}</span></a>
                                    @endif
                                </div>

                                @php
                                    // 1. LOGIC TÍNH TOÁN GIẢM GIÁ HSSV CHUẨN XÁC THEO TỪNG DANH MỤC
                                    $hssv_fixed_discount = 0;
                                    $hssv_title = ""; // Tiêu đề linh hoạt theo loại máy
                                    
                                    $all_slugs = $laptop->parameter->pluck('slug_value')->toArray();
                                    $price_check = $config->price_promotion ?: $config->price;

                                    // Phân loại Laptop
                                    $is_old_laptop = in_array('laptop-cu-re-hon-toi-70', $all_slugs);
                                    $is_new_laptop = in_array('laptop-moi', $all_slugs) || in_array('laptop-moi-chinh-hang', $all_slugs) || in_array('laptop-moi-nhap-khau', $all_slugs);

                                    if ($laptop->type == 'laptop') {
                                        if ($is_old_laptop) {
                                            // LAPTOP CŨ: Giảm 5% tối đa 500.000Đ
                                            $calc_discount = $price_check * 0.05;
                                            $hssv_fixed_discount = min($calc_discount, 500000);
                                            $hssv_title = "Trợ giá Laptop Cũ - HSSV (Giảm 5% tối đa 500k)";
                                            
                                        } elseif ($is_new_laptop) {
                                            // LAPTOP MỚI: Check theo CPU
                                            if (count(array_intersect(['intel-core-i9', 'intel-xeon', 'intel-xeon-series', 'intel-core-ultra', 'amd-ryzen-ai', 'amd-ryzen-9'], $all_slugs))) {
                                                $hssv_fixed_discount = 600000;
                                            } elseif (count(array_intersect(['intel-core-i7', 'amd-ryzen-7'], $all_slugs))) {
                                                $hssv_fixed_discount = 500000;
                                            } elseif (count(array_intersect(['intel-core-i5', 'inter-core-i5', 'amd-ryzen-5'], $all_slugs))) {
                                                $hssv_fixed_discount = 400000;
                                            } elseif (count(array_intersect(['intel-core-i3', 'amd-ryzen-3' ,'inter-core', 'snapdragon', 'intel-celeron', 'intel-xeon-series', 'intel pentium', 'intel-core'], $all_slugs))) {
                                                $hssv_fixed_discount = 300000;
                                            }
                                            $hssv_title = "Trợ giá HSSV & Giáo viên (Giảm trực tiếp " . number_format($hssv_fixed_discount, 0, ',', '.') . "đ)";
                                        }
                                    } elseif ($laptop->type == 'may-ban') {
                                        // MÁY BÀN (PC DESKTOP): Check theo khoảng giá
                                        if ($price_check >= 25000000) {
                                            $hssv_fixed_discount = 900000;
                                        } elseif ($price_check >= 15000000) {
                                            $hssv_fixed_discount = 700000;
                                        } elseif ($price_check >= 10000000) {
                                            $hssv_fixed_discount = 500000;
                                        } else {
                                            $hssv_fixed_discount = 300000;
                                        }
                                        $hssv_title = "Trợ giá PC Desktop - HSSV (Giảm trực tiếp khi mua kèm màn hình " . number_format($hssv_fixed_discount, 0, ',', '.') . "đ)";
                                    }
                                @endphp

                                <!-- BANNER 1: CHỈ HIỂN THỊ NẾU ĐƯỢC GIẢM GIÁ -->
                                @if($hssv_fixed_discount > 0)
                                <div class="hssv-banner-wrapper mt-2 mb-2" data-toggle="modal" data-target="#hssvArticleModal" style="position: relative; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.1); cursor: pointer; transition: transform 0.2s;">
                                    <img src="/templates/laptopre/assets/images/bts/banner-detail-hssv.jpg" class="lazyload" alt="Ưu đãi HSSV" style="width: 100%; display: block;">
                                    
                                    <div style="position: absolute; top: 10%; left: 0; width: 100%; text-align: center;">
                                        <span style="font-size: clamp(18px, 4vw, 24px); font-weight: 900; text-transform: uppercase; 
                                                    background: linear-gradient(to bottom, #f2e086, #f7b724); 
                                                    -webkit-background-clip: text; 
                                                    -webkit-text-fill-color: transparent; 
                                                    -webkit-text-stroke: 1px #0159a0; 
                                                    filter: drop-shadow(0px 3px 5px rgba(0,0,0,0.4));">
                                            GIẢM THÊM {{ number_format($hssv_fixed_discount, 0, ',', '.') }}Đ
                                        </span>
                                    </div>
                                </div>
                                @endif
                                
                                <!-- CODE MODAL BÀI VIẾT BẠN ĐÃ CÓ (Bỏ qua đoạn này không đổi) -->
                                @php
                                $hssv_policy = App\Model\Policy::where('id', 85)->first();
                                @endphp
                                @if($hssv_policy)
                                <div class="modal fade" id="hssvArticleModal" tabindex="-1" role="dialog" aria-hidden="true">
                                    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered" role="document">
                                        <div class="modal-header" style="background: #0159a0; border-radius: 12px 12px 0 0; padding: 15px 20px; width:100%">
                                            <h5 class="modal-title" style="color: #fff; font-weight: bold; font-size: 16px;">
                                                <i class="fas fa-bullhorn text-warning mr-2"></i> {{ @$hssv_policy->question }}
                                            </h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; opacity: 1; text-shadow: none;">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-content" style="border-radius: 12px; border: none;">
                                            <div class="modal-body th-apple-prose" style="padding: 25px;">
                                                {!! \App\Support\AppleProseNormalizer::render(isset($hssv_policy) && $hssv_policy ? (method_exists($hssv_policy, 'tr') ? $hssv_policy->tr('answer') : $hssv_policy->answer) : '', method_exists($laptop, 'tr') ? $laptop->tr('name') : $laptop->name) !!}
                                            </div>
                                            <div class="modal-footer justify-content-center" style="border-top: 1px solid #eaecf0; padding: 15px; background: #f8f9fa; border-radius: 0 0 12px 12px;">
                                                <button type="button" class="btn btn-secondary px-5" data-dismiss="modal" style="border-radius: 30px; font-weight: 600;">Đóng Lại</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endif
                                
                                {{-- BANNER QUẢNG CÁO ĐỘNG (THAY THẾ BACK TO SCHOOL CỨNG) --}}
                                @include('laptop.partials._detail_banner_slot', ['productType' => $laptop->type ?? 'hang-thanh-ly'])

                                
                                <div class="variant-group mt-3 @if($laptop->color->count() <= 1) d-none @endif">
                                <span class="variant-title">Màu sắc: </span>
                                <div class="variant-list">
                                    @foreach($laptop->color as $key => $color)
                                        @php
                                            // 1. Tìm cấu hình đầu tiên (đang được kích hoạt) của màu này
                                            $firstConfig = $color->config->where('active', 1)->first();
                                            
                                            // 2. Khởi tạo Link chuyển hướng đến cấu hình đầu tiên đó
                                            $colorUrl = $firstConfig ? route('laptop.laptop.detail', ['type' => $laptop->type, 'detail' => $firstConfig->slug ?: $laptop->slug]) : 'javascript:void(0)';
                                            
                                            // 3. Kiểm tra xem cấu hình đang xem ($config) có nằm trong màu này không để kích hoạt class 'active'
                                            $isActiveColor = (isset($config) && $color->config->contains('id', $config->id));
                                        @endphp
                                        
                                        <!-- Sử dụng thẻ <a> để load link cấu hình mới -->
                                        <a href="{{ $colorUrl }}" class="variant-btn {{ $isActiveColor ? 'active' : '' }}" style="text-decoration: none; color: inherit; cursor: pointer;">
                                            
                                            <!-- GIỮ NGUYÊN thẻ input ẩn này để Script "Mua Ngay / Thêm Giỏ" lấy đúng ID màu gửi lên Server -->
                                            <input type="radio" name="colorSelect" value="{{ $color->id }}" class="d-none" {{ $isActiveColor ? 'checked' : '' }}>
                                            
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <div class="bk-product-property" style="width: 18px; height: 18px; border-radius: 4px; background: {{$color->code}}; border: 1px solid #ddd;"></div>
                                                <span class="variant-name">{{$color->name}}</span>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                                
                                @if($laptop->type == 'phan-mem')
                                <div class="sidebar-section" id="thongsodai">
                                    <h3 class="h3-title">Thông tin phần mềm</h3>
                                    
                                    <div class="specs-content-wrapper specs-limit-height">
                                        <div class="specs-table-scroll th-apple-prose">
                                            {!! \App\Support\AppleProseNormalizer::render(method_exists($config, 'tr') ? $config->tr('long_param') : $config->long_param, method_exists($laptop, 'tr') ? $laptop->tr('name') : $laptop->name) !!}
                                        </div>
                                        <div class="specs-fade-out"></div>
                                    </div>
                                    
                                    <button type="button" class="btn-view-all-specs mt-2" data-toggle="modal" data-target="#modalSpecsPhanMem">
                                        Xem chi tiết <i class="fas fa-chevron-down ml-1"></i>
                                    </button>
                                </div>

                                <div class="modal fade" id="modalSpecsPhanMem" tabindex="-1" role="dialog" aria-labelledby="modalSpecsPhanMemTitle" aria-hidden="true">
                                    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
                                        <div class="modal-header bg-primary text-white" style="border-radius: 12px 12px 0 0;">
                                            <h5 class="modal-title font-weight-bold" id="modalSpecsPhanMemTitle">
                                                <i class="fas fa-cogs mr-2"></i> Chi tiết thông tin
                                            </h5>
                                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-content" style="border-radius: 12px;">
                                            <div class="modal-body p-4">
                                                <div class="specs-content-wrapper full-height">
                                                    <div class="specs-table-scroll th-apple-prose">
                                                        {!! \App\Support\AppleProseNormalizer::render(method_exists($config, 'tr') ? $config->tr('long_param') : $config->long_param, method_exists($laptop, 'tr') ? $laptop->tr('name') : $laptop->name) !!}
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer justify-content-center">
                                                <button type="button" class="btn btn-secondary px-5" data-dismiss="modal" style="border-radius: 30px;">Đóng</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endif
                                <div class="variant-group mt-3">
                                    <span class="variant-title">Cấu hình: </span>
                                    @php
                                        $detailNoGiftVal = (isset($no_gifts) && $no_gifts->count() > 0) ? (int) $no_gifts->first()->price : \App\Support\MerchantPricing::defaultNoGiftAmount();
                                        $detailTargetedPromos = \App\Support\MerchantPricing::configTargetedPromotions();
                                    @endphp
                                    <div class="variant-list">
                                        @foreach ($config->color->config->where('active', 1) as $key => $this_config)
                                            @php
                                                $isActive = ($config && $config->id == $this_config->id) ? 'active' : '';
                                                $configUrl = route('laptop.laptop.detail', ['type' => $laptop->type, 'detail' => $this_config->slug ?: $laptop->slug]);
                                                $thisConfigMp = \App\Support\MerchantPricing::calculate($this_config, $laptop, $detailTargetedPromos, $detailNoGiftVal);
                                                $thisConfigEffPrice = $thisConfigMp['effective'] > 0 ? $thisConfigMp['effective'] : ($this_config->price_promotion ?: ($this_config->price ?? 0));
                                                
                                                // Chỉ lấy Tên cấu hình, bỏ Giá
                                                $textToCopy = $this_config->name; 
                                            @endphp
                                            
                                            <div class="variant-btn {{ $isActive }}" style="position: relative; display: flex; justify-content: space-between; width: 100%;">
                                                
                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                    <a href="{{ $configUrl }}" class="stretched-link" style="text-decoration: none; color: inherit;">
                                                        <span class="variant-name">{{ $this_config->name }}</span>
                                                    </a>
                                                    <button type="button" 
                                                            class="btn-copy-config" 
                                                            data-text="{{ $textToCopy }}&#10;{{ number_format($thisConfigEffPrice, 0, ',', '.') }}đ" 
                                                            onclick="copyConfigText(this, event)" 
                                                            data-toggle="tooltip" 
                                                            data-placement="top" 
                                                            title="Copy text"
                                                            style="position: relative; z-index: 1; background: transparent; border: none; color: #888; cursor: pointer; outline: none; padding: 0 5px; font-size: 15px;">
                                                        <i class="far fa-copy"></i>
                                                    </button>
                                                </div>

                                                <span class="variant-price" style="pointer-events: none;">
                                                    {{ number_format($thisConfigEffPrice, 0, ',', '.') }}đ
                                                </span>
                                                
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
                                        Giá duy nhất tại <span>Thanh Hương Technology</span>
                                    </div>
                                    <div class="fpt-price-content">
                                        <div class="fpt-price-left">
                                            <div class="fpt-main-price bk-product-price"
                                                 data-good-price="{{ isset($config->good_price) ? $config->good_price : 1 }}"
                                                 data-base-price="{{ (int) round($detailMp['base']) }}"
                                                 data-effective-price="{{ (int) round($detailFinalPrice) }}"
                                                 data-original-price="{{ (int) round($detailOrigPrice) }}">{{ number_format($detailFinalPrice, 0, ',', '.') }}đ</div>
                                            <div class="fpt-sub-price" @if($detailOrigPrice <= $detailFinalPrice) style="display: none;" @endif>
                                                <span class="fpt-original-price" data-base-old-price="{{ (int) round($detailOrigPrice) }}">{{ number_format($detailOrigPrice, 0, ',', '.') }}đ</span>
                                                <span class="fpt-discount-percent" @if($detailDiscountPct <= 0) style="display: none;" @endif>-{{ $detailDiscountPct }}%</span>
                                            </div>
                                        </div>
                                        <!-- <div class="fpt-price-divider">Hoặc</div>
                                        <div class="fpt-price-right">
                                            <div class="fpt-installment-label">Trả góp</div>
                                            <div class="fpt-installment-price">1.635.000đ<span>/tháng</span></div>
                                        </div> -->
                                    </div>
                                    <!-- <div class="fpt-reward-points">
                                        <i class="fas fa-plus-circle text-warning"></i> 3.747 Điểm thưởng
                                    </div> -->
                                </div>
                                @php
                                    // =========================================================
                                    // TÍNH TOÁN QUÀ TẶNG CHO PC LẮP RÁP (LẤY TỪ CHƯƠNG TRÌNH BUILD PC)
                                    // =========================================================
                                    $is_pc_lap_rap = $laptop->parameter->where('slug_value', 'pc-lap-rap')->first();
                                    $gift_pc_lap_rap = null;

                                    if ($is_pc_lap_rap) {
                                        $mocQuaTang = [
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
                                
                                @if (isset($laptop) && $laptop->type == 'laptop' && stripos($laptop->name, 'Asus ExpertBook') !== false && preg_match('/(B3|BM1|P1|P3|P5)/i', $laptop->name))
                                    <div class="pg-step-box">
                                        <div style="border: 1px dashed #d70018; background: #fff5f5; border-radius: 8px;">
                                            <div class="pg-step-content" style="padding: 5px;">
                                                <span class="more-gift" style="color: #d70018; font-weight: 600; font-size: 14px; display: flex; align-items: center; gap: 8px;padding: 5px 10px;">
                                                    <i class="fa fa-gift" style="font-size: 18px;"></i> 
                                                    <span>
                                                        ĐẶC QUYỀN: Tặng thêm 1 năm bảo hành lên thành 3 năm. 
                                                        <a href="/tin-tuc/chuong-trinh-khuyen-mai-mo-rong-bao-hanh-asus-expertbook-269" target="_blank" style="color: #0159a0; text-decoration: underline; font-size: 13px; font-weight: 500; margin-left: 5px;">
                                                            (Xem chi tiết)
                                                        </a>
                                                    </span>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @php
                                    $lenovo_arr1 = ['83UQ000JVN', '83UQ003NVN', '83UQ003PVN', '83UQ005QVN', '83UQ0063VN', '83UQ006TVN', '83UQ006UVN', '83UQ006VVN', '83UR0075VN', '83UR00A4VN', '83UR00A5VN', '83UR00F7VN', '83UR00GVVN', '83UR00GWVN', '83US002TVN', '83US002WVN', '83US003YVN', '83US0040VN', '83US006SVN', '83US0075VN', '83US0076VN', '83RQ002NVN', '83RQ002PVN', '83RQ003RVN', '83RQ005AVN', '83RQ006DVN', '83RQ00DAVN', '83RQ00DBVN', '83RR00A8VN', '83RR00AAVN', '83RR00CUVN', '83RR00CVVN', '83RR00WPVN', '83RR00WVVN', '83RR00WYVN', '83RS001NVN', '83RS002KVN', '83RS002LVN', '83RS005RVN', '83RS005XVN', '83RS0062VN', '83RS0063VN'];
                                    
                                    $lenovo_arr2 = ['83S5000CVN', '83S5000DVN', '83S50036VN', '83S5004FVN', '83S5007WVN', '83S5007XVN', '83S5007YVN', '83UE000UVN', '83UE00VVN', '83UF000CVN', '83UF000DVN', '83UG0026VN', '83UG0027VN', '83UG005QVN', '83UG005RVN', '83UG005SVN'];
                                    
                                    $lenovo_arr3 = ['83SL000LVN', '83Y8000MVN', '83Y9003VVN', '83Y9003WVN', '83Y9003XVN', '83Y9003YVN', '83Y9005TVN', '83SC003RVN', '83Y9008TVN', '83Y9008UVN'];
                                @endphp

                                @if (isset($config) && in_array($config->masanpham, $lenovo_arr1))
                                    <div class="pg-step-box" style="margin-bottom: 15px;">
                                        <div style="border: 1px dashed #d70018; background: #fff5f5; border-radius: 8px;">
                                            <div class="pg-step-content" style="padding: 10px;">
                                                <div class="more-gift" style="color: #d70018; font-size: 14px; display: flex; align-items: flex-start; gap: 10px; padding: 5px;">
                                                    <i class="fa fa-gift" style="font-size: 18px; margin-top: 3px;"></i> 
                                                    <div style="flex: 1;">
                                                        <strong style="font-weight: 700; text-transform: uppercase;">Tặng ngay:</strong>
                                                        <ul style="margin: 6px 0 6px 0; padding-left: 20px; font-weight: 500; list-style-type: disc; color: #333;">
                                                            <li>01 chuột Bluetooth Lenovo, trị giá 390.000 VNĐ.</li>
                                                            <li>01 túi laptop độc quyền Lenovo x ÉN, trị giá 219.000 VNĐ.</li>
                                                        </ul>
                                                        <div style="font-weight: 600;">
                                                            Tổng giá trị quà tặng: 609.000 VNĐ.
                                                            <a href="/cau-hoi-thuong-gap/lap-xin-qua-slay-hoc-hang-say-cung-lenovo" target="_blank" style="color: #0159a0; text-decoration: underline; font-size: 13px; font-weight: 500; margin-left: 5px;">(Xem chi tiết)</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @elseif (isset($config) && in_array($config->masanpham, $lenovo_arr2))
                                    <div class="pg-step-box" style="margin-bottom: 15px;">
                                        <div style="border: 1px dashed #d70018; background: #fff5f5; border-radius: 8px;">
                                            <div class="pg-step-content" style="padding: 10px;">
                                                <div class="more-gift" style="color: #d70018; font-size: 14px; display: flex; align-items: flex-start; gap: 10px; padding: 5px;">
                                                    <i class="fa fa-gift" style="font-size: 18px; margin-top: 3px;"></i> 
                                                    <div style="flex: 1;">
                                                        <strong style="font-weight: 700; text-transform: uppercase;">Tặng ngay:</strong>
                                                        <ul style="margin: 6px 0 6px 0; padding-left: 20px; font-weight: 500; list-style-type: disc; color: #333;">
                                                            <li>01 chuột Bluetooth Lenovo, trị giá 390.000 VNĐ.</li>
                                                            <li>01 bình giữ nhiệt Lenovo, trị giá 429.000 VNĐ.</li>
                                                        </ul>
                                                        <div style="font-weight: 600;">
                                                            Tổng giá trị quà tặng: 819.000 VNĐ.
                                                            <a href="/cau-hoi-thuong-gap/lap-xin-qua-slay-hoc-hang-say-cung-lenovo" target="_blank" style="color: #0159a0; text-decoration: underline; font-size: 13px; font-weight: 500; margin-left: 5px;">(Xem chi tiết)</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @elseif (isset($config) && in_array($config->masanpham, $lenovo_arr3))
                                    <div class="pg-step-box" style="margin-bottom: 15px;">
                                        <div style="border: 1px dashed #d70018; background: #fff5f5; border-radius: 8px;">
                                            <div class="pg-step-content" style="padding: 10px;">
                                                <div class="more-gift" style="color: #d70018; font-size: 14px; display: flex; align-items: flex-start; gap: 10px; padding: 5px;">
                                                    <i class="fa fa-gift" style="font-size: 18px; margin-top: 3px;"></i> 
                                                    <div style="flex: 1;">
                                                        <strong style="font-weight: 700; text-transform: uppercase;">Tặng ngay:</strong>
                                                        <ul style="margin: 6px 0 6px 0; padding-left: 20px; font-weight: 500; list-style-type: disc; color: #333;">
                                                            <li>01 chuột Lenovo Legion M220 Wireless RGB Gaming, trị giá 790.000 VNĐ.</li>
                                                            <li>01 bình giữ nhiệt Lenovo LOQ Gaming, trị giá 390.000 VNĐ.</li>
                                                        </ul>
                                                        <div style="font-weight: 600;">
                                                            Tổng giá trị quà tặng: 1.180.000 VNĐ.
                                                            <a href="/cau-hoi-thuong-gap/lap-xin-qua-slay-hoc-hang-say-cung-lenovo" target="_blank" style="color: #0159a0; text-decoration: underline; font-size: 13px; font-weight: 500; margin-left: 5px;">(Xem chi tiết)</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                <!-- CẬP NHẬT ĐIỀU KIỆN ẨN HIỆN: Thêm $gift_pc_lap_rap vào hàm if -->
                                @if ($laptop->promotion->count() > 0 || ($laptop->gift->count() && isset($no_gifts) && $no_gifts->count() > 0) || $gift_pc_lap_rap)
                                <div class="promo-gift-section" id="khuyen-mai-qua-tang">
                                    <!-- Header của khối -->
                                    <div class="promo-gift-header">
                                        <h3 id="promo-total-value">Khuyến mãi trị giá lên đến ...</h3>
                                        <p id="b2s-countdown-text">Khuyến mãi kết thúc sau <strong>15 ngày</strong></p>
                                    </div>

                                    <!-- BƯỚC 1: KHUYẾN MÃI (PROMOTION) -->
                                    @if ($laptop->promotion->count() > 0)
                                    <div class="pg-step-box">
                                        <div class="pg-step-content">
                                            <p class="pg-step-title">Chọn 1 trong các khuyến mãi:</p>
                                            <div class="fpt-promo-list" id="promoOptions">
                                                <!-- CHÈN RADIO HSSV (Cố định) -->
                                                @if($hssv_fixed_discount > 0)
                                                <label class="fpt-promo-item fpt-promo-hssv-fixed" id="fixedHssvPromo" onclick="document.querySelectorAll('#promoOptions .fpt-promo-item').forEach(el=>el.classList.remove('active')); this.classList.add('active'); this.querySelector('input').checked = true; setTimeout(updateFinalPrice, 50); setTimeout(updatePromoHeaderTotal, 50);">
                                                    <input type="radio" name="promoSelect" value="hssv_fixed_{{ $hssv_fixed_discount }}" data-discount="{{ $hssv_fixed_discount }}" data-percent="0" class="d-none">
                                                    <div class="pg-radio-circle"></div>
                                                    <div class="pg-radio-text smart-tooltip-trigger" style="width: 100%;">
                                                        <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                                                            <span><i class="fas fa-graduation-cap text-success"></i> {{ $hssv_title ?? 'Trợ giá HSSV & Giáo viên' }}</span>
                                                            
                                                            <span onclick="event.preventDefault(); event.stopPropagation(); $('#hssvArticleModal').modal('show');" 
                                                                style="color: #0159a0; font-size: 11px; font-weight: 600; padding: 0 0 0 10px; cursor: pointer; white-space: nowrap; text-decoration: underline; position: relative; z-index: 1;">
                                                                (Xem chi tiết)
                                                            </span>
                                                        </div>
                                                        <div class="active-extra-text">(Đã giảm vào giá sản phẩm)</div>
                                                    </div>
                                                </label>
                                                @endif

                                                <!-- SCRIPT JS SẮP XẾP KHUYẾN MÃI -->
                                                <script>
                                                    document.addEventListener('DOMContentLoaded', function() {
                                                        let promoOptions = document.getElementById('promoOptions');
                                                        let hssvPromo = document.getElementById('fixedHssvPromo');
                                                        let basePriceEl = document.querySelector('.fpt-main-price');
                                                        
                                                        if(promoOptions && hssvPromo) {
                                                            let basePrice = basePriceEl ? parseInt(basePriceEl.getAttribute('data-base-price')) || parseInt(basePriceEl.textContent.replace(/[^\d]/g, '')) : 0;
                                                            let firstPromo = promoOptions.querySelector('.fpt-promo-item:not(.fpt-promo-hssv-fixed)');
                                                            let firstDiscount = 0;
                                                            
                                                            if (firstPromo) {
                                                                let firstInput = firstPromo.querySelector('input[type="radio"]');
                                                                if (firstInput) {
                                                                    let maxDiscount = parseInt(firstInput.getAttribute('data-discount')) || 0;
                                                                    let percent = parseFloat(firstInput.getAttribute('data-percent')) || 0;

                                                                    if (percent > 0 && basePrice > 0) {
                                                                        let calcDiscount = basePrice * (percent / 100);
                                                                        firstDiscount = (maxDiscount > 0 && calcDiscount > maxDiscount) ? maxDiscount : calcDiscount;
                                                                    } else {
                                                                        firstDiscount = maxDiscount;
                                                                    }
                                                                }
                                                            }

                                                            let hssvDiscount = {{ $hssv_fixed_discount }};

                                                            if (hssvDiscount > firstDiscount) {
                                                                promoOptions.insertBefore(hssvPromo, promoOptions.firstChild);
                                                                hssvPromo.classList.add('active');
                                                                hssvPromo.querySelector('input').checked = true;

                                                                if (firstPromo) {
                                                                    firstPromo.classList.remove('active');
                                                                    let firstInput = firstPromo.querySelector('input[type="radio"]');
                                                                    if (firstInput) firstInput.checked = false;
                                                                }
                                                            } else {
                                                                if (firstPromo) {
                                                                    firstPromo.insertAdjacentElement('afterend', hssvPromo);
                                                                }
                                                                hssvPromo.classList.remove('active');
                                                                hssvPromo.querySelector('input').checked = false;
                                                            }
                                                        }
                                                    });
                                                </script>
                                                @foreach($laptop->promotion as $key => $promo)
                                                <label class="fpt-promo-item {{ $key == 0 ? 'active' : '' }} {{ $key >= 2 ? 'd-none hidden-option' : '' }}" onclick="document.querySelectorAll('#promoOptions .fpt-promo-item').forEach(el=>el.classList.remove('active')); this.classList.add('active');">
                                                    <input type="radio" 
                                                        name="promoSelect" 
                                                        value="{{ $promo->id }}" 
                                                        class="d-none" 
                                                        data-discount="{{ $promo->price ?? 0 }}"
                                                        data-percent="{{ $promo->percent ?? 0 }}"
                                                        {{ $key == 0 ? 'checked' : '' }}>
                                                    <div class="pg-radio-circle"></div>
                                                    
                                                    <div class="pg-radio-text">
                                                        {{ $promo->name }}
                                                        @if(!empty($promo->text_active))
                                                            <div class="active-extra-text">({{ $promo->text_active }})</div>
                                                        @endif
                                                    </div>
                                                </label>
                                                @endforeach

                                                @if($laptop->promotion->count() > 2)
                                                    <div class="toggle-option-btn" data-expanded="false" onclick="toggleOptions(this, event)">
                                                        Xem thêm khuyến mãi <i class="fa fa-angle-down"></i>
                                                    </div>
                                                @endif

                                            </div>
                                        </div>
                                    </div>
                                    @endif

                                    <!-- BƯỚC 2: QUÀ TẶNG (GIFT) -->
                                    @if($laptop->gift->count() && isset($no_gifts))
                                    <div class="pg-step-box">
                                        <div class="pg-step-content">
                                            <p class="pg-step-title">Chọn 1 trong các khuyến mãi:</p>
                                            <div class="fpt-promo-list" id="giftOptions">

                                                <!-- Tùy chọn 1: Trừ tiền -->
                                                @if(isset($no_gifts) && $no_gifts->count() > 0 && $laptop->type == 'laptop')
                                                    @foreach($no_gifts as $key => $no_gift)
                                                    <label class="fpt-promo-item {{ $key == 0 ? 'active' : '' }}" onclick="document.querySelectorAll('#giftOptions .fpt-promo-item').forEach(el=>el.classList.remove('active')); this.classList.add('active');">
                                                        <input type="radio" 
                                                            name="giftSelectOption" 
                                                            value="{{ $no_gift->id }}" 
                                                            class="d-none" 
                                                            data-discount="{{ $no_gift->price }}"
                                                            {{ $key == 0 ? 'checked' : '' }}>
                                                        <div class="pg-radio-circle"></div>
                                                        <div class="pg-radio-text">
                                                            {{ method_exists($no_gift, 'tr') ? $no_gift->tr('title') : $no_gift->title }}
                                                            <div class="active-extra-text">({{ ui('product.deducted_at_checkout', 'Đã giảm vào giá sản phẩm') }})</div>
                                                        </div>
                                                    </label>
                                                    @endforeach
                                                @endif

                                                <!-- Tùy chọn 2: Lấy quà tặng kèm -->
                                                @if($laptop->gift->count() > 0)
                                                @php $isGiftActive = (!isset($no_gifts) || $no_gifts->count() == 0) ? 'active' : ''; @endphp
                                                @php $isGiftChecked = (!isset($no_gifts) || $no_gifts->count() == 0) ? 'checked' : ''; @endphp

                                                <label class="fpt-promo-item {{ $isGiftActive }}" onclick="document.querySelectorAll('#giftOptions .fpt-promo-item').forEach(el=>el.classList.remove('active')); this.classList.add('active');">
                                                    <input type="radio" name="giftSelectOption" value="has_gift" class="d-none" {{ $isGiftChecked }}>
                                                    <div class="pg-radio-circle"></div>
                                                    <div class="pg-radio-text" style="width: 100%;">
                                                        Nhận bộ quà tặng kèm: 
                                                        
                                                        <ul class="pg-gift-list">
                                                            @foreach ($laptop->gift as $index => $gift)
                                                            <li class="{{ $index >= 3 ? 'd-none hidden-option' : '' }}">
                                                                <img data-src="/upload/{{ $gift->icon }}" class="lazyload pg-gift-icon" loading="lazy" alt="{{ $gift->name }}">
                                                                <span class="pg-gift-name">{{ $gift->name }}</span>
                                                            </li>
                                                            @endforeach
                                                        </ul>
                                                        
                                                        @if($laptop->gift->count() > 3)
                                                            <div class="toggle-option-btn ml-2 mt-2" data-expanded="false" onclick="toggleOptions(this, event)">
                                                                Xem thêm quà tặng <i class="fa fa-angle-down"></i>
                                                            </div>
                                                        @endif
                                                        
                                                    </div>
                                                </label>
                                                @endif

                                            </div>
                                        </div>
                                    </div>
                                    @endif

                                    <!-- BƯỚC ĐẶC QUYỀN: QUÀ TẶNG PC LẮP RÁP -->
                                    @if($gift_pc_lap_rap)
                                    <div class="m-3" style="border: 1px solid #d70018; background: #fff5f5; border-radius: 8px; overflow: hidden;">
                                        <div class="pg-step-content" style="padding: 12px 15px;">
                                            <p class="pg-step-title" style="color: #d70018; font-weight: 800; text-transform: uppercase; margin-bottom: 10px;">
                                                <i class="fas fa-crown"></i> Đại Tiệc Build PC - Chọn Quà Tặng
                                            </p>
                                            <div class="fpt-promo-list" id="buildPcGiftOptions">
                                                @php
                                                    // Tách chuỗi bằng chữ " HOẶC " để phân loại option
                                                    $buildPcOptions = explode(' HOẶC ', $gift_pc_lap_rap);
                                                @endphp
                                                
                                                @if(count($buildPcOptions) > 1)
                                                    @foreach($buildPcOptions as $index => $option)
                                                    <label class="fpt-promo-item {{ $index == 0 ? 'active' : '' }}" onclick="document.querySelectorAll('#buildPcGiftOptions .fpt-promo-item').forEach(el=> { el.classList.remove('active'); el.style.borderColor='#e0e0e0'; }); this.classList.add('active'); this.style.borderColor='#d70018'; this.querySelector('input').checked = true;" style="margin-bottom: 8px; background: #ffffff; border-color: {{ $index == 0 ? '#d70018' : '#e0e0e0' }}; cursor: pointer;">
                                                        <input type="radio" name="gift_build_pc" value="{{ trim($option) }}" class="d-none" {{ $index == 0 ? 'checked' : '' }}>
                                                        <div class="pg-radio-circle"></div>
                                                        <div class="pg-radio-text" style="width: 100%;">
                                                            <span style="font-size: 13px; color: #555;">Tùy chọn {{ $index + 1 }}:</span>
                                                            <p style="margin-top: 4px; font-weight: 700; color: #0159a0; font-size: 14px; line-height: 1.4; margin-bottom: 2px;">
                                                                {{ trim($option) }}
                                                            </p>
                                                        </div>
                                                    </label>
                                                    @endforeach
                                                @else
                                                    <div style="pointer-events: none;"> <!-- Vô hiệu hóa click chuột -->
                                                        <label class="fpt-promo-item active" style="margin-bottom: 0; background: #ffffff; border-color: #d70018;">
                                                            <input type="radio" name="gift_build_pc" value="{{ $gift_pc_lap_rap }}" class="d-none" checked>
                                                            <div class="pg-radio-circle" style="border-color: #d70018; background: #d70018;">
                                                                <i class="fas fa-check" style="color:white; font-size: 10px; margin-left: 2px; margin-top: -3px;"></i>
                                                            </div>
                                                            <div class="pg-radio-text" style="width: 100%;">
                                                                <span style="font-size: 13px; color: #555;">Nhận ngay bộ quà tặng kèm:</span>
                                                                <p style="margin-top: 4px; font-weight: 700; color: #0159a0; font-size: 14px; line-height: 1.4; margin-bottom: 2px;">
                                                                    {{ $gift_pc_lap_rap }}
                                                                </p>
                                                                <div class="active-extra-text" style="color: #28a745; font-size: 12px; margin-top: 5px;">
                                                                    <i class="fas fa-check-circle"></i> Đã áp dụng mặc định theo hạng mức
                                                                </div>
                                                            </div>
                                                        </label>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    @endif

                                </div>
                                @endif
                                <div class="th-prv-teaser">
    
    <!-- Phần Header Nền Xanh Cố Định -->
    <div class="th-prv-header-banner">
        <div class="th-prv-header-icon">
            <i class="fas fa-shield-alt"></i>
        </div>
        <div class="th-prv-header-text">
            <div class="th-prv-title">ĐẶC QUYỀN AN TÂM</div>
            <div class="th-prv-subtitle">Tại Thanh Hương Technology</div>
        </div>
    </div>
    
    <!-- Phần Nội Dung Body Bên Dưới -->
    <div class="th-prv-body">
        
        <!-- Danh sách 3 đặc quyền chính -->
        <ul class="th-prv-list">
            <!-- Item 1 -->
            <li class="th-prv-item">
                <div class="th-prv-icon th-icon-yellow">
                    <i class="fas fa-hand-holding-usd"></i>
                </div>
                <div class="th-prv-text">
                    <div class="th-prv-item-title">San sẻ rủi ro tới <span class="highlight">3 TRIỆU</span></div>
                    <div class="th-prv-item-desc">Trợ giá <strong>50%</strong> chi phí sửa chữa khi gặp sự cố rơi vỡ, vô nước.</div>
                </div>
            </li>

            <!-- Item 2 -->
            <li class="th-prv-item">
                <div class="th-prv-icon th-icon-blue">
                    <i class="fas fa-sync-alt"></i>
                </div>
                <div class="th-prv-text">
                    <div class="th-prv-item-title">Bảo hành đổi mới lên tới <span class="highlight">3 NĂM</span></div>
                    <div class="th-prv-item-desc">Đặc quyền "Hư gì đổi nấy" trong <strong>12 tháng đầu</strong>.</div>
                </div>
            </li>

            <!-- Item 3 -->
            <li class="th-prv-item">
                <div class="th-prv-icon th-icon-green">
                    <i class="fas fa-truck-pickup"></i>
                </div>
                <div class="th-prv-text">
                    <div class="th-prv-item-title">Giao hàng hỏa tốc <span class="highlight">0Đ</span></div>
                    <div class="th-prv-item-desc">Miễn phí vận chuyển cho Laptop, PC &amp; đơn &gt; 20 triệu. Đơn hàng còn lại phí ship COD tùy thuộc vào đơn vị vận chuyển (chuyển phát nhanh).</div>
                </div>
            </li>
        </ul>
        
        <!-- Nút mở Modal -->
        <button type="button" class="th-prv-btn-new" data-toggle="modal" data-target="#modalHeSinhThaiPremium">
            Khám Phá Trọn Bộ Hệ Sinh Thái Bảo Vệ <i class="fas fa-arrow-right"></i>
        </button>

    </div>
</div>

<!-- ======================================================= -->
<!-- MODAL ĐẶC QUYỀN CAO CẤP (BẬT LÊN KHI CLICK)              -->
<!-- ======================================================= -->
<div class="modal fade th-prm-modal" id="modalHeSinhThaiPremium" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-dialog-centered" role="document">
        <div class="modal-content">
            
            <div class="modal-header">
                <div class="th-b2b-head-left">
                    <div class="th-b2b-head-text">
                        <!-- <h5>Nhận Báo Giá Doanh Nghiệp</h5>
                        <p>Cam kết giá tốt nhất - Phản hồi trong 15 phút</p>-->
                    </div>
                </div>
                <!-- Nút close nằm gọn góc phải -->
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#000">
                    <span aria-hidden="true">× <span class="close-css">Đóng</span></span>
                </button>
            </div>

            <div class="modal-body th-prm-body">
                
                <!-- HERO SECTION -->
                <div class="th-prm-hero">
                    <div>
                        <div class="th-prm-hero-badge"><i class="fas fa-crown"></i> Gói dịch vụ cao cấp</div>
                        <h1>Đặc Quyền An Tâm.<br><span>Bảo Vệ Trọn Đời.</span></h1>
                        <p>Tại LaptopRe.vn, bạn không chỉ mua một thiết bị công nghệ. Hơn cả bảo hành, chúng tôi mang đến lá chắn bảo vệ toàn diện quyền lợi và tài chính của bạn.</p>
                        <a href="#khampha_trucot" class="th-prm-hero-btn" onclick="event.preventDefault(); document.getElementById('khampha_trucot').scrollIntoView({behavior: 'smooth'})">
                            Khám phá 3 Trụ Cột <i class="fas fa-arrow-down"></i>
                        </a>
                    </div>
                    <div class="th-prm-hero-img-wrap">
                        <div class="th-prm-hero-img-bg"></div>
                        <img src="https://images.unsplash.com/photo-1498050108023-c5249f4df085?q=80&w=2072&auto=format&fit=crop" alt="Workspace" class="th-prm-hero-img">
                        <div class="th-prm-floating-badge">
                            <div class="icon-box" style="width: 40px; height: 40px; border-radius: 50%; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center; font-size: 20px;"><i class="fas fa-check"></i></div>
                            <div>
                                <span style="font-size: 12px; color: #6b7280; display: block; font-weight: 500;">Cam kết</span>
                                <strong style="font-size: 14px; color: #0A0F1A; display: block; font-weight: 700;">Hỗ trợ 100%</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TRỤ CỘT 1 -->
                <section id="khampha_trucot" class="th-prm-section">
                    <div class="ml-2">
                        <div class="th-prm-section-label" style="color: #0055FF;">Trụ cột 01</div>
                        <h2 class="th-prm-section-title">Bảo Vệ & Hậu Mãi Toàn Diện</h2>
                    </div>

                    <div class="th-prm-grid-3">
                        <div class="th-prm-card">
                            <div class="th-prm-card-icon"><i class="fas fa-shield-virus"></i></div>
                            <h4>San sẻ rủi ro lên đến <span style="color:#0055FF">3.000.000đ</span></h4>
                            <p>Lá chắn tài chính vững chắc. Chúng tôi tài trợ đến 50% chi phí sửa chữa/thay thế đối với sự cố rơi vỡ, vô nước, chập cháy... Rủi ro của bạn, chúng tôi cùng gánh vác.</p>
                            <a target="_blank" href="/cau-hoi-thuong-gap/dac-quyen-chia-se-rui-ro-bao-ve-thiet-bi-khoi-su-co-roi-vo-vao-nuoc-chay-no" class="th-prm-card-link">Xem chi tiết <i class="fas fa-arrow-right"></i></a>
                        </div>

                        <div class="th-prm-card">
                            <div class="th-prm-card-icon"><i class="fas fa-compress-arrows-alt"></i></div>
                            <h4>Bảo hành vượt trội, đổi trả minh bạch</h4>
                            <p>Bảo hành đổi mới lên tới 3 năm. Đặc quyền "Hư gì đổi nấy" trong 12 tháng đầu. Hỗ trợ thu cũ đổi mới với quy trình kiểm định, định giá công khai minh bạch.</p>
                            
                            @if (isset($laptop) && $laptop->parameter->where('slug_value', 'laptop-moi')->first())
                                <a target="_blank" href="/cau-hoi-thuong-gap/chinh-sach-doi-tra-bao-hanh-ap-dung-laptop-moi-100-chinh-hang" class="th-prm-card-link">Xem chi tiết <i class="fas fa-arrow-right"></i></a>
                            @elseif (isset($laptop) && $laptop->parameter->where('slug_value', 'laptop-moi-chinh-hang')->first())
                                <a target="_blank" href="/cau-hoi-thuong-gap/chinh-sach-doi-tra-bao-hanh-ap-dung-laptop-moi-100-chinh-hang" class="th-prm-card-link">Xem chi tiết <i class="fas fa-arrow-right"></i></a>
                            @elseif (isset($laptop) && $laptop->parameter->where('slug_value', 'laptop-moi-nhap-khau')->first())
                                <a target="_blank" href="/cau-hoi-thuong-gap/laptop-moi-nhap-khau" class="th-prm-card-link">Xem chi tiết <i class="fas fa-arrow-right"></i></a>
                            @elseif (isset($laptop) && $laptop->parameter->where('slug_value', 'laptop-cu-re-hon-toi-70')->first())
                                <a target="_blank" href="/cau-hoi-thuong-gap/Cac-goi-bao-hanh-va-chinh-sach-bao-hanh-laptop-cu" class="th-prm-card-link">Xem chi tiết <i class="fas fa-arrow-right"></i></a>
                            @else 
                                <a target="_blank" href="/cau-hoi-thuong-gap/chinh-sach-doi-tra-bao-hanh" class="th-prm-card-link">Xem chi tiết <i class="fas fa-arrow-right"></i></a>
                            @endif
                        </div>

                        <div class="th-prm-card">
                            <div class="th-prm-card-icon"><i class="fas fa-headset"></i></div>
                            <h4>Đồng hành kỹ thuật trọn đời</h4>
                            <p>Miễn phí 100% dịch vụ: Cài đặt phần mềm, vệ sinh định kỳ và hỗ trợ khắc phục sự cố kỹ thuật trong suốt vòng đời sử dụng sản phẩm.</p>
                            <a target="_blank" href="/cau-hoi-thuong-gap/dich-vu-va-hau-mai" class="th-prm-card-link">Xem chi tiết <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                </section>

                <!-- TRỤ CỘT 2: BENTO GRID -->
                <section class="th-prm-section">
                    <div class="ml-2" style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:30px; flex-wrap: wrap; gap:10px;">
                        <div>
                            <div class="th-prm-section-label" style="color: #0055FF;">Trụ cột 02</div>
                            <h2 class="th-prm-section-title" style="margin-bottom:0;">Tiêu Chuẩn Giá & Mua Sắm</h2>
                        </div>
                        <p style="color: #6b7280; font-size: 14px; max-width: 350px; margin:0;">Tối ưu chi phí và mang lại trải nghiệm mua sắm an tâm tuyệt đối trên từng điểm chạm.</p>
                    </div>

                    <div class="th-prm-bento">
                        
                        <!-- Block To Nền Đen -->
                        <div class="th-prm-bento-block th-prm-bento-dark column-3">
                            <i class="fas fa-balance-scale bg-icon"></i>
                            <div>
                                <div class="icon-circle"><i class="fas fa-search-dollar"></i></div>
                                <h4>Đồng kiểm giá tại cửa hàng</h4>
                                <p>Hỗ trợ tra cứu, đồng kiểm và so sánh giá trực tiếp tại thời điểm mua, đảm bảo quyết định chi tiêu luôn tối ưu nhất.</p>
                            </div>
                            <a target="_blank" href="/cau-hoi-thuong-gap/re-hon-hoan-tien" class="th-prm-card-link">Xem chi tiết <i class="fas fa-arrow-right"></i></a>
                        </div>

                        <!-- Block To Nền Trắng -->
                        <div class="th-prm-bento-block column-3">
                            <div>
                                <div class="icon-circle"><i class="fas fa-bolt"></i></div>
                                <h4>Trợ giá Real-time từ Hãng</h4>
                                <p>Đối tác chiến lược cấp cao của Lenovo, Asus, MSI... Đồng bộ giá theo thời gian thực, tiếp cận sớm nhất các ưu đãi sâu từ nhà sản xuất.</p>
                            </div>
                            <a target="_blank" href="/cau-hoi-thuong-gap/chinh-sach-hang-chinh-hang" class="th-prm-card-link">Xem chi tiết <i class="fas fa-arrow-right"></i></a>
                        </div>

                        <!-- 3 Block Nhỏ -->
                        <div class="th-prm-bento-block column-2">
                            <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                                <div class="icon-circle" style="margin:0;"><i class="fas fa-certificate"></i></div>
                                <h4 style="margin:0;">Mới 100% Chính hãng</h4>
                            </div>
                            <p style="font-size: 13px;">Cam kết tuyệt đối về chất lượng và quyền lợi khách hàng với sản phẩm mới tinh nguyên seal.</p>
                            <a target="_blank" href="/cau-hoi-thuong-gap/chinh-sach-hang-chinh-hang" class="th-prm-card-link" style="font-size: 13px;">Chi tiết</a>
                        </div>

                        <div class="th-prm-bento-block column-2">
                            <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                                <div class="icon-circle" style="margin:0;"><i class="fas fa-truck-pickup"></i></div>
                                <h4 style="margin:0;">Giao hàng &amp; COD Toàn Quốc</h4>
                            </div>
                            <p style="font-size: 13px;">Miễn phí vận chuyển cho Laptop, PC và các đơn hàng có giá trị trên 20.000.000đ. Đơn hàng còn lại phí ship COD tùy thuộc vào đơn vị vận chuyển (chuyển phát nhanh).</p>
                            <a target="_blank" href="/cau-hoi-thuong-gap/chinh-sach-giao-hang" class="th-prm-card-link" style="font-size: 13px;">Chi tiết</a>
                        </div>

                        <div class="th-prm-bento-block column-2">
                            <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                                <div class="icon-circle" style="margin:0;"><i class="fas fa-user-tie"></i></div>
                                <h4 style="margin:0;">Tư vấn chuyên sâu</h4>
                            </div>
                            <p style="font-size: 13px;">Phân tích đúng nhu cầu, cung cấp khuyến mãi thiết thực để tối ưu khoản đầu tư công nghệ.</p>
                            <a target="_blank" href="/cau-hoi-thuong-gap/chi-nhanh-cac-cua-hang-thanh-huong" class="th-prm-card-link" style="font-size: 13px;">Chi tiết</a>
                        </div>

                    </div>
                </section>

                <!-- TRỤ CỘT 3: ROW LIST -->
                <section class="th-prm-section" style="border-top: 1px solid #f3f4f6;">
                    <div class="th-prm-row-layout">
                        <div class="ml-2">
                            <div class="th-prm-section-label" style="color: #0055FF;">Trụ cột 03</div>
                            <h2 class="th-prm-section-title" style="margin-bottom:16px;">Chính Sách Chuyên Biệt</h2>
                            <p style="color:#8292A6; font-size:14px; line-height:1.6;">Những đặc quyền được tinh chỉnh riêng biệt nhằm vinh danh sự gắn kết và phục vụ các nhóm khách hàng đặc thù.</p>
                        </div>
                        
                        <div>
                            <div class="th-prm-row-item">
                                <div class="th-prm-row-left">
                                    <div class="th-prm-row-icon"><i class="fas fa-crown"></i></div>
                                    <div>
                                        <h4>Khách hàng thân thiết</h4>
                                        <p>Mua càng nhiều, giá càng tốt. Tích lũy điểm, chiết khấu trực tiếp và quà tặng tri ân định kỳ.</p>
                                    </div>
                                </div>
                                <a target="_blank" href="/cau-hoi-thuong-gap/chinh-sach-dac-quyen-cho-thanh-vien-vip-uu-dai-len-toi-1-300-000-vnd-va-tich-diem-thanh-vien-thanh-huong-technology" class="th-prm-row-btn"><i class="fas fa-arrow-right"></i></a>
                            </div>

                            <div class="th-prm-row-item">
                                <div class="th-prm-row-left">
                                    <div class="th-prm-row-icon"><i class="fas fa-building"></i></div>
                                    <div>
                                        <h4>Giải pháp Doanh nghiệp (B2B)</h4>
                                        <p>Thiết kế trọn gói thiết bị và dịch vụ bảo trì, tối ưu hóa ngân sách và quy trình vận hành cho đại lý.</p>
                                    </div>
                                </div>
                                <a target="_blank" href="/ban-hang-doanh-nghiep" class="th-prm-row-btn"><i class="fas fa-arrow-right"></i></a>
                            </div>

                            <div class="th-prm-row-item">
                                <div class="th-prm-row-left">
                                    <div class="th-prm-row-icon"><i class="fas fa-graduation-cap"></i></div>
                                    <div>
                                        <h4>Đặc quyền ngành Giáo dục</h4>
                                        <p>Trợ giá chuyên biệt, ưu đãi hệ sinh thái phần mềm/phụ kiện cho HSSV và cán bộ giáo dục.</p>
                                    </div>
                                </div>
                                <a target="_blank" href="/cau-hoi-thuong-gap/dac-quyen-tro-gia-danh-rieng-cho-hoc-sinh-sinh-vien-nganh-giao-duc" class="th-prm-row-btn"><i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- FOOTER CTA -->
                <div class="th-prm-footer-cta">
                    <div class="th-prm-footer-content">
                        <h2>Đầu tư thông minh, bảo vệ trọn đời.</h2>
                        <p>Hãy để LaptopRe trở thành điểm tựa công nghệ vững chắc nhất của bạn trên mọi chặng đường.</p>
                        <a target="_blank" rel="nofollow" href="https://zalo.me/1414521354870825817" class="th-prm-btn-glow">Nhận Tư Vấn Đặc Quyền Ngay</a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
                                <div class="b2b-contact-wrapper mt-3">
                                    <button type="button" class="btn btn-block p-2 d-flex align-items-center justify-content-center" data-toggle="modal" data-target="#b2bContactModal" style="border: 1px solid #0159a0; background: #f4f9fd; color: #0159a0; border-radius: 5px; font-weight: 600; cursor: pointer; transition: all 0.3s;">
                                        <i class="fas fa-building mr-2" style="font-size: 18px;"></i>
                                        <div class="text-left">
                                            <div style="font-size: 14px;">ƯU ĐÃI RIÊNG CHO DOANH NGHIỆP/DỰ ÁN</div>
                                            <div style="font-size: 11px; font-weight: normal; color: #555;">Tư vấn cấu hình, báo giá sỉ, đặt hàng từ nhà máy(Full Vat, Co/cq)</div>
                                        </div>
                                    </button>
                                </div>
                                <div class="purchase-action-wrapper mt-3">
                                    {{ csrf_field() }}
                                    @if ($laptop->status == 1)
                                        
                                        <!-- THAY THẾ KHỐI NÀY: Bọc 2 nút vào Flexbox để nằm ngang -->
                                        <div style="display: flex; gap: 10px; width: 100%;">
                                            <button type="button" class="btn-add-cart" onClick="onAddToCart({{ $config->id }}, this)">
                                                <strong><i class="fas fa-cart-plus"></i> THÊM VÀO GIỎ</strong>
                                                <span>Thêm để mua tiếp</span>
                                            </button>

                                            <button type="button" class="btn-buy-now" style="flex: 1; margin-bottom: 0;" onClick="onSubmitCart({{ $config->id }})">
                                                MUA NGAY
                                                <span>Giao hàng miễn phí hoặc nhận tại shop</span>
                                            </button>
                                        </div>

                                    @elseif (in_array($laptop->status, [2, 3, 4]))
                                        <a href="tel:0949121368" class="btn-buy-now d-block text-center text-decoration-none p-1" style="background: #f39c12; border-color: #e67e22;">
                                            GỌI TƯ VẤN ĐẶT HÀNG
                                            <span>Liên hệ để tìm sản phẩm thay thế phù hợp</span>
                                        </a>
                                    @elseif ($laptop->status == 0)
                                        <button class="btn-buy-now" style="background: #95a5a6; border-color: #7f8c8d; cursor: not-allowed;" disabled>
                                            ĐÃ HẾT HÀNG
                                            <span>Vui lòng tham khảo các sản phẩm khác</span>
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
                                    <img src="/templates/laptopre/assets/images/zalo.png" alt="zalo-icon" class="zalo-icon-img">
                                    <span>Chat để được tư vấn ngay (8:00 - 20:00) <i class="fas fa-long-arrow-alt-right ml-1"></i></span>
                                    <input type="hidden" value="1" class="bk-product-qty">
                                </a>
                            </div>
                        </div>
                        @if($laptop->products->where('active', 1)->count())
                        <div class="sidebar-section border-box-radius" id="combo">
                            <h3 class="h3-title">Giảm thêm khi mua kèm</h3>
                            <div class="combo-container">
                                
                                <div class="combo-main-item">
                                    <div class="combo-img" style="background-image: url('/upload/{{ $laptop->picture }}');"></div>
                                    <div class="combo-main-info">
                                        <p class="combo-main-name"><strong>Đang chọn: </strong>{{ $laptop->name }} </p>
                                        <div class="combo-price-wrap">
                                            <span class="combo-price-new" id="main-price-val" data-price="{{ $config->price_promotion ?: $config->price }}">
                                                {{ number_format($config->price_promotion ?: $config->price, 0, ',', '.') }}₫
                                            </span>
                                            @if($config->price_promotion && $config->price > $config->price_promotion)
                                            <span class="combo-price-old" id="main-price-old-val" data-price="{{ $config->price }}">
                                                {{ number_format($config->price, 0, ',', '.') }}₫
                                            </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="combo-list">
                                @foreach($laptop->products as $prod) 
                                    @php
                                        // 1. Lấy ra config đang active của phụ kiện
                                        $prodConfig = $prod->color->first()->config->where('active', 1)->first();
                                        $prod_config_id = $prodConfig->id;

                                        // 2. Giá bán lẻ hiện tại của phụ kiện (ưu tiên giá KM, nếu ko có thì lấy giá gốc)
                                        $basePrice = $prodConfig->price_promotion ?: $prodConfig->price;

                                        // 3. Lấy số tiền giảm giá khi mua kèm từ cột 'discount' trong pivot table
                                        $comboDiscount = $prod->pivot->discount ?? 0;

                                        // 4. Giá cuối cùng khách phải trả khi mua kèm (không để bị âm)
                                        $finalComboPrice = max(0, $basePrice - $comboDiscount);
                                    @endphp
                                    
                                    <label class="addon-label">
                                        <input type="checkbox" class="addon-checkbox" value="{{ $prod_config_id }}" onchange="calculateCombo()" checked>
                                        
                                        <div class="combo-img" style="background-image: url('/upload/{{ $prod->picture }}');"></div>
                                        
                                        <div class="addon-info">
                                            <a class="addon-name" href="/{{ $prod->type . '/' . $prod->slug }}">{{ $prod->name }}</a>
                                            
                                            <div class="combo-price-wrap">
                                                <span class="combo-price-new addon-price-val" data-price="{{ $finalComboPrice }}">
                                                    {{ number_format($finalComboPrice, 0, ',', '.') }}₫
                                                </span>
                                                
                                                @if($comboDiscount > 0)
                                                    <span class="combo-price-old addon-price-old-val" data-price="{{ $basePrice }}">
                                                        {{ number_format($basePrice, 0, ',', '.') }}₫
                                                    </span>
                                                @endif
                                            </div>
                                            
                                            @if($comboDiscount > 0)
                                                <span class="combo-discount-badge" style="background: #fff0f0; color: #d70018; border: 1px solid #fecaca; padding: 2px 6px; border-radius: 4px; font-size: 11px;">
                                                    Giảm <strong>{{ number_format($comboDiscount, 0, ',', '.') }}₫</strong>
                                                </span>
                                            @endif
                                        </div>
                                    </label>
                                @endforeach
                            </div>

                                <hr class="combo-divider">

                                <div class="combo-total-section">
                                    <div class="combo-total-wrap">
                                        <span class="combo-total-label">Tổng tiền:</span>
                                        <div class="combo-price-wrap">
                                            <span class="combo-price-new total-final-new" id="combo-total-new">0₫</span>
                                            <span class="combo-price-old" id="combo-total-old">0₫</span>
                                        </div>
                                    </div>
                                    
                                    <button type="button" class="btn-buy-combo" onclick="onSubmitCart({{ $config->id }})">
                                        <div class="btn-combo-title">Mua <span id="combo-count-items">2</span> sản phẩm</div>
                                        <div class="btn-combo-save">Tiết kiệm <strong id="combo-saved-money">0₫</strong></div>
                                    </button>
                                </div>
                            </div>
                        </div>
                        @endif
                        <div class="viewed-products-section border-box-radius" id="daxem">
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
                                                <img src="/upload/{{ $product->picture }}" alt="{{ $product->name }}">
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

                @if($sameLaptops->count())
                <div class="related-products border-box-radius" id="cungdong">
                    <h2>Các sản phẩm cùng mức giá</h2>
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
                                <img src="/templates/laptopre/assets/images/thuonghieu.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">Thương hiệu đảm bảo</p>
                                <p class="feature-desc">Nhập khẩu, bảo hành chính hãng</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img src="/templates/laptopre/assets/images/doi-tra.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">Đổi trả dễ dàng</p>
                                <p class="feature-desc">Theo chính sách đổi trả tại Thanh Hương</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img src="/templates/laptopre/assets/images/giao-hang.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">Giao hàng miễn phí</p>
                                <p class="feature-desc">Trên toàn quốc</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img src="/templates/laptopre/assets/images/chat-luong.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">Sản phẩm chất lượng</p>
                                <p class="feature-desc">Đảm bảo tương thích và độ bền cao</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        <div id='bk-modal'></div>
        <div class="mobile-action-bar d-flex d-md-none">
            @if ($laptop->status == 1)  
                <a href="javascript:void(0)" class="m-btn btn-cart-outline" onclick="onAddToCart({{ $config->id }}, this)">
                    <i class="fas fa-cart-plus"></i>
                    <span>Thêm giỏ</span>
                </a>

                <a href="javascript:void(0)" onclick="onSubmitCart({{ $config->id }})" class="m-btn btn-buy-now">
                    <strong>MUA NGAY</strong>
                    <span>Giao tận nơi</span>
                </a>
            @elseif (in_array($laptop->status, [2, 3, 4]))
                <a href="tel:0949121368" class="btn-buy-now d-block text-center text-decoration-none p-1" style="background: #f39c12; border-color: #e67e22;">
                    GỌI TƯ VẤN ĐẶT HÀNG
                    <span>Liên hệ để tìm sản phẩm thay thế phù hợp</span>
                </a>
            @elseif ($laptop->status == 0)
                <button class="btn-buy-now" style="background: #95a5a6; border-color: #7f8c8d; cursor: not-allowed;" disabled>
                    ĐÃ HẾT HÀNG
                    <span>Vui lòng tham khảo các sản phẩm khác</span>
                </button>
            @endif
        </div>

        <div class="m-sheet-overlay" id="install-overlay"></div>
        <div class="m-bottom-sheet" id="install-sheet">
            <div class="sheet-header">
                <b>Chọn hình thức trả chậm</b>
                <button class="sheet-close" id="btn-close-install"><i class="fas fa-times"></i></button>
            </div>
            <div class="sheet-body">
                <a href="#" class="sheet-option">
                    <div class="sheet-icon-wrap" style="background: #e3f2fd; color: #0159a0;">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <div class="sheet-info">
                        <strong>Qua thẻ tín dụng (0%)</strong>
                        <span>Visa, Mastercard, JCB, Amex</span>
                    </div>
                    <i class="fas fa-chevron-right sheet-arrow"></i>
                </a>

                <a href="#" class="sheet-option">
                    <div class="sheet-icon-wrap" style="background: #e8f5e9; color: #2e7d32;">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="sheet-info">
                        <strong>Qua công ty tài chính (0%)</strong>
                        <span>Duyệt hồ sơ trong 5 phút</span>
                    </div>
                    <i class="fas fa-chevron-right sheet-arrow"></i>
                </a>

                <a href="#" class="sheet-option">
                    <div class="sheet-icon-wrap" style="background: #fff3e0; color: #f57c00;">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="sheet-info">
                        <strong>Mua trước trả sau <span class="badge badge-danger ml-1" style="font-size: 9px; padding: 3px 5px;">MỚI</span></strong>
                        <span>MWG Paylater, Kredivo, Home Paylater</span>
                    </div>
                    <i class="fas fa-chevron-right sheet-arrow"></i>
                </a>
            </div>
        </div>
<style>
    #b2bContactModal * {
        box-sizing: border-box;
    }

    #b2bContactModal .modal-content {
        border-radius: 20px;
        border: none;
        overflow: hidden;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        background: none;
    }

    /* --- PHẦN HEADER CỐ ĐỊNH --- */
    #b2bContactModal .modal-header {
        background: linear-gradient(90deg, #004DE6, #005CFF);
        padding: 16px 20px;
        border-bottom: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
    }

    /* Vệt sáng trang trí Header */
    #b2bContactModal .modal-header::before {
        content: '';
        position: absolute;
        top: -50%;
        right: 10%;
        width: 150px;
        height: 150px;
        background: #ffffff;
        opacity: 0.1;
        border-radius: 50%;
        filter: blur(30px);
        pointer-events: none;
    }

    .th-b2b-head-left {
        display: flex;
        align-items: center;
        gap: 12px;
        position: relative;
        z-index: 2;
    }

    .th-b2b-head-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.15);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        backdrop-filter: blur(4px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }

    .th-b2b-head-text h5 {
        color: #ffffff;
        font-size: 18px;
        font-weight: 800;
        margin: 0 0 2px 0;
        text-transform: uppercase;
        letter-spacing: -0.5px;
    }

    .th-b2b-head-text p {
        color: #dbeafe;
        font-size: 12px;
        font-weight: 500;
        margin: 0;
    }

    #b2bContactModal .close-btn {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: rgba(0, 0, 0, 0.15);
        color: #ffffff;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        cursor: pointer;
        transition: all 0.3s ease;
        position: relative;
        z-index: 2;
        outline: none !important;
    }
    #b2bContactModal .close-btn:hover {
        background: #ffffff;
        color: #005CFF;
    }

    /* --- PHẦN BODY CUỘN --- */
    #b2bContactModal .modal-body {
        padding: 20px;
        background: #ffffff;
        overflow-y: auto;
        max-height: calc(100vh - 120px);
    }
    #b2bContactModal .modal-body::-webkit-scrollbar { width: 6px; }
    #b2bContactModal .modal-body::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }

    /* KHỐI LIÊN HỆ NHANH */
    .th-b2b-branch-wrap {
        background: #F8FAFC;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 16px;
        margin-bottom: 20px;
    }

    .th-b2b-branch-title {
        font-size: 13px;
        font-weight: 800;
        color: #0F172A;
        text-transform: uppercase;
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 12px;
    }
    .th-b2b-branch-title i { color: #005CFF; font-size: 14px;}

    .th-b2b-branch-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    .th-b2b-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px;
        transition: all 0.2s ease;
    }
    .th-b2b-card:hover {
        border-color: #bfdbfe;
        box-shadow: 0 4px 12px rgba(0, 92, 255, 0.05);
    }

    .th-b2b-card-name {
        font-size: 13px;
        font-weight: 700;
        color: #0F172A;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .th-b2b-card-name i { color: #94a3b8; font-size: 12px; }

    .th-b2b-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }

    .th-b2b-btn-act {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        padding: 8px 4px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none !important;
        transition: all 0.2s ease;
        border: 1px solid transparent;
    }
    .th-b2b-btn-act.call { background: #eff6ff; color: #005CFF; }
    .th-b2b-btn-act.call:hover { background: #005CFF; color: #ffffff; }
    .th-b2b-btn-act.zalo { background: #ffffff; color: #0068FF; border-color: #e2e8f0; }
    .th-b2b-btn-act.zalo:hover { background: #F0F7FF; border-color: #0068FF; }

    /* NÚT XEM QUYỀN LỢI */
    .th-b2b-premium-link {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: #F8FAFC;
        border: 1px solid #e2e8f0;
        color: #0F172A;
        font-size: 13px;
        font-weight: 700;
        padding: 12px;
        border-radius: 99px;
        text-decoration: none !important;
        margin-bottom: 20px;
        transition: all 0.3s ease;
    }
    .th-b2b-premium-link i { color: #005CFF; transition: transform 0.3s; }
    .th-b2b-premium-link:hover {
        background: #eff6ff;
        border-color: #005CFF;
        color: #005CFF !important;
    }
    .th-b2b-premium-link:hover i { transform: scale(1.2); }

    /* ĐƯỜNG CHIA CẮT */
    .th-b2b-divider {
        display: flex;
        align-items: center;
        text-align: center;
        margin-bottom: 20px;
    }
    .th-b2b-divider::before, .th-b2b-divider::after {
        content: '';
        flex: 1;
        border-bottom: 1px dashed #cbd5e1;
    }
    .th-b2b-divider span {
        padding: 0 12px;
        font-size: 11px;
        font-weight: 700;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* --- KHỐI FORM --- */
    .th-form-radio-row {
        display: flex;
        align-items: center;
        gap: 20px;
        margin-bottom: 16px;
    }
    .th-radio-label {
        font-size: 14px;
        font-weight: 700;
        color: #0F172A;
    }
    .th-radio-wrap {
        display: flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
    }
    .th-radio-wrap span { font-size: 14px; color: #475569; font-weight: 500; transition: color 0.2s;}
    .th-radio-wrap:hover span { color: #0F172A; }
    .th-radio-wrap input[type="radio"] {
        width: 18px;
        height: 18px;
        margin: 0;
        accent-color: #005CFF;
        cursor: pointer;
    }

    .th-form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-bottom: 12px;
    }

    .th-input-group {
        position: relative;
        margin-bottom: 12px;
    }
    .th-input-group i {
        position: absolute;
        top: 50%;
        left: 14px;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 14px;
        transition: color 0.3s ease;
        pointer-events: none;
    }
    .th-input-group textarea ~ i {
        top: 20px;
    }
    
    .th-input {
        width: 100%;
        height: 44px;
        background: #F1F5F9;
        border: 1px solid transparent;
        border-radius: 12px;
        padding: 0 16px 0 40px;
        font-size: 16px !important; /* Chống zoom iPhone */
        color: #0F172A;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    .th-input::placeholder { color: #94a3b8; font-weight: 400; font-size: 14px;}
    .th-textarea {
        height: auto;
        padding-top: 12px;
        resize: none;
    }
    .th-input:focus {
        background: #ffffff;
        border-color: #005CFF;
        box-shadow: 0 0 0 3px rgba(0, 92, 255, 0.1);
        outline: none;
    }
    .th-input:focus ~ i { color: #005CFF; }

    /* NÚT SUBMIT */
    .th-submit-btn {
        width: 100%;
        height: 48px;
        background: #005CFF;
        color: #ffffff;
        border: none;
        border-radius: 12px;
        font-size: 15px;
        font-weight: 800;
        text-transform: uppercase;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-top: 8px;
        outline: none !important;
    }
    .th-submit-btn:hover {
        background: #004DE6;
        box-shadow: 0 8px 24px -6px rgba(0, 92, 255, 0.4);
        transform: translateY(-2px);
    }

    .th-secure-text {
        text-align: center;
        font-size: 12px;
        color: #16A34A;
        font-weight: 600;
        margin-top: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    /* --- RESPONSIVE MOBILE TỐI ƯU --- */
    @media (max-width: 767px) {
        #b2bContactModal .modal-header { padding: 16px; }
        #b2bContactModal .modal-body { padding: 16px; max-height: calc(100vh - 80px); }
        .th-b2b-head-text h5 { font-size: 16px; }
        .th-b2b-head-text p { font-size: 11px; }
        .th-b2b-branch-grid { grid-template-columns: 1fr; gap: 12px; }
        .th-form-grid { grid-template-columns: 1fr; gap: 0; }
        .th-b2b-premium-link { font-size: 12px; padding: 10px; }
    }
</style>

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
                                        <img src="/templates/laptopre/assets/images/zalo.png" width="13px" style="margin:0"> Zalo
                                    </a>
                                </div>
                            </div>
                            <!-- TP.HCM -->
                            <div class="th-b2b-card">
                                <div class="th-b2b-card-name"><i class="fas fa-map-marker-alt"></i> TP.HCM (Tân Bình)</div>
                                <div class="th-b2b-actions">
                                    <a href="tel:0345674889" class="th-b2b-btn-act call"><i class="fas fa-phone-alt"></i> 0345 674 889</a>
                                    <a href="https://zalo.me/0345674889" target="_blank" class="th-b2b-btn-act zalo">
                                        <img src="/templates/laptopre/assets/images/zalo.png" width="13px" style="margin:0"> Zalo
                                    </a>
                                </div>
                            </div>
                            <!-- Đà Nẵng 1 -->
                            <div class="th-b2b-card">
                                <div class="th-b2b-card-name"><i class="fas fa-map-marker-alt"></i> Đà Nẵng (Hàm Nghi)</div>
                                <div class="th-b2b-actions">
                                    <a href="tel:0949121368" class="th-b2b-btn-act call"><i class="fas fa-phone-alt"></i> 0949 12 1368</a>
                                    <a href="https://zalo.me/0949121368" target="_blank" class="th-b2b-btn-act zalo">
                                        <img src="/templates/laptopre/assets/images/zalo.png" width="13px" style="margin:0"> Zalo
                                    </a>
                                </div>
                            </div>
                            <!-- Đà Nẵng 2 -->
                            <div class="th-b2b-card">
                                <div class="th-b2b-card-name"><i class="fas fa-map-marker-alt"></i> Đà Nẵng (Thái Thị Bôi)</div>
                                <div class="th-b2b-actions">
                                    <a href="tel:0968886363" class="th-b2b-btn-act call"><i class="fas fa-phone-alt"></i> 096 888 63 63</a>
                                    <a href="https://zalo.me/0968886363" target="_blank" class="th-b2b-btn-act zalo">
                                        <img src="/templates/laptopre/assets/images/zalo.png" width="13px" style="margin:0"> Zalo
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
                        <textarea name="note" class="th-input th-textarea" rows="2" placeholder="Ghi chú (VD: Cần mua 10 máy, cần xuất VAT...)"></textarea>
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
    @stop
    @section('footer')
<script>
    $(document).ready(function() {
        let $policyList = $('#chinh-sach .policy-list');
        
        if ($policyList.children().length === 0 || $.trim($policyList.html()) === '') {
            $('#chinh-sach').hide();
        }
    });
    function SubmitCustomerRegister() {
        // 1. Lấy dữ liệu từ Form (Dùng ID formB2bContact và name của input)
        let name = $('#formB2bContact input[name="fullname"]').val().trim();
        let phone = $('#formB2bContact input[name="phone"]').val().trim();
        let company = $('#formB2bContact input[name="company"]').val().trim();
        let masothue = $('#formB2bContact input[name="masothue"]').val().trim();
        let email = $('#formB2bContact input[name="email"]').val().trim();
        let note = $('#formB2bContact textarea[name="note"]').val().trim();
        let gender = $('#formB2bContact input[name="gender"]:checked').val();
        
        let config_id = $('#formB2bContact input[name="config_id"]').val();
        
        let token = $('#formB2bContact input[name="_token"]').val(); // Lấy từ thẻ @csrf

        // 2. Validate cơ bản bằng JS
        if (name === '') {
            alert('Vui lòng nhập Họ và Tên!');
            $('#formB2bContact input[name="fullname"]').focus();
            return;
        }
        if (phone === '' || phone.length < 9) {
            alert('Vui lòng nhập Số điện thoại hợp lệ!');
            $('#formB2bContact input[name="phone"]').focus();
            return;
        }

        // 3. Đổi trạng thái Nút bấm sang Đang gửi
        // Tìm đúng cái nút button có onclick là SubmitCustomerRegister trong form này
        let $btn = $('#formB2bContact button[onclick="SubmitCustomerRegister()"]'); 
        let originalText = $btn.html();
        $btn.html('<i class="fas fa-spinner fa-spin"></i> ĐANG GỬI...').prop('disabled', true);

        // 4. Bắn AJAX lên Route đã tạo
        $.ajax({
            url: "{{ route('ajax.b2b.contact') }}", // Nhớ đảm bảo Route này chuẩn trong Laravel
            type: 'POST',
            data: {
                _token: token,
                txtGender: gender,
                txtCustomerName: name,
                txtCustomerMobile: phone,
                txtCompanyName: company,
                txtMasothue: masothue,
                txtCustomerEmail: email,
                // Gửi thêm 3 trường quan trọng này lên Server
                txtNote: note,
                config_id: config_id
            },
            success: function(res) {
                if (res.success) {
                    // Thành công: Báo lỗi, xóa trắng form và ĐÓNG MODAL
                    alert(res.message || 'Gửi yêu cầu thành công! Chúng tôi sẽ sớm liên hệ.');
                    $('#formB2bContact textarea[name="note"]').val('');
                    $('#b2bContactModal').modal('hide'); // Đóng Popup cho đẹp
                } else {
                    alert(res.message || 'Có lỗi xảy ra, vui lòng thử lại.');
                }
                // Trả lại nút
                $btn.html(originalText).prop('disabled', false);
            },
            error: function(err) {
                console.log(err);
                alert('Lỗi kết nối mạng, vui lòng thử lại sau!');
                $btn.html(originalText).prop('disabled', false);
            }
        });
    }
</script>
    <script src="https://pc.baokim.vn/js/bk_plus_v2.popup.js"></script>
    <script type="text/javascript">
        jQuery(document).ready(function($) {
            $(window).scroll(function() {
                if ($(window).scrollTop() == $(document).height() - $(window).height()) {
                    $(".sticky_detail").addClass("change-bg-stick");
                } else {
                    $(".sticky_detail").removeClass("change-bg-stick");
                }
            });
    
        });
    </script>

        <script>

            function onSubmitCart(idConfig) {
                let combos = [];
                $('.addon-checkbox:checked').each(function() {
                    if(this.value && this.value !== "0") {
                        combos.push(this.value);
                    }
                });

                let promotionValue = $("input[type='radio'][name='promoSelect']:checked").val();
                let colorValue = $("input[type='radio'][name='colorSelect']:checked").val();
                
                // --- BẮT ĐẦU SỬA ---
                let giftSelectOption = $("input[type='radio'][name='giftSelectOption']:checked").val();
                let noGiftValue = null;
                
                // Nếu có chọn ở mục 2 VÀ giá trị không phải là 'has_gift' (tức là khách chọn trừ tiền)
                if (giftSelectOption && giftSelectOption !== 'has_gift') {
                    noGiftValue = giftSelectOption;
                }
                // --- KẾT THÚC SỬA ---

                let payload = {
                    _token: $('input[name="_token"]').val() || $('meta[name="csrf-token"]').attr('content'),
                    main_config_id: idConfig,
                    color_id: colorValue, 
                    combo_ids: combos,
                    promotion_id: promotionValue || 0,
                    no_gift_value: noGiftValue
                };

                let $btn = $('.btn-buy-combo').length ? $('.btn-buy-combo') : $('.btn-buy-now');
                let originalHtml = $btn.html(); 
                $btn.html('<div style="font-size: 15px; font-weight: bold;"><i class="fas fa-spinner fa-spin"></i> Đang xử lý...</div>').css('pointer-events', 'none');

                // Bắn AJAX
                $.ajax({
                    url: '/cart/buy-now', 
                    type: 'POST',
                    data: payload,
                    success: function(res) {
                        if(res.success && res.redirect_url) {
                            window.location.href = res.redirect_url;
                        } else {
                            alert('Có lỗi xảy ra khi thêm giỏ hàng!');
                            $btn.html(originalHtml).css('pointer-events', 'auto');
                        }
                    },
                    error: function(err) {
                        console.log("Lỗi thêm vào giỏ hàng: ", err);
                        alert("Lỗi kết nối máy chủ. Vui lòng thử lại!");
                        $btn.html(originalHtml).css('pointer-events', 'auto');
                    }
                });
            }

            // HÀM MỚI: Thêm vào giỏ hàng có Delay & Trạng thái Disabled
            function onAddToCart(idConfig, btnElement) {
                let combos = [];
                $('.addon-checkbox:checked').each(function() {
                    if(this.value && this.value !== "0") {
                        combos.push(this.value);
                    }
                });

                let promotionValue = $("input[type='radio'][name='promoSelect']:checked").val();
                let colorValue = $("input[type='radio'][name='colorSelect']:checked").val();
                
                let giftSelectOption = $("input[type='radio'][name='giftSelectOption']:checked").val();
                let noGiftValue = null;
                
                if (giftSelectOption && giftSelectOption !== 'has_gift') {
                    noGiftValue = giftSelectOption;
                }

                let payload = {
                    _token: $('input[name="_token"]').val() || $('meta[name="csrf-token"]').attr('content'),
                    main_config_id: idConfig,
                    color_id: colorValue, 
                    combo_ids: combos,
                    promotion_id: promotionValue || 0,
                    no_gift_value: noGiftValue,
                    is_ajax_add: 1 // Cờ báo hiệu xử lý ngầm
                };

                let $btn = $(btnElement);
                let originalHtml = $btn.html(); 
                
                // 1. TRẠNG THÁI 1: KHÓA NÚT VÀ HIỂN THỊ "ĐANG THÊM..."
                $btn.prop('disabled', true).css('pointer-events', 'none');

                if($btn.hasClass('btn-add-cart')) { // Nút Desktop
                    $btn.html('<strong><i class="fas fa-spinner fa-spin"></i> ĐANG THÊM...</strong><span>Vui lòng đợi</span>');
                } else { // Nút Mobile
                    $btn.html('<i class="fas fa-spinner fa-spin"></i><span>Đang thêm...</span>');
                }

                // Bắn AJAX
                $.ajax({
                    url: '/cart/buy-now', 
                    type: 'POST',
                    data: payload,
                    success: function(res) {
                        if(res.success) {
                            // 2. TRẠNG THÁI 2: ĐÃ THÊM THÀNH CÔNG (Vẫn khóa nút)
                            if($btn.hasClass('btn-add-cart')) {
                                $btn.html('<strong><i class="fas fa-check text-success"></i> ĐÃ THÊM</strong><span class="text-success">Vào giỏ hàng</span>');
                            } else {
                                $btn.html('<i class="fas fa-check text-success"></i><span class="text-success">Đã thêm vào giỏ</span>');
                            }

                            let $cartCountEl = $('.th-cart-count');
                
                            let currentCount = parseInt($cartCountEl.first().text()) || 0;
                            let newCount = res.total_items ? res.total_items : (currentCount + 1);
                            $cartCountEl.text(newCount);

                            // Hiệu ứng chớp giỏ hàng
                            $cartCountEl.addClass('pulse-animation');
                            setTimeout(() => $cartCountEl.removeClass('pulse-animation'), 500);

                            // 3. TRẠNG THÁI 3: ĐỢI 2 GIÂY -> TRẢ NÚT VỀ CŨ VÀ BẬT THÔNG BÁO TOAST
                            setTimeout(function() {
                                // Mở khóa và trả nguyên trạng nút
                                $btn.html(originalHtml).prop('disabled', false).css('pointer-events', 'auto');

                                // Hiện Toast thông báo
                                let $toast = $('#customToast');
                                $toast.addClass('toast-active');

                                // Tắt Toast sau 3 giây
                                setTimeout(() => {
                                    $toast.removeClass('toast-active');
                                }, 3000);

                            }, 2000); // 2000ms = 2 giây

                        } else {
                            alert('Có lỗi xảy ra khi thêm giỏ hàng!');
                            // Lỗi thì trả nút lại ngay lập tức
                            $btn.html(originalHtml).prop('disabled', false).css('pointer-events', 'auto');
                        }
                    },
                    error: function(err) {
                        console.log("Lỗi thêm vào giỏ hàng: ", err);
                        alert("Lỗi kết nối máy chủ. Vui lòng thử lại!");
                        // Lỗi thì trả nút lại ngay lập tức
                        $btn.html(originalHtml).prop('disabled', false).css('pointer-events', 'auto');
                    }
                });
            }

            function onSubmitInstallment(idConfig, baseUrl) {
                // 1. Gom dữ liệu Combo
                let combos = [];
                $('.addon-checkbox:checked').each(function() {
                    if(this.value && this.value !== "0") {
                        combos.push(this.value);
                    }
                });

                // 2. Gom dữ liệu Quà tặng & Khuyến mãi
                let promotionValue = $("input[type='radio'][name='promoSelect']:checked").val();
                
                // --- BẮT ĐẦU SỬA ---
                let giftSelectOption = $("input[type='radio'][name='giftSelectOption']:checked").val();
                let noGiftValue = null;
                if (giftSelectOption && giftSelectOption !== 'has_gift') {
                    noGiftValue = giftSelectOption;
                }
                // --- KẾT THÚC SỬA ---

                // 3. Đóng gói thành chuỗi tham số URL (Query String)
                let params = new URLSearchParams();
                if (promotionValue) params.append('promotion_id', promotionValue);
                if (noGiftValue) params.append('no_gift_value', noGiftValue);
                
                // Nối mảng combo vào URL (dạng combo_id[]=1&combo_id[]=2)
                combos.forEach(function(comboId) {
                    params.append('combo_id[]', comboId);
                });

                // 4. Tạo hiệu ứng Loading cho nút (giống nút Mua ngay)
                let $btn = $('.btn-installment');
                let originalHtml = $btn.html(); 
                $btn.html('<div style="font-size: 15px; font-weight: bold;"><i class="fas fa-spinner fa-spin"></i> Đang chuyển hướng...</div>').css('pointer-events', 'none');

                // 5. Chuyển hướng sang trang trả góp kèm theo Data
                let finalUrl = baseUrl;
                // Nếu có tham số thì gắn thêm dấu ?
                if (params.toString() !== '') {
                    finalUrl += '?' + params.toString();
                }
                window.location.href = finalUrl;
            }

            function clearViewedHistory(id = 'all', btnElement = null) {
                let $slider = $('.compact-slider');

                if (id === 'all') {
                    $('#daxem').fadeOut(300);
                } else {
                    if (btnElement) {
                        if ($slider.hasClass('slick-initialized')) {
                            let totalSlides = $slider.slick('getSlick').slideCount;

                            if (totalSlides <= 1) {
                                $('#daxem').fadeOut(300);
                            } else {
                                let slideIndex = $(btnElement).closest('.slick-slide').attr('data-slick-index');
                                
                                $slider.slick('slickRemove', parseInt(slideIndex));
                            }
                        } else {
                            $(btnElement).closest('.v-product-card-compact').fadeOut(300, function() {
                                $(this).remove();
                            });
                        }
                    }
                }

                // =========================================================
                // BƯỚC 2: GỬI AJAX NGẦM LÊN SERVER ĐỂ ĐỒNG BỘ DỮ LIỆU
                // =========================================================
                let requestData = {};
                if (id !== 'all') {
                    requestData.id = id;
                }

                $.ajax({
                    url: '/laptopre/xoa-lich-su', // Đảm bảo đúng route của bác
                    type: 'GET', 
                    data: requestData,
                    success: function (res) {
                        console.log("Đồng bộ xóa lịch sử server thành công!");
                    },
                    error: function (err) {
                        console.log("Có lỗi xảy ra trên server khi xóa lịch sử", err);
                    }
                });
            }

        </script>

        <script>
            $(document).ready(function() {
                $(".map-point-sm").click(function() {
                    $(".c-user-rate").toggleClass("d-none");
                });
            });

            $(document).ready(function() {

                $(".video").css({
                    "width": $("#player").css("width"),
                    "height": $("#player").css("height")
                });

                $(".button").click(function() {
                    $(".video-wrapper").fadeIn('fast', function() {
                        $(".video").fadeIn();
                        $(".video").center();
                    });
                });

                $(".video-wrapper").click(function(e) {
                    if ($(e.target).is(".video-wrapper")) {
                        $(".video").fadeOut(function() {
                            $(".video-wrapper").fadeOut(function() {
                                $(".video, .video-wrapper").css({
                                    'display': 'none'
                                });
                                var src = $("#player").attr("src");
                                $("#player").attr("src", "");
                                $("#player").attr("src", src);
                            });
                        });
                    }
                });

                $(document).keyup(function(e) {
                    var isShown = $(".video-wrapper").css("display");

                    if (isShown !== "none" && e.which == 27) {
                        $(".video-wrapper").click();
                    }

                });

            });

        </script>
        


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            window.toggleOptions = function(el, event) {
                event.preventDefault();
                event.stopPropagation();
                
                let parent = el.parentElement; // Lấy thẻ bọc ngoài của nút Xem thêm
                let hiddenItems = parent.querySelectorAll('.hidden-option');
                let isExpanded = el.getAttribute('data-expanded') === 'true';
                
                // Lấy đoạn text gốc (vd: "Xem thêm khuyến mãi" hoặc "Xem thêm quà tặng")
                let baseText = el.innerText.replace('Xem thêm ', '').replace('Thu gọn ', '').trim();

                if (isExpanded) {
                    hiddenItems.forEach(item => item.classList.add('d-none'));
                    el.innerHTML = 'Xem thêm ' + baseText + ' <i class="fa fa-angle-down"></i>';
                    el.setAttribute('data-expanded', 'false');
                } else {
                    hiddenItems.forEach(item => item.classList.remove('d-none'));
                    el.innerHTML = 'Thu gọn ' + baseText + ' <i class="fa fa-angle-up"></i>';
                    el.setAttribute('data-expanded', 'true');
                }
            };

            // 2. Hàm tính tổng ưu đãi (Dành cho Header)
            window.updatePromoHeaderTotal = function() {
                let headerEl = document.getElementById('promo-total-value');
                if (!headerEl) return;

                let maxTotalDiscount = 0;
                // Lấy giá gốc của máy để làm mốc tính %
                let basePriceEl = document.querySelector('.fpt-main-price');
                let basePrice = basePriceEl ? parseInt(basePriceEl.getAttribute('data-base-price')) || 0 : 0;

                let firstPromo = document.querySelector('#promoOptions .fpt-promo-item input[type="radio"]:checked');
                if (firstPromo) {
                    let maxDiscount = parseInt(firstPromo.getAttribute('data-discount')) || 0;
                    let percent = parseFloat(firstPromo.getAttribute('data-percent')) || 0;

                    if (percent > 0) {
                        let calcDiscount = basePrice * (percent / 100);
                        // Nếu có maxDiscount và tiền % vượt quá maxDiscount thì lấy maxDiscount
                        maxTotalDiscount += (maxDiscount > 0 && calcDiscount > maxDiscount) ? maxDiscount : calcDiscount;
                    } else {
                        maxTotalDiscount += maxDiscount; // Giảm tiền mặt
                    }
                }

                let firstGift = document.querySelector('#giftOptions .fpt-promo-item input[type="radio"]:checked');
                if (firstGift && firstGift.hasAttribute('data-discount')) {
                    maxTotalDiscount += parseInt(firstGift.getAttribute('data-discount')) || 0;
                }

                if (maxTotalDiscount > 0) {
                    headerEl.innerText = 'Giá bao gồm khuyến mãi ' + new Intl.NumberFormat('vi-VN').format(maxTotalDiscount) + 'đ và đặc quyền dịch vụ';
                } else {
                    headerEl.innerText = 'Đặc quyền dịch vụ dành riêng cho bạn';
                }
            };

            // 3. Hàm tính tiền trừ trực tiếp trên web
            const mainPriceEl = document.querySelector('.fpt-main-price');
            if (mainPriceEl) {
                let basePrice = parseInt(mainPriceEl.getAttribute('data-base-price'), 10);
                if (!basePrice || isNaN(basePrice)) {
                    let basePriceStr = mainPriceEl.textContent.replace(/[^\d]/g, '');
                    basePrice = parseInt(basePriceStr, 10) || 0;
                    mainPriceEl.setAttribute('data-base-price', basePrice);
                }

                window.updateFinalPrice = function() {
                    let currentBase = parseInt(mainPriceEl.getAttribute('data-base-price'), 10) || 0;
                    let goodPrice = parseInt(mainPriceEl.getAttribute('data-good-price'), 10);
                    if (isNaN(goodPrice)) goodPrice = 1;
                    let hasPromoRadios = !!document.querySelector('input[name="promoSelect"]');
                    let hasGiftRadios = !!document.querySelector('input[name="giftSelectOption"]');
                    let effAttr = parseInt(mainPriceEl.getAttribute('data-effective-price'), 10);
                    let totalDiscount = 0;

                    if (goodPrice !== 0) {
                        const activePromo = document.querySelector('input[name="promoSelect"]:checked');
                        if (activePromo) {
                            let maxDiscount = parseInt(activePromo.getAttribute('data-discount')) || 0;
                            let percent = parseFloat(activePromo.getAttribute('data-percent')) || 0;

                            if (percent > 0) {
                                let calcDiscount = currentBase * (percent / 100);
                                totalDiscount += (maxDiscount > 0 && calcDiscount > maxDiscount) ? maxDiscount : calcDiscount;
                            } else {
                                totalDiscount += maxDiscount;
                            }
                        } else if (!hasPromoRadios && !hasGiftRadios && effAttr > 0 && effAttr < currentBase) {
                            totalDiscount += (currentBase - effAttr);
                        }

                        const activeGift = document.querySelector('input[name="giftSelectOption"]:checked');
                        if (activeGift && activeGift.hasAttribute('data-discount')) {
                            totalDiscount += parseInt(activeGift.getAttribute('data-discount')) || 0;
                        }
                    }

                    let finalPrice = Math.max(0, Math.round(currentBase - totalDiscount));
                    mainPriceEl.innerText = new Intl.NumberFormat('vi-VN').format(finalPrice) + 'đ';

                    let subWrap = document.querySelector('.fpt-sub-price');
                    let origEl = document.querySelector('.fpt-original-price');
                    let pctEl = document.querySelector('.fpt-discount-percent');
                    let origPrice = parseInt(mainPriceEl.getAttribute('data-original-price'), 10) || 0;
                    if (origEl && origPrice > finalPrice && finalPrice > 0) {
                        origEl.innerText = new Intl.NumberFormat('vi-VN').format(origPrice) + 'đ';
                        let pct = Math.round(((origPrice - finalPrice) / origPrice) * 100);
                        if (subWrap) subWrap.style.display = '';
                        if (pctEl) {
                            if (pct > 0) {
                                pctEl.innerText = '-' + pct + '%';
                                pctEl.style.display = '';
                            } else {
                                pctEl.style.display = 'none';
                            }
                        }
                    } else {
                        if (pctEl) pctEl.style.display = 'none';
                        if (subWrap && origPrice <= finalPrice) subWrap.style.display = 'none';
                    }
                };

                // Lắng nghe Click toàn khối để tính tiền & update tổng tiền H3
                document.addEventListener('click', function(e) {
                    if (e.target.closest('.fpt-promo-item')) {
                        setTimeout(() => {
                            if (typeof updateFinalPrice === 'function') updateFinalPrice();
                            if (typeof updatePromoHeaderTotal === 'function') updatePromoHeaderTotal();
                        }, 50); 
                    }
                });
            }

            // Chạy các hàm ngay khi tải trang xong
            setTimeout(function() {
                if (typeof updatePromoHeaderTotal === 'function') updatePromoHeaderTotal();
                if (typeof updateFinalPrice === 'function') updateFinalPrice();
            }, 100);




            calculateCombo();
            const tooltipBox = document.createElement('div');
            tooltipBox.className = 'custom-smart-tooltip';
            document.body.appendChild(tooltipBox);

            // 2. Tìm tất cả các phần tử cần hiển thị Tooltip (Cả Quà và Khuyến mãi)
            const triggers = document.querySelectorAll('.smart-tooltip-trigger');

            triggers.forEach(trigger => {
                const showTooltip = function(e) {
                    const contentBox = this.querySelector('.tooltip-raw-content');
                    if (!contentBox || contentBox.innerHTML.trim() === '') return;

                    // Bơm nội dung HTML vào hộp
                    tooltipBox.innerHTML = contentBox.innerHTML;
                    
                    // Lấy tọa độ của thẻ đang được rê chuột vào
                    const rect = this.getBoundingClientRect();
                    
                    // Bật lên tạm để đo chiều cao/rộng
                    tooltipBox.style.display = 'block';
                    tooltipBox.classList.add('show');
                    const tooltipRect = tooltipBox.getBoundingClientRect();
                    
                    // --- TÍNH TOÁN TRỤC X (Căn giữa) ---
                    let left = rect.left + (rect.width / 2) - (tooltipRect.width / 2);
                    // Ép vào trong nếu tràn lề màn hình
                    if (left < 10) left = 10;
                    if (left + tooltipRect.width > window.innerWidth - 10) {
                        left = window.innerWidth - tooltipRect.width - 10;
                    }

                    // --- TÍNH TOÁN TRỤC Y (Thông minh lật lên/xuống) ---
                    const spaceAbove = rect.top; 
                    const spaceBelow = window.innerHeight - rect.bottom; 
                    const tooltipHeight = tooltipRect.height + 10; 

                    let top = 0;
                    
                    // Ưu tiên lật lên trên (giống thiết kế gốc của bạn) nếu bên trên đủ chỗ
                    if (spaceAbove >= tooltipHeight || spaceAbove > spaceBelow) {
                        top = rect.top - tooltipHeight;
                        tooltipBox.style.transform = 'translateY(10px)'; // Trượt từ dưới lên
                    } 
                    // Nếu bên trên thiếu chỗ -> Lật xuống dưới
                    else {
                        top = rect.bottom + 10;
                        tooltipBox.style.transform = 'translateY(-10px)'; // Trượt từ trên xuống
                    }

                    // Gắn tọa độ
                    tooltipBox.style.top = top + 'px';
                    tooltipBox.style.left = left + 'px';
                    
                    // Hủy transform để nó bay về vị trí thực tế mượt mà
                    setTimeout(() => tooltipBox.style.transform = 'translateY(0)', 10);
                };

                const hideTooltip = function() {
                    tooltipBox.classList.remove('show');
                };

                // Bắt sự kiện PC
                trigger.addEventListener('mouseenter', showTooltip);
                trigger.addEventListener('mouseleave', hideTooltip);
                
                // Bắt sự kiện Mobile (Bấm chạm)
                trigger.addEventListener('touchstart', function(e) {
                    // Không preventDefault ở Khuyến mãi để khách vẫn tick được vào radio button
                    if(!this.closest('.fpt-promo-item')) {
                        e.preventDefault(); 
                    }
                    showTooltip.call(this, e);
                    
                    setTimeout(() => {
                        document.addEventListener('touchstart', function hideOnOutsideTouch() {
                            hideTooltip();
                            document.removeEventListener('touchstart', hideOnOutsideTouch);
                        }, { once: true });
                    }, 100);
                });
            });
        });

        function calculateCombo() {
            // 1. Lấy giá của máy chính
            let mainPriceNode = document.getElementById('main-price-val');
            let mainPriceOldNode = document.getElementById('main-price-old-val');
            
            let totalNew = parseInt(mainPriceNode.getAttribute('data-price') || 0);
            let totalOld = mainPriceOldNode ? parseInt(mainPriceOldNode.getAttribute('data-price') || 0) : totalNew;
            let itemCount = 1; // Mặc định luôn có 1 máy chính

            // 2. Lặp qua các phụ kiện MUA KÈM đang được CHECK
            document.querySelectorAll('.addon-checkbox:checked').forEach(function(checkbox) {
                let label = checkbox.closest('.addon-label');
                let newPrice = parseInt(label.querySelector('.addon-price-val').getAttribute('data-price') || 0);
                let oldPriceNode = label.querySelector('.addon-price-old-val');
                let oldPrice = oldPriceNode ? parseInt(oldPriceNode.getAttribute('data-price') || 0) : newPrice;

                totalNew += newPrice;
                totalOld += oldPrice;
                itemCount++;
            });

            // 3. Tính tiền tiết kiệm được
            let moneySaved = totalOld - totalNew;

            // 4. Hàm format tiền tệ VNĐ
            const formatVND = (num) => new Intl.NumberFormat('vi-VN').format(num) + '₫';

            // 5. Đổ dữ liệu ra màn hình
            document.getElementById('combo-total-new').innerText = formatVND(totalNew);
            document.getElementById('combo-count-items').innerText = itemCount;
            
            // Nếu có giảm giá thì mới hiện giá cũ và tiền tiết kiệm
            let oldPriceEl = document.getElementById('combo-total-old');
            let saveMoneyEl = document.getElementById('combo-saved-money');
            
            if (moneySaved > 0) {
                oldPriceEl.innerText = formatVND(totalOld);
                oldPriceEl.style.display = 'inline-block';
                saveMoneyEl.innerText = formatVND(moneySaved);
                saveMoneyEl.parentElement.style.display = 'block';
            } else {
                oldPriceEl.style.display = 'none';
                saveMoneyEl.parentElement.style.display = 'none';
            }
        }
            $(document).ready(function () {

                // === 1. KÍCH HOẠT SLICK SLIDER ===
                var $sliderMain = $('.slider-main');
                var $sliderNav = $('.slider-nav');

                if ($sliderMain.length) {
                    // Đếm tổng số slide thực tế
                    $('#total-slides').text($sliderMain.children('.slide-item').length);

                    $sliderMain.slick({
                        slidesToShow: 1,
                        slidesToScroll: 1,
                        arrows: true,
                        fade: false,
                        infinite: false, // QUAN TRỌNG: Tắt vòng lặp vô tận để chống lỗi
                        asNavFor: '.slider-nav',
                        prevArrow: '<div class="slick-prev"><i class="fas fa-chevron-left"></i></div>',
                        nextArrow: '<div class="slick-next"><i class="fas fa-chevron-right"></i></div>'
                    });

                    $sliderNav.slick({
                        slidesToShow: 8, // Hiển thị 5 ảnh nhỏ dạng vuông rất đẹp
                        slidesToScroll: 1,
                        asNavFor: '.slider-main',
                        dots: false,
                        arrows: true,
                        centerMode: false,
                        infinite: false, // QUAN TRỌNG: Tắt vòng lặp vô tận để thumb không bị mất
                        focusOnSelect: true,
                        prevArrow: '<div class="slick-prev"><i class="fas fa-chevron-left"></i></div>',
                        nextArrow: '<div class="slick-next"><i class="fas fa-chevron-right"></i></div>',
                        responsive: [
                            { breakpoint: 1024, settings: { slidesToShow: 4 } },
                            { breakpoint: 768, settings: { slidesToShow: 4 } }
                        ]
                    });

                    // Cập nhật số đếm
                    $sliderMain.on('beforeChange', function (event, slick, currentSlide, nextSlide) {
                        $('#current-slide').text(nextSlide + 1);
                    });

                    // === 2. KÍCH HOẠT MAGNIFIC POPUP ===
                    $sliderMain.magnificPopup({
                        delegate: '.slide-item:not(.slick-cloned)',
                        type: 'image',
                        tLoading: 'Đang tải...',
                        mainClass: 'mfp-img-mobile mfp-fade',
                        
                        // [FIX LỖI] Ép thư viện giữ cố định vị trí, không tính toán lại chiều cao trang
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
                            // [FIX LỖI] Khóa cứng trang web khi mở ảnh (Đặc trị cho iOS Safari)
                            open: function() {
                                this.stScrollPos = window.pageYOffset;
                                $('html, body').css({
                                    overflow: 'hidden',
                                    position: 'fixed',
                                    top: `-${this.stScrollPos}px`,
                                    width: '100%'
                                });
                            },
                            // [FIX LỖI] Gỡ khóa và trả trang web về đúng vị trí cũ khi tắt ảnh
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
                // Kích hoạt Slider cho Sản phẩm đã xem
                if ($('.compact-slider').length > 0) {
                    // Đảm bảo chỉ gọi slick khi nó chưa được gọi
                    $('.compact-slider').not('.slick-initialized').slick({
                        slidesToShow: 2,       // Hiện đúng 2 sản phẩm
                        slidesToScroll: 1,     // Vuốt mỗi lần 1 cái
                        autoplay: false,       
                        arrows: true,          
                        dots: false,           
                        infinite: false,       // Hết sản phẩm thì tắt vòng lặp
                        // Bỏ thẻ <i> đi vì CSS đã tự động vẽ icon rồi
                        prevArrow: '<button type="button" class="slick-prev"></button>',
                        nextArrow: '<button type="button" class="slick-next"></button>',
                        responsive: [
                            {
                                breakpoint: 768,
                                settings: {
                                    slidesToShow: 1.2, // Mobile cho lòi ra 1 khúc để khách biết vuốt
                                    arrows: false
                                }
                            }
                        ]
                    });
                }
            });
        </script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {

                function initTabs() {
                    const tabBtns = document.querySelectorAll('.tab-btn');
                    const tabPanels = document.querySelectorAll('.tab-panel');

                    if (tabBtns.length === 0) return;

                    tabBtns.forEach(btn => {
                        btn.addEventListener('click', function () {
                            tabBtns.forEach(b => b.classList.remove('active'));
                            tabPanels.forEach(p => p.classList.remove('active'));

                            this.classList.add('active');

                            const targetId = this.getAttribute('data-target');
                            const targetPanel = document.getElementById(targetId);
                            if (targetPanel) {
                                targetPanel.classList.add('active');
                            }
                        });
                    });
                    $('#specs').addClass('active');
                }

                // 2. HÀM XỬ LÝ ACCORDION (Mở 1 tab, đóng tab khác trong cùng 1 khối)
                function initAccordion() {
                    const accHeaders = document.querySelectorAll('.accordion-header');
                    const accItems = document.querySelectorAll('.accordion-item');

                    if (accHeaders.length === 0) return;

                    // MỚI THÊM: Xóa toàn bộ class 'active' của các accordion item ngay khi load trang
                    accItems.forEach(item => item.classList.remove('active'));

                    accHeaders.forEach(header => {
                        header.addEventListener('click', function () {
                            const currentItem = this.parentElement;
                            
                            // Tìm khối .accordion chứa cái item vừa click
                            const parentAccordion = currentItem.closest('.accordion');

                            // Nếu tìm thấy khối cha, chỉ đóng các item BÊN TRONG khối cha đó
                            if (parentAccordion) {
                                parentAccordion.querySelectorAll('.accordion-item').forEach(item => {
                                    // Nếu không phải là item đang click thì xóa class active (đóng lại)
                                    if (item !== currentItem) {
                                        item.classList.remove('active');
                                    }
                                });
                            }

                            // Bật/tắt trạng thái mở của chính item vừa click
                            currentItem.classList.toggle('active');
                        });
                    });
                }

                // GỌI HÀM THỰC THI
                initTabs();
                initAccordion();

            });
        </script>
        @include('laptop.partials.mobile-sticky-nav-script')
        <script>
            // Hàm mở Modal bài viết
            function openArticleModal() {
                const modal = document.getElementById('articleModal');
                modal.style.display = 'flex';
                
                // Dùng setTimeout để kích hoạt hiệu ứng CSS transition mượt mà
                setTimeout(() => {
                    modal.classList.add('show');
                }, 10);
                
                // Khóa cuộn trang web bên ngoài khi modal đang mở
                document.body.style.overflow = 'hidden'; 
            }

            // Hàm đóng Modal bài viết
            function closeArticleModal() {
                const modal = document.getElementById('articleModal');
                modal.classList.remove('show');
                
                // Chờ hiệu ứng mờ xong mới tắt display
                setTimeout(() => {
                    modal.style.display = 'none';
                }, 300);
                
                // Mở lại cuộn trang web
                document.body.style.overflow = ''; 
            }

            // Bấm ra ngoài khoảng đen để đóng modal
            window.addEventListener('click', function(e) {
                const modal = document.getElementById('articleModal');
                if (e.target === modal) {
                    closeArticleModal();
                }
            });

            function copyConfigText(btn, event) {
                event.preventDefault(); 
                event.stopPropagation(); 

                let textToCopy = btn.getAttribute('data-text');

                navigator.clipboard.writeText(textToCopy).then(() => {
                    // Đổi icon sang dấu check màu xanh để báo hiệu
                    let originalHTML = btn.innerHTML;
                    btn.innerHTML = '<i class="fas fa-check" style="color: #28a745;"></i>';
                    
                    // 1.5 giây sau trả lại icon copy ban đầu
                    setTimeout(() => {
                        btn.innerHTML = originalHTML;
                    }, 1500);
                }).catch(err => {
                    console.error('Lỗi khi copy: ', err);
                    alert('Trình duyệt không hỗ trợ copy tự động, vui lòng copy thủ công!');
                });
            }
        </script>
        <script>
            function scrollToSpecs(event) {
                if (event && typeof event.preventDefault === 'function') event.preventDefault();
                let specTab = document.querySelector('.tab-btn[data-target="specs"]');
                if (specTab) specTab.click();
                let targetSection = document.getElementById('thong-so');
                if (targetSection) {
                    let isDesk = window.innerWidth >= 992;
                    let hdr = isDesk ? (document.getElementById('thDesktopHeader') || document.querySelector('.th-header')) : (document.getElementById('thMobFixedChrome') || document.querySelector('.nav-menumobiletablet') || document.querySelector('.nav-top'));
                    let hdrRect = hdr ? hdr.getBoundingClientRect() : null;
                    let headerHeight = (hdrRect && hdrRect.height > 0) ? Math.max(0, Math.ceil(hdrRect.bottom)) : (isDesk ? 108 : 64);
                    let stickyNav = document.getElementById('mobile-sticky-nav');
                    let stickyVisible = stickyNav && window.getComputedStyle(stickyNav).display !== 'none';
                    let stickyHeight = stickyVisible ? (stickyNav.offsetHeight || 42) : 0;
                    let sectionPos = Math.max(0, Math.round(targetSection.getBoundingClientRect().top + window.scrollY - (headerHeight + stickyHeight) - 14));
                    window.scrollTo({
                        top: sectionPos,
                        behavior: 'smooth'
                    });
                }
            }

            // ================================================================
            // 2. HÀM ĐẾM NGƯỢC 15 NGÀY TỰ ĐỘNG LẶP LẠI (Bắt đầu từ 00:00:00)
            // ================================================================
            document.addEventListener('DOMContentLoaded', function() {
                const countdownEl = document.getElementById('b2s-countdown-text');
                if (!countdownEl) return;

                // Chọn một ngày làm mốc cố định bắt đầu từ 00:00:00 (Ví dụ: 1/1/2024)
                // Hệ thống sẽ dựa vào mốc này để tự chia chu kỳ 15 ngày, lặp lại mãi mãi
                const anchorDate = new Date('2024-01-01T00:00:00').getTime();
                const cycleMs = 15 * 24 * 60 * 60 * 1000; // Đổi 15 ngày ra milliseconds

                function updateCountdown() {
                    const now = new Date().getTime();
                    const elapsed = Math.max(0, now - anchorDate);
                    
                    // Chia lấy dư (modulo) để biết đã trôi qua bao nhiêu ms trong chu kỳ hiện tại.
                    // Lấy tổng chu kỳ trừ đi số ms đó = Thời gian đếm ngược còn lại.
                    let remainingMs = cycleMs - (elapsed % cycleMs);

                    // Quy đổi ngược ra Ngày, Giờ, Phút, Giây
                    let d = Math.floor(remainingMs / (1000 * 60 * 60 * 24));
                    let h = Math.floor((remainingMs % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    let m = Math.floor((remainingMs % (1000 * 60 * 60)) / (1000 * 60));
                    let s = Math.floor((remainingMs % (1000 * 60)) / 1000);

                    // Render lại vào thẻ HTML
                    countdownEl.innerHTML = `Khuyến mãi kết thúc sau <strong>${d} ngày ${h} giờ ${m} phút ${s} giây</strong>`;
                }

                // Chạy ngay lần đầu tiên để tránh bị nháy chữ
                updateCountdown();
                
                // Thiết lập tự động lặp lại đếm ngược mỗi 1 giây (1000ms)
                setInterval(updateCountdown, 1000);
            });
        </script>
        <div id="imageModal" class="img-modal" style="display: none;">
            <span class="close-modal" id="closeModal">×</span>
            <img class="img-modal-content" id="modalImageSrc">
        </div>

    @stop
    @section('header')
    @php
        $description = $laptop->description ?? 'Laptop rẻ Đà Nẵng';
    @endphp
        <title>{{ ($laptop->type == 'laptop' && stripos(ltrim((string) $laptop->name), 'laptop') !== 0) ? 'Laptop ' : '' }}{{ $laptop->name }}</title>
        <meta name="description" content='{!! $laptop->description !!}' />
        <meta property="og:title" content="{{ ($laptop->type == 'laptop' && stripos(ltrim((string) $laptop->name), 'laptop') !== 0) ? 'Laptop ' : '' }}{!! $laptop->name !!}" />
        <meta property="og:description" content='{!! $laptop->description !!}' />
        <meta property="og:image" content="{{ url('/upload/' . ltrim((string) $laptop->picture, '/')) }}" />
        <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
        <meta itemprop="name" content="Thanh Hương Technology" />
        <meta itemprop="description" content='{!! $laptop->description !!}' />
        <meta itemprop="image" content= "/upload/{{ $laptop->picture }}" />
        <meta property="og:locale" content="vi_VN" />
        <meta property="og:type" content="article" />
        <!-- Og Image -->
        <meta property="og:image:secure_url" content="{{ url('/upload/' . ltrim((string) $laptop->picture, '/')) }}" />
        <meta property="og:image:type" content="image/png" />
        <meta property="og:image:width" content="1200" />
        <meta property="og:image:height" content="627" />
        <meta property="og:image:alt" content="Laptop rẻ" />
    <script type="application/ld+json">
    {
        "@context": "https://schema.org/",
        "@type": "Product",
        "name": "{{ $laptop->name }}",
        "image": [
            "https://laptopre.vn/upload/{{ $laptop->picture }}"
        ],
        "description": "{!! $laptop->header !!}",
        "sku": "{{ $config->masanpham ?? $laptop->masanpham }}",
        "brand": {
            "@type": "Brand",
            "name": "{{ $laptop->parameter->where('slug_name', 'hang-san-xuat')->count()?$laptop->parameter->where('slug_name', 'hang-san-xuat')->first()->value:'' }}"
        },
        {!! \App\Support\ProductSchema::ratingJson($laptop, $reviews ?? []) !!}
        "offers": {
            "@type": "AggregateOffer",
            "url": "{{ url()->current() }}",
            "offerCount":4,
            "lowPrice": "{{ $laptop->min_price }}",
            "highPrice": "{{ $laptop->max_price }}",
            "priceCurrency": "VND",
            "itemCondition": "https://schema.org/UsedCondition",
            "availability": "{{ \App\Support\ProductSchema::availability($laptop->status ?? 1) }}"
        }
    }
    </script>
@php
    // Khởi tạo mảng Schema với cấp đầu tiên là Trang chủ
    $breadcrumbList = [
        [
            "@type" => "ListItem",
            "position" => 1,
            "name" => "Trang chủ",
            "item" => url('/')
        ]
    ];

    $breadcrumbList[] = [
        "@type" => "ListItem",
        "position" => 2,
        "name" => "Hàng thanh lý",
        "item" => url('/hang-thanh-ly')
    ];

    $breadcrumbList[] = [
        "@type" => "ListItem",
        "position" => 3,
        "name" => $laptop->name,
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
        <link rel="preload" as="image" href="/upload/{{ $laptop->picture }}">
        <link rel="stylesheet" href="/templates/laptopre/assets/css/base.css?v={{ filemtime(public_path('templates/laptopre/assets/css/base.css')) }}">
        <link rel="stylesheet" href="/templates/laptopre/assets/css/detail-pc.css?v={{ filemtime(public_path('templates/laptopre/assets/css/detail-pc.css')) }}">
        <link rel="stylesheet" href="/templates/laptopre/assets/css/slide.css?v={{ filemtime(public_path('templates/laptopre/assets/css/slide.css')) }}">
        

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.6.0/slick.js"></script>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/magnific-popup.min.css" />
        <script src="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/jquery.magnific-popup.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/validate-js/2.0.1/validate.min.js"></script>
        
    @stop
    @section('dynamic')
        <script>
        dataLayer.push({
            'event': 'view_detail',
            'remarketing_data': {      
            'ecomm_prodid': '{{ $laptop->id }}',
            'ecomm_pagetype': 'product',
            'ecomm_totalvalue': {{ $laptop->max_price }}
            }
        });
        </script>
    @endsection
