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
    </style>
    <!-- end -->
    <div class="container dau-tien">
        <div class="row">
            <div class="col-sm-12 px-4">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-transparent mb-0">
                        <li class="breadcrumb-item"><a href="/">Trang chủ</a>
                            <!--<a href="fb://publish/?text=http://google.com">Share</a>-->
                        </li>
                        @if ($laptop->parameter->where('slug_value', 'laptop-moi')->first())
                            <li class="breadcrumb-item"><a href="{{ route('laptop.laptop.index') }}">Laptop mới</a>
                            </li>
                        @endif
                        @if ($laptop->parameter->where('slug_value', 'laptop-moi-nhap-khau')->first())
                            <li class="breadcrumb-item"><a href="{{ route('laptop.laptop.newlaptop', 'nhap-khau') }}">Laptop
                                    mới nhập khẩu</a>
                            </li>
                        @endif
                        @if ($laptop->parameter->where('slug_value', 'laptop-moi-chinh-hang')->first())
                            <li class="breadcrumb-item"><a
                                    href="{{ route('laptop.laptop.newlaptop', 'chinh-hang') }}">Laptop mới chính hãng</a>
                            </li>
                        @endif
                        @if ($laptop->parameter->where('slug_value', 'laptop-cu-re-hon-toi-70')->first())
                            <li class="breadcrumb-item"><a href="{{ route('laptop.laptop.index') }}">Laptop cũ</a>
                            </li>
                        @endif
                        @if ($laptop->parameter->where('slug_name', 'hang-san-xuat')->first())
                            <li class="breadcrumb-item"><a
                                    href="{{ route('laptop.laptop.category', $laptop->parameter->where('slug_name', 'hang-san-xuat')->first()->slug_value) }}">Laptop
                                    {{ $laptop->parameter->where('slug_name', 'hang-san-xuat')->first()->value }}</a>
                            </li>
                            @if ($laptop->parameter->where('slug_name', 'dong-may')->where('parent_id', $laptop->parameter->where('slug_name', 'hang-san-xuat'))->count())
                                <li class="breadcrumb-item"><a
                                        href="{{ route('laptop.laptop.category',$laptop->parameter->where('slug_name', 'dong-may')->where('parent_id', $laptop->parameter->where('slug_name', 'hang-san-xuat')->first()->id)->first()->slug_value) }}">Laptop
                                        {{ $laptop->parameter->where('slug_name', 'dong-may')->where('parent_id', $laptop->parameter->where('slug_name', 'hang-san-xuat')->first()->id)->first()->value }}</a>
                                </li>
                            @endif
                        @endif

                        <li class="breadcrumb-item active" aria-current="page">{{ $laptop->name }}</li>
                    </ol>
                </nav>
                <h5 class="name_product_mobile d-md-none">{{ $laptop->name }}</h5>
                <img class="d-none bk-product-image" src="https://laptopre.vn/upload/{{ $laptop->picture }}" />
            </div>
            <div class="col-lg-5 col-md-12 description-center">

                <!-- Hieu Newwwwwwwwwwwwwwwwwwwww-->
                @if ($laptop->color->first()->picture->count())

                    <div class="slider-container">
                        <div class="st-slider__promo-box">
                            <img src="/templates/laptopre/assets/images/Icon/frame-laptop-detail.png"
                                alt="" />
                            <p>Giảm <span> 5.500.000Đ</span></p>
                        </div>
                        <div class="swiper">
                            <div class="swiper-wrapper">
                                @foreach ($laptop->color->first()->picture->sortBy('position') as $key => $picture)
                                    <div class="swiper-slide">
                                        <img class="xzoom-gallery5" width="51%" style="border: none !important;"
                                            src="https://laptopre.vn/upload/{{ $picture->url }}"
                                            xpreview="https://laptopre.vn/upload/{{ $picture->url }}"
                                            title="{picture->id}" />
                                    </div>
                                @endforeach
                            </div>
                            <!-- Add Pagination -->
                            <div class="swiper-pagination"></div>
                            <!-- Add Navigation -->
                            <div class="swiper-button-prev"><span></div>
                            <div class="swiper-button-next"></div>
                        </div>
                        <!-- Swiper JS -->


                        <!-- Include plugin after Swiper -->
                        <script>
                            function myPlugin({
                                swiper,
                                extendParams,
                                on
                            }) {
                                extendParams({
                                    debugger: false,
                                });

                                on("init", () => {
                                    if (!swiper.params.debugger) return;
                                });
                                on("click", (swiper, e) => {
                                    if (!swiper.params.debugger) return;
                                });
                                on("tap", (swiper, e) => {
                                    if (!swiper.params.debugger) return;
                                });
                                on("doubleTap", (swiper, e) => {
                                    if (!swiper.params.debugger) return;
                                });
                                on("sliderMove", (swiper, e) => {
                                    if (!swiper.params.debugger) return;
                                });
                                on("slideChange", () => {
                                    if (!swiper.params.debugger) return;
                                });
                                on("slideChangeTransitionStart", () => {
                                    if (!swiper.params.debugger) return;
                                });
                                on("slideChangeTransitionEnd", () => {
                                    if (!swiper.params.debugger) return;
                                });
                                on("transitionStart", () => {
                                    if (!swiper.params.debugger) return;
                                });
                                on("transitionEnd", () => {
                                    if (!swiper.params.debugger) return;
                                });
                                on("fromEdge", () => {
                                    if (!swiper.params.debugger) return;
                                });
                                on("reachBeginning", () => {
                                    if (!swiper.params.debugger) return;
                                });
                                on("reachEnd", () => {
                                    if (!swiper.params.debugger) return;
                                });
                            }
                        </script>

                        <script>
                            // Init Swiper
                            var swiper = new Swiper(".swiper", {
                                // Install Plugin To Swiper
                                modules: [myPlugin],
                                pagination: {
                                    el: ".swiper-pagination",
                                    clickable: true,
                                },
                                navigation: {
                                    nextEl: ".swiper-button-next",
                                    prevEl: ".swiper-button-prev",
                                },
                                // Enable debugger
                                debugger: true,
                            });
                        </script>
                    </div>
                @endif
                <div class="List_feature_icon">
                    <div class="box01__tab scrolling">
                        <div id="thumb-featured-images-gallery-0" class="item itemTab active-scroll-to active"
                            data-gallery-id="featured-images-gallery" data-color-id="0" data-is-full-spec="False"
                            data-color-order-id="0" data-isfeatureimage="True">
                            <div class="item-border">
                                <i class="icondetail-noibat"></i>
                            </div>
                            <p>Hình ảnh</p>
                        </div>
                        <div id="thumb-videos-gallery-0" class="item itemTab" data-toggle="modal" data-target="#youtube">
                            <div class="item-border">
                                <i class="icondetail-video"></i>
                            </div>
                            <p>1 Video</p>
                        </div>
                        <div id="thumb-color-images-gallery-6" class="item itemTab" data-gallery-id="color-images-gallery"
                            data-color-id="6" data-is-full-spec="False" data-color-order-id="0" data-isfeatureimage="True">
                            <div class="item-border">
                                <img data-src="/templates/laptopre/assets/images/Icon/lenovo-white.jpg"
                                    alt="Xám" width="38" height="38" loading="lazy" class=" lazyloaded"
                                    src="/templates/laptopre/assets/images/Icon/lenovo-white.jpg">
                            </div>
                            <p>Xám</p>
                        </div>
                        <div id="thumb-unbox-gallery-0" class="item itemTab is-show-popup" data-gallery-id="unbox-gallery"
                            data-color-id="0" data-is-full-spec="False" data-color-order-id="0" data-isfeatureimage="True">
                            <div class="item-border">
                                <i class="icondetail-box"></i>
                            </div>
                            <p>Hình mở hộp</p>
                        </div>
                        <div id="thumb-specification-gallery-0" class="item itemTab is-show-popup" data-toggle="modal" data-target="#cauhinhchitiet">
                            <div class="item-border">
                                <i class="icondetail-thongso"></i>
                            </div>
                            <p>Thông số kỹ thuật</p>
                        </div>
                        <div id="thumb-article-gallery-0" class="item itemTab is-show-popup"
                            data-gallery-id="article-gallery" data-color-id="0" data-is-full-spec="False"
                            data-color-order-id="0" data-isfeatureimage="True">
                            <div class="item-border">
                                <i class="icondetail-danhgia"></i>
                            </div>
                            <p>Thông tin sản phẩm</p>
                        </div>
                    </div>
                </div>
                <div style="display: none" id="gallery">
                    @foreach ($laptop->color->first()->picture->sortBy('position') as $key => $picture)
                        <a href="https://laptopre.vn/upload/{{ $picture->url }}" data-lg-size="300-400"
                            data-lg-thumbnail="https://laptopre.vn/upload/{{ $picture->url }}">
                            <img width="200px" height="200px" src="https://laptopre.vn/upload/{{ $picture->url }}" />
                        </a>
                    @endforeach
                </div>

                <script>
                    var items = document.querySelectorAll('.itemTab');

                    // Duyệt qua từng phần tử và thêm sự kiện click
                    for (var i = 0; i < items.length; i++) {
                        items[i].addEventListener('click', function() {
                            // Xóa lớp "active-scroll-to active" của tất cả các phần tử
                            for (var j = 0; j < items.length; j++) {
                                items[j].classList.remove('active-scroll-to', 'active');
                            }
                            // Thêm lớp "active-scroll-to active" cho phần tử được nhấp vào
                            this.classList.add('active-scroll-to', 'active');
                        });
                    }

                    $("#thumb-featured-images-gallery-0").on("click", () => {
                        $("#gallery a:first-child > img").trigger("click");
                    });
                    lightGallery(document.getElementById("gallery"), {
                        speed: 500,
                        showZoomInOutIcons: true,
                        actualSize: false,
                        plugins: [
                            lgThumbnail,
                            lgZoom,
                            lgFullscreen,
                            lgAutoplay,
                        ],
                        download: true,
                        controls: true,
                        thumbWidth: 100,
                        thumbHeight: 100,
                    });
                </script>
                {{-- cấu hình --}}
                <div class="stroll-cauhinh gioithieu-pc">
                    <div class="cau_hinh">
                        <h6 class="lable-title">
                            @if ($laptop->color->first()->count() > 0)
                                Có {{ $laptop->color->first()->config->where('active', 1)->count() }} cấu hình
                            @endif
                        </h6>

                        <div class="myConfig">
                            @foreach ($laptop->color->first()->active_config as $key => $config)
                                @php
                                    $isFlashSale = false;
                                @endphp
                                @foreach ($laptop->flashsale as $flashsale)
                                    @php
                                        if ($flashsale->config_id == $config->id) {
                                            $isFlashSale = true;
                                        }
                                    @endphp
                                @endforeach
                                @if ($isFlashSale)
                                    <div class="cau-hinh-flash-sale cau-hinh {{ $key>4?'d-none':'' }}">
                                        <label for="main-config-{{ $config->id }}"
                                            class="check-list border-2  border-gray-100 p-3 overflow-hidden checked-flash_Sale {{ $key == 0?'border-flash_Sale':'' }} config-{{ $config->id }}"
                                            onclick="return getConfig({{ $config->id }},1)">
                                            <div class="d-flex items-start relative">
                                                <div class="flex-1">
                                                    <div class=" name mb-2">
                                                        <p>{{ $config->name }}</p>
                                                    </div>

                                                </div>
                                                <div class="price">
                                                    <div class="price_new">
                                                        {{ number_format($config->flashsale->pro_price, 0, ',', '.') }}&nbsp;₫
                                                    </div>
                                                    <div class="price_old ">
                                                        {{ number_format($config->flashsale->price, 0, ',', '.') }}&nbsp;₫ 
                                                    </div>
                                                </div>
                                            </div>
                                        </label>
                                    </div>

                                    <input title="{{ $config->flashsale->pro_price }}"
                                        {{ $key == 0 ? 'checked' : '' }} type="radio"
                                        value="{{ $config->id }}" name="config_id" class="d-none"
                                        id="main-config-{{ $config->id }}">
                                @else
                                    <div class="cau-hinh {{ $key>4?'d-none':'' }}">
                                        <label for="main-config-{{ $config->id }}"
                                            class="check-list p-3 {{ $key == 0 ? 'checked' : '' }} config-{{ $config->id }}"
                                            onclick="return getConfig({{ $config->id }},{{$isFlashSale?1:0}})">
                                            <div class="d-flex items-start relative">
                                                <div class="flex-1">
                                                    <div class=" name mb-2">
                                                        <p>{{ $config->name }}</p>
                                                    </div>

                                                </div>
                                                <div class="price">
                                                    <div class="price_new">
                                                        {{ number_format($config->price_promotion, 0, ',', '.') }}&nbsp;₫
                                                    </div>
                                                    <div class="price_old ">
                                                        {{ number_format($config->price, 0, ',', '.') }}&nbsp;₫
                                                    </div>
                                                </div>

                                            </div>
                                        </label>
                                    </div>
                                    <input title="{{ $config->price_promotion }}" {{ $key == 0 ? 'checked' : '' }}
                                        type="radio" value="{{ $config->id }}" name="config_id" class="d-none"
                                        id="main-config-{{ $config->id }}">
                                @endif
                            @endforeach
                            <div for="show-config" onclick="$(this).remove(); $('.cau-hinh').removeClass('d-none');"
                                    class="check-list p-3 view-all-config">
                                    <div class="d-flex items-start relative">
                                        <div class="flex-1">
                                            <div class="name mb-2">
                                                <p>Xem tất cả cấu hình</p>
                                            </div>
                                        </div>
                                    </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="buy_with_confidence buy_with_confidence-desktop">
                    <div class="header_buy_with_confidence">
                        <img src="flaticon/refund.png"
                            alt="" class="mr-2">
                        <span class="text-buy_with_confidence">Yên Tâm Mua Hàng</span>
                    </div>
                    <div class="body_buy_with_confidence">
                        <div style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;margin-top:10px">
                            <img src="/flaticon/relax.png" width="30px"
                                alt="" class="mr-2">
                            <span class="text-row-buy_with_confidence">Chính sách bảo hành vàng dành cho danh nghiệp</span>
                        </div>
                        <div style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;margin-top:10px">
                            <img src="/flaticon/refund.png" width="30px"
                                alt="" class="mr-2">
                            <span class="text-row-buy_with_confidence">Hoàn tiền 150% nếu giả</span>
                        </div>
                        <div style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;margin-top:10px">
                            <img src="/flaticon/verification.png" width="30px"
                                alt="" class="mr-2">
                            <span class="text-row-buy_with_confidence">Kiểm tra hàng tại nhà trước khi thanh toán</span>
                        </div>
                        <div style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;margin-top:10px">
                            <img src="/flaticon/laptop.png" alt="" class="mr-1" width="30px">
                            <span class="text-row-buy_with_confidence">Hỗ trợ thu cũ đổi mới</span>
                        </div>
                        <div style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;margin-top:10px">
                            <img src="/flaticon/return.png" width="30px"
                                alt="" class="mr-2">
                            <span class="text-row-buy_with_confidence">Đổi trả 15 ngày nếu sản phẩm bị lỗi</span>
                        </div>
                        <div style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;margin-top:10px">
                            <img src="/flaticon/authenticity.png" alt="" class="mr-1" width="30px">
                            <span class="text-row-buy_with_confidence">Sản phẩm chính hãng</span>
                        </div>
                        <div style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;margin-top:10px">
                            <img src="/flaticon/businessman.png" alt="" class="mr-1" width="30px">
                            <span class="text-row-buy_with_confidence">Đôi ngũ kĩ thuật tư vấn chuyên sâu</span>
                        </div>
                    </div>

                </div>

            </div>
            <div class="col-lg-4 col-md-12 description-center mb-3" id="body-name">
                <div class="area_promotion zero ">
                    <div class="l-pd-top" style="-webkit-box-shadow: none;padding-left:0px; display: block;">
                        <div class="name-product">
                            <h1 class="st-name bk-product-name" id="title-h1">{{ $laptop->name }}</span></h1>
                        </div>
                    </div>

                    <div class="price-online">
                        @if ($laptop->color->first()->config->where('active', 1)->first()->price_online)
                            <p id="timer">
                                Giá mua online:
                                <span>{{ number_format($laptop->color->first()->config->where('active', 1)->first()->price_online,0,',','.') }}₫</span>
                            </p>
                        @endif
                    </div>

                    <div class="l-pd-top pb-2">
                        <div class="st-rating">
                            <span class='mr-1' style="background-color: #0159a0; width: 5px; height: 100%"></span>
                            <ul class="st-rating__star">
                                @for ($i = 0; $i < round($laptop->genuineReview->avg('review')); $i++)
                                    <li><i class="fas fa-star"></i></li>
                                @endfor
                                @for ($j = 0; $j < 5 - round($laptop->genuineReview->avg('review')); $j++)
                                    <li><i class="far fa-star"></i></li>
                                @endfor
                            </ul>

                            <div class="st-rating__link">

                                <a id="re-rate" href="#danh-gia" class="re-link">{{ $laptop->genuineReview->count() }} đánh giá</a><span>

                            </div>
                            <span class="mr-1">|</span>
                            <div class="st-rating__question"><a href="#danh-gia">{{ $laptop->genuineReview->count() + 2 }} Hỏi và Đáp</a></div>
                        </div>
                        <div class="st-rating">
                            <span class='mr-1' style="background-color: #0159a0; width: 5px; height: 100%"></span>
                            <div class="sold" style="margin-right: 5px">{{ $laptop->genuineReview->count()?$laptop->genuineReview->count()+5:15 }} Đã Bán</div>
                            <div class="compare_link">
                                <a id='compare-id' class='compare_link'>
                                    <i class="fa fa-plus-circle .text-primary cursor-point"
                                        style="margin-right: 5px"></i>So Sánh
                                </a>
                            </div>
                        </div>
                    </div>
                    @if ($laptop->color->count() >= 1)
                        <div class="color-list">
                            <div class="lable-title">
                                <span style="vertical-align:top">Màu sắc:</span>
                                @foreach ($laptop->color as $key => $color)
                                    @if ($color->config->count())
                                        <span id="color-{{ $color->id }}" onclick="return getColor({{ $color->id }})"
                                            data-color="{{ $color->code }}" style="background-color:{{ $color->code }};"
                                            class="color-item color {{ $key == 0 ? 'color-active bk-product-property' : '' }} ml-2"> </span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div id="main-price">
                        @if(!$laptop->flashsale->where('config_id', $laptop->color->first()->active_config->first()->id)->first())
                        <div class="price-product-container">
                            <div class='top-price-product-container'>
                                <div class='discount-price-product'>
                                    {{ number_format($laptop->color->first()->config->where('active', 1)->first()->price_promotion,0,',','.') }}đ
                                </div>
                                <div class='main-price-product'>
                                    {{ number_format($laptop->color->first()->config->where('active', 1)->first()->price,0,',','.') }}đ
                                </div>
                                <div class='amount-is-reduced'> Tiết kiệm
                                    {{ number_format($laptop->color->first()->config->where('active', 1)->first()->price -$laptop->color->first()->config->where('active', 1)->first()->price_promotion,0,',','.') }}đ
                                </div>
                            </div>
                            <div class='bottom-price-product-container'>
                                <div class='guarantee'>Bảo hành 36 tháng</div>
                                <div class='installment'> Trả góp 0%</div>
                                <div class='vat-box'>Giá đã có VAT</div>
                            </div>
                        </div>
                        @else
                        {{--   Flas Sale --}}
                        <div class="flash-sale-container">
                            <div class="header-flash-sale">
                                <div class="header-text-left">Online Giá Rẻ Quá</div>
                                <div class="header-text-right">Kết thúc sau</div>
                            </div>
                            <div class="body-flash-sale">
                                <div class="product-price-sale bk-product-price">{{ number_format($laptop->flashsale->first()->pro_price,0,',','.') }}đ</div>
                                <div class="countdown-flase-sale">
                                    <div class="countdown_container">
                                        <div class="hour">06</div>
                                        <span class="spanCountDown">:</span>
                                        <div class="minute">32</div>
                                        <span class="spanCountDown">:</span>
                                        <div class="second">42</div>
                                    </div>
                                </div>
                            </div>
                            <div class="bottom-flash-sale">
                                <div class="product-price-left">
                                    <div class=product-not-sale>
                                        {{ number_format($laptop->flashsale->first()->price,0,',','.') }}đ
                                    </div>
                                    <div class="percent_discount">
                                        (-{{ number_format(($laptop->flashsale->first()->pro_price/$laptop->flashsale->first()->price*100),0,',','.') }}%)
                                    </div>
                                </div>
                                <div class="progress-flash-container">
                                    <div class="progress-flash-sale">
                                        <div class="deals__progress" style="width: 90%;">
                                        </div><span>Sắp bán hết</span>
                                        <img class="fire-icon" src="/templates/laptopre/assets/images/Icon/wave.png">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <script>
                            // Lấy thời gian hiện tại và thời gian kết thúc của countdown
                            const endTime = new Date("{{ date('Y-m-d h:i:s', $laptop->flashsale->where('config_id', $laptop->color->first()->active_config->first()->id)->first()->date_end) }}");
                            const now = new Date();

                            // Tính toán thời gian còn lại
                            let timeLeft = endTime - now;

                            // Cập nhật giá trị cho các phần tử HTML tương ứng
                            const hourElement = document.querySelector('.hour');
                            const minuteElement = document.querySelector('.minute');
                            const secondElement = document.querySelector('.second');

                            function updateCountdown() {
                                // Tính toán giá trị cho giờ, phút và giây
                                let hours = Math.floor(timeLeft / (1000 * 60 * 60));
                                let minutes = Math.floor((timeLeft / 1000 / 60) % 60);
                                let seconds = Math.floor((timeLeft / 1000) % 60);

                                // Cập nhật giá trị cho các phần tử HTML tương ứng
                                hourElement.textContent = hours.toString().padStart(2, '0');
                                minuteElement.textContent = minutes.toString().padStart(2, '0');
                                secondElement.textContent = seconds.toString().padStart(2, '0');

                                // Giảm thời gian còn lại đi 1 giây
                                timeLeft -= 1000;

                                // Nếu thời gian còn lại bằng 0, dừng đếm ngược
                                if (timeLeft < 0) {
                                    clearInterval(countdownInterval);
                                }
                            }

                            // Cập nhật giá trị ban đầu cho countdown
                            updateCountdown();

                            // Cập nhật giá trị cho countdown mỗi giây
                            const countdownInterval = setInterval(updateCountdown, 1000);
                        </script>
                        @endif
                    </div>
                    <div class="p-2 mt-2">
                        <p class="mb-1 status-pro">
                            <strong>Tình trạng sản phẩm: </strong>
                            @if ($laptop->status == 1)
                                <span class="bk-check-out-of-stock">Còn hàng</span>
                            @endif
                            @if ($laptop->status == 0)
                                <span class="text-danger bk-check-out-of-stock">Hết hàng</span>
                            @endif
                            @if ($laptop->status == 2)
                                <span class="text-primary bk-check-out-of-stock">Hàng sắp về</span>
                            @endif
                            @if ($laptop->status == 3)
                                <span class="text-warning bk-check-out-of-stock">Vui lòng gọi</span>
                            @endif
    
                        </p>
    
                        <div class="description-ngan" id="short-param">
                            {!! $laptop->color->first()->config->where('active', 1)->first()->short_param !!}
    
                        </div>
                    </div>
                    @if ($laptop->gift->count() > 0)
                        <div class="promotion_wrapper">
                            <b id="promotion_header"><i class="fa fa-gift" aria-hidden="true"></i> Quà tặng</b>
                            <div class="khuyenmai-info">
                                <div class="header-sale-info">
                                    <strong>Khuyến mãi trị giá 2.170.000đ</strong> <br />
                                    <span style="font-size: 15px; margin-bottom: 5px">Giá và khuyến mãi dự kiến áp dụng đến
                                        23:00 |
                                        18/06</span>
                                </div>
                                <div id="lt-promotion-pack">
                                    @foreach ($laptop->gift as $key => $gift)
                                        @php
                                            $accessoryGift = App\Model\Product::select('slug', 'picture')
                                                ->where('id', $gift->product_id)
                                                ->first();
                                        @endphp
                                        <div class="pack-detail selectOpt">
                                            <img class="thumb-accessory"
                                                src="https://laptopre.vn/upload/{{ $gift->icon }}" alt="">
                                            {{--  <span
                                                class="promotion-cirle-number">{{ $key + 1 }}</span> --}}
                                            <div class="el-promotion-pack" style="padding: 0 0 0 15px;"><span><a
                                                        href="{{ route('laptop.laptop.detail', [$accessoryGift->type ? $accessoryGift->type : 'phu-kien', $accessoryGift->slug]) }}"
                                                        class="gift_assesory">
                                                        {{ $gift->name }}</a></span>

                                            </div>

                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($laptop->promotion->count() > 0)
                        <div class="st-boxPromo">
                            <div class="title">
                                <strong> Chọn 1 trong {{ $laptop->promotion->count() }} khuyến mãi sau:</strong><br />
                                <span style="font-size: 15px; margin-bottom: 5px ; font-weight: 400">Giá và khuyến mãi dự
                                    kiến áp dụng đến 23:00
                                    |
                                    18/06</span>
                            </div>

                            <ul class="st-boxPromo__list">
                                @foreach ($laptop->promotion as $key => $promotion)
                                    <li>
                                        <div class="radio">
                                            <input type="radio" id="promotion-{{ $key + 1 }}" name="promotion"
                                                value="{{ $promotion->id }}" {{ $key == 0 ? 'checked' : '' }}>
                                            <i class="fas fa-gift" style="color: #0159a0"></i>
                                            <label for="promotion-{{ $key + 1 }}"
                                                class="d-inline">{{ $promotion->name }}</label>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>


                    @endif
                    <button type="button" class="btn btn-primary  cauhinhchitiet" data-toggle="modal"
                        data-target="#cauhinhchitiet"
                        style=" color: #007bff; background-color: #fff;  border-color: #007bff;">
                        Xem thêm cấu hình chi tiết
                    </button>
                    <div class="stroll-cauhinh gioithieu-mobile">
                        <div class="cau_hinh">
                            <h6 class="lable-title">
                                @if ($laptop->color->first()->count() > 0)
                                    Có {{ $laptop->color->first()->config->where('active', 1)->count() }} cấu hình
                                @endif
                            </h6>

                            <div class="myConfig">
                                @foreach ($laptop->color->first()->active_config as $key => $config)
                                @php
                                    $isFlashSale = false;
                                @endphp
                                @foreach ($laptop->flashsale as $flashsale)
                                    @php
                                        if ($flashsale->config_id == $config->id) {
                                            $isFlashSale = true;
                                        }
                                    @endphp
                                @endforeach
                                @if ($isFlashSale)
                                    <div class="cau-hinh-flash-sale cau-hinh {{ $key > 4?'d-none':'' }}">
                                        <label for="main-config-{{ $config->id }}"
                                            class="check-list border-2  border-gray-100 p-3 overflow-hidden checked-flash_Sale {{ $key == 0?'border-flash_Sale':'' }} config-{{ $config->id }}"
                                            onclick="return getConfig({{ $config->id }},{{$isFlashSale?1:0}})">
                                            <div class="d-flex items-start relative">
                                                <div class="flex-1">
                                                    <div class=" name mb-2">
                                                        <p>{{ $config->name }}</p>
                                                    </div>

                                                </div>
                                                <div class="price">
                                                    <div class="price_new">
                                                        {{ number_format($config->price_promotion, 0, ',', '.') }}&nbsp;₫
                                                    </div>
                                                    <div class="price_old ">
                                                        {{ number_format($config->price, 0, ',', '.') }}&nbsp;₫ 
                                                    </div>
                                                </div>
                                            </div>
                                        </label>
                                    </div>

                                    <input title="{{ $config->price_promotion }}"
                                        {{ $key == 0 ? 'checked' : '' }} type="radio"
                                        value="{{ $config->id }}" name="config_id" class="d-none"
                                        id="main-config-{{ $config->id }}">
                                @else
                                    <div class="cau-hinh {{ $key > 4?'d-none':'' }}">
                                        <label for="main-config-{{ $config->id }}"
                                            class="check-list p-3 {{ $key == 0 ? 'checked' : '' }} config-{{ $config->id }}"
                                            onclick="return getConfig({{ $config->id }},{{$isFlashSale?1:0}})">
                                            <div class="d-flex items-start relative">
                                                <div class="flex-1">
                                                    <div class=" name mb-2">
                                                        <p>{{ $config->name }}</p>
                                                    </div>

                                                </div>
                                                <div class="price">
                                                    <div class="price_new">
                                                        {{ number_format($config->price_promotion, 0, ',', '.') }}&nbsp;₫
                                                    </div>
                                                    <div class="price_old ">
                                                        {{ number_format($config->price, 0, ',', '.') }}&nbsp;₫
                                                    </div>
                                                </div>

                                            </div>
                                        </label>
                                    </div>
                                    <input title="{{ $config->price_promotion }}" {{ $key == 0 ? 'checked' : '' }}
                                        type="radio" value="{{ $config->id }}" name="config_id" class="d-none"
                                        id="main-config-{{ $config->id }}">
                                @endif
                            @endforeach
                            <div for="show-config" onclick="$(this).remove(); $('.cau-hinh').removeClass('d-none');"
                                    class="check-list p-3 view-all-config">
                                    <div class="d-flex items-start relative">
                                        <div class="flex-1">
                                            <div class="name mb-2">
                                                <p>Xem tất cả cấu hình</p>
                                            </div>
                                        </div>
                                    </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="buy_with_confidence buy_with_confidence-mobile">
                        <div class="header_buy_with_confidence">
                        <img src="flaticon/refund.png"
                            alt="" class="mr-2">
                        <span class="text-buy_with_confidence">Yên Tâm Mua Hàng</span>
                    </div>
                    <div class="body_buy_with_confidence">
                        <div style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;margin-top:10px">
                            <img src="/flaticon/relax.png" width="30px"
                                alt="" class="mr-2">
                            <span class="text-row-buy_with_confidence">Chính sách bảo hành vàng dành cho danh nghiệp</span>
                        </div>
                        <div style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;margin-top:10px">
                            <img src="/flaticon/refund.png" width="30px"
                                alt="" class="mr-2">
                            <span class="text-row-buy_with_confidence">Hoàn tiền 150% nếu giả</span>
                        </div>
                        <div style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;margin-top:10px">
                            <img src="/flaticon/verification.png" width="30px"
                                alt="" class="mr-2">
                            <span class="text-row-buy_with_confidence">Kiểm tra hàng tại nhà trước khi thanh toán</span>
                        </div>
                        <div style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;margin-top:10px">
                            <img src="/flaticon/laptop.png" alt="" class="mr-1" width="30px">
                            <span class="text-row-buy_with_confidence">Hỗ trợ thu cũ đổi mới</span>
                        </div>
                        <div style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;margin-top:10px">
                            <img src="/flaticon/return.png" width="30px"
                                alt="" class="mr-2">
                            <span class="text-row-buy_with_confidence">Đổi trả 15 ngày nếu sản phẩm bị lỗi</span>
                        </div>
                        <div style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;margin-top:10px">
                            <img src="/flaticon/authenticity.png" alt="" class="mr-1" width="30px">
                            <span class="text-row-buy_with_confidence">Sản phẩm chính hãng</span>
                        </div>
                        <div style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;margin-top:10px">
                            <img src="/flaticon/businessman.png" alt="" class="mr-1" width="30px">
                            <span class="text-row-buy_with_confidence">Đôi ngũ kĩ thuật tư vấn chuyên sâu</span>
                        </div>
                    </div>

                    </div>


                    <div class="area_promotion zero mb-3 extra_offer-mobile">
                        <div>
                            <p class="title-promotion"><b><i class="fas fa-handshake"></i> <b>9</b> ưu đãi thêm</b></br>
                                <span style="font-weight: normal;font-size: 12px;">Dự kiến áp dụng đến 23:00 | 30/06</span>
                            </p>
                            
                            <ul class="promoadd__list">
                                <li class="" data-tovalue="990" data-promotion="1638127">
                                    <img src="/flaticon/mouse.png" alt="" class="mr-1">
    
                                    <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua Chuột Gaming Asus TUF M3 Đen với giá 10,000đ</span>
                                </li>
                                <li class="" data-tovalue="96" data-promotion="1637526">
                                    <img src="/flaticon/speaker.png" alt="" class="mr-1">
                                    <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua Loa vi tính Microlab B26 giảm 20% (Không áp dụng khuyến mãi khác)</span>
                                </li>
                                <li class="" data-tovalue="96" data-promotion="1617508">
                                    <img src="/flaticon/smartphone.png" alt="" class="mr-1">
                                    <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua MDMH giảm 10% (Không áp dụng khuyến mãi khác)</span>
                                </li>
                                <li class="" data-tovalue="96" data-promotion="1617493">
                                    <img src="/flaticon/backpack.png" alt="" class="mr-1">
                                    <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua Balo/Túi chống sốc/Đế laptop/miếng lót chuột giảm đến 40% (Không áp dụng khuyến
                                        mãi khác)</span>
                                </li>
                                <li class="" data-tovalue="80" data-promotion="1580522">
                                    <img src="/flaticon/smart-watch.png" alt="" class="mr-1">
                                    <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua đồng hồ thời trang giảm 40% (không áp dụng khuyến mãi khác)</span>
                                </li>
                                <li class="hide" data-tovalue="10" data-promotion="1633752">
                                    <img src="/flaticon/water.png" alt="" class="mr-1">
                                    <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua Máy lọc nước giảm đến 3,000,000đ (không áp dụng khuyến mãi khác).<br /><a
                                            href="https://www.laptopre.vn/khuyen-mai/mua-tivi-tu-lanh-may-lanh-may-giat-giam-2-trieu-mu-1321896"
                                            target="_blank">(click xem chi tiết)</a></span>
                                </li>
                                <li class="hide" data-tovalue="10" data-promotion="1632955">
                                    <img src="/flaticon/air-purifier.png" alt="" class="mr-1">
                                    <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua Quạt điều hòa giảm đến 55% (không áp dụng khuyến mãi khác).<br /><a
                                            href="https://www.laptopre.vn/khuyen-mai/quat-dieu-hoa-giam-den-55-khi-mua-kem-dien-tu-1522146"
                                            target="_blank">(click xem chi tiết)</a></span>
                                </li>
                                <li class="hide" data-tovalue="10" data-promotion="1624302">
                                    <img src="/flaticon/kitchen.png" alt="" class="mr-1">
                                    <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua Bếp điện từ đôi, Hút mùi giảm sốc đến 40% (không áp dụng khuyến mãi khác). <br /><a
                                            href="https://www.laptopre.vn/khuyen-mai/bep-tu-giam-den-4-trieu-khi-mua-kem-san-pham-dien-1425097"
                                            target="_blank">(click xem chi tiết)</a></span>
                                </li>
    
                            </ul>
    
                            <a href="javascript:void(0)"
                                onclick="$(this).remove(); $('.promoadd__list li').removeClass('hide');"
                                class="promoadd-more">Xem thêm 6 ưu đãi khác</a>
                        </div>
                    </div>


                    <div class="area_promotion zero mb-3 gioithieu-mobile loi-ich">
                        <p class="title-promotion"><b><i class="fas fa-handshake"></i> LỢI ÍCH, BẢO HÀNH, DỊCH VỤ </b>
                        </p>
                        <ul class="list-unstyled">
                            @if ($laptop->p_title1)
                                <li><span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;"><i
                                            class="fas fa-hand-point-right"></i>{{ $laptop->p_title1 }}</span>
                                    <a data-toggle="modal" data-target="#ques{{ $laptop->id + 1 }}"
                                        style="color: #007BFF;font-size: 14px;font-weight: 500;cursor: pointer;">Xem chi
                                        tiết</a>
                                </li>
                            @endif
                            @if ($laptop->p_title2)
                                <li><span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;"><i
                                            class="fas fa-hand-point-right"></i>{{ $laptop->p_title2 }}</span>
                                    <a data-toggle="modal" data-target="#ques{{ $laptop->id + 2 }}"
                                        style="color: #007BFF;font-size: 14px;font-weight: 500;cursor: pointer;">Xem chi
                                        tiết</a>
                                </li>
                            @endif
                            @if ($laptop->p_title3)
                                <li><span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;"><i
                                            class="fas fa-hand-point-right"></i>{{ $laptop->p_title3 }}</span>
                                    <a data-toggle="modal" data-target="#ques{{ $laptop->id + 3 }}"
                                        style="color: #007BFF;font-size: 14px;font-weight: 500;cursor: pointer;">Xem chi
                                        tiết</a>
                                </li>
                            @endif
                            @if ($laptop->p_title4)
                                <li><span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;"><i
                                            class="fas fa-hand-point-right"></i>{{ $laptop->p_title4 }}</span>
                                    <a data-toggle="modal" data-target="#ques{{ $laptop->id + 4 }}"
                                        style="color: #007BFF;font-size: 14px;font-weight: 500;cursor: pointer;">Xem chi
                                        tiết</a>
                                </li>
                            @endif
                            @foreach ($laptop->policies as $key => $item)
                                <li><span
                                        style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">{!! $item->font_awesome !!}{{ $item->question }}</span>
                                    <a data-toggle="modal" data-target="#ques{{ $key }}"
                                        style="color: #007BFF;font-size: 14px;font-weight: 500;cursor: pointer;">Xem chi
                                        tiết</a>
                                </li>
                            @endforeach
                            <!--<a class="see-more-scroll" href="{{ route('cau-hoi-thuong-gap.index') }}"-->
                            <!--    style=" float: right;  display: block;padding-top: 5px;font-size: 15px;position: relative;width: 27%;right: 0;">Xem-->
                            <!--    tất-->
                            <!--    cả</a>-->
                        </ul>
                        <a class=" xem-them-loi-ich">
                            Xem thêm
                        </a>
                        <a class=" xem-them-loi-ich thu-gon">
                            Thu gọn
                        </a>
                    </div>
                    @if ($laptop->status == 1)
                        <div class="st-pd-btn {{ $laptop->promotion->count() == 0 ? 'mt-2' : '' }}" id="laptop-cart">
                            <div class="btn btn-primary btn-full mb-2"
                                onClick="onSubmitCart({{ $laptop->color->first()->config->where('active', 1)->first()->id }})">
                                <div><strong>MUA NGAY</strong></div>
                                <p>Giao hàng trong 1 giờ hoặc nhận tại shop</p>
                            </div>

                            <div class="btn btn-info btn-xl btn--half" id="wp-installment">

                                <div
                                    onclick="window.location.href='{{ route('laptop.installment.index', [$laptop->slug,$laptop->color->first()->config->where('active', 1)->first()->id]) }}'">
                                    <strong>TRẢ GÓP 0%</strong>
                                </div>
                                <p>Duyệt nhanh qua điện thoại</p>
                            </div>
                            <!--<div class="btn btn-info btn-xl btn--half">-->
                            <!--    <div><strong>TRẢ GÓP QUA THẺ</strong></div>-->
                            <!--    <p>Visa, Master Card, JCB</p>-->
                            <!--</div>-->

                            <div class='bk-btn btn--half'></div>
                        </div>
                    @else
                        <div class="st-pd-btn {{ $laptop->promotion->count() == 0 ? 'mt-2' : '' }}">
                            <button class="btn btn-primary btn-full mb-2"
                                onclick='window.location="tel:{{ $laptop->telephone ? $laptop->telephone->phone : App\Model\Telephone::first()->phone }}"'>
                                <div><strong>Liên hệ</strong></div>
                                <p>Đặt hàng ngay sau khi có hàng</p>
                            </button>
                        </div>
                    @endif

                    <div class="lienhe-cus">
                        <input type="hidden" value="1" class="bk-product-qty">
                        <p>Gặp ngay nhân viên <br> <span>Tư vấn sản phẩm này</span> </p>
                        <a class="btn-custom btn-zalo" target="_blank"
                            href="https://zalo.me/{{ $laptop->telephone ? $laptop->telephone->zalo : App\Model\Telephone::first()->zalo }}">Zalo</a>
                        <a class="btn-custom btn-phone"
                            href="tel:{{ $laptop->telephone ? $laptop->telephone->phone : App\Model\Telephone::first()->phone }}">Số
                            điện thoại</a>
                        <a class="btn-custom btn-face" target="_blank"
                            href="{{ $laptop->telephone ? $laptop->telephone->facebook : App\Model\Telephone::first()->facebook }}">Facebook</a>
                    </div>

                </div>
                <!-- Kết thúc nút mua hàng + chi tiết quà đi kèm -->
            </div>
            <div class="sticky_detail">
                <div class="container">
                    <div class="row">
                        <div class="col-lg-4">
                            <div class="sticky_detail__hotline"><span>Tư vấn cho sản phẩm này</span> <a
                                    href="tel:{{ $laptop->telephone ? $laptop->telephone->phone : App\Model\Telephone::first()->phone }}"><strong>{{ $laptop->telephone ? $laptop->telephone->phone : App\Model\Telephone::first()->phone }}</strong></a>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="l-pd-top" style="-webkit-box-shadow: none;">
                                <div class="name-product">
                                    <h1 class="st-name">{{ $laptop->name }}</span></h1>
                                </div>
                            </div>
                            <div class="area_price notapply priceConfig">
                                <strong
                                    class="main-price">{{ number_format($laptop->color->first()->config->where('active', 1)->first()->price_promotion,0,',','.') }}₫</strong>
                                <span
                                    class="hisprice">{{ number_format($laptop->color->first()->config->where('active', 1)->first()->price,0,',','.') }}₫</span>
                            </div>
                        </div>
                        <div class="col-lg-4 mt-2">
                            <div class="st-pd-btn {{ $laptop->promotion->count() == 0 ? 'mt-2' : '' }}" id="btn-add-pro">
                                @if ($laptop->status == 1)
                                    <div class="btn btn-primary  btn-full mb-2"
                                        onClick="onSubmitCart({{ $laptop->color->first()->config->where('active', 1)->first()->id }})">
                                        <div><strong><i class="fas fa-shopping-cart"></i> MUA NGAY</strong></div>
                                        <p>Giao hàng trong 1 giờ hoặc nhận tại shop</p>
                                    </div>
                                @else
                                    <button class="btn btn-primary btn-full mb-2"
                                        onclick='window.location="tel:{{ $laptop->telephone ? $laptop->telephone->phone : App\Model\Telephone::first()->phone }}"'>
                                        <div><strong><i class="fas fa-shopping-cart"></i> Liên hệ</strong></div>
                                        <p>Đặt hàng ngay sau khi có hàng</p>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Cấu hình máy tính -->


        </div>
            <div class="col-lg-3  col-md-12 ">

                <div class="area_promotion zero mb-3 gioithieu-pc">
                    <div>
                        <p class="title-promotion"><b><i class="fas fa-handshake"></i> <b>9</b> ưu đãi thêm</b></br>
                            <span style="font-weight: normal;font-size: 12px;">Dự kiến áp dụng đến 23:00 | 30/06</span>
                        </p>
                        
                        <ul class="promoadd__list">
                            <li class="" data-tovalue="990" data-promotion="1638127">
                                <img src="/flaticon/mouse.png" alt="" class="mr-1">

                                <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua Chuột Gaming Asus TUF M3 Đen với giá 10,000đ</span>
                            </li>
                            <li class="" data-tovalue="96" data-promotion="1637526">
                                <img src="/flaticon/speaker.png" alt="" class="mr-1">
                                <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua Loa vi tính Microlab B26 giảm 20% (Không áp dụng khuyến mãi khác)</span>
                            </li>
                            <li class="" data-tovalue="96" data-promotion="1617508">
                                <img src="/flaticon/smartphone.png" alt="" class="mr-1">
                                <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua MDMH giảm 10% (Không áp dụng khuyến mãi khác)</span>
                            </li>
                            <li class="" data-tovalue="96" data-promotion="1617493">
                                <img src="/flaticon/backpack.png" alt="" class="mr-1">
                                <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua Balo/Túi chống sốc/Đế laptop/miếng lót chuột giảm đến 40% (Không áp dụng khuyến
                                    mãi khác)</span>
                            </li>
                            <li class="" data-tovalue="80" data-promotion="1580522">
                                <img src="/flaticon/smart-watch.png" alt="" class="mr-1">
                                <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua đồng hồ thời trang giảm 40% (không áp dụng khuyến mãi khác)</span>
                            </li>
                            <li class="hide" data-tovalue="10" data-promotion="1633752">
                                <img src="/flaticon/water.png" alt="" class="mr-1">
                                <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua Máy lọc nước giảm đến 3,000,000đ (không áp dụng khuyến mãi khác).<br /><a
                                        href="https://www.laptopre.vn/khuyen-mai/mua-tivi-tu-lanh-may-lanh-may-giat-giam-2-trieu-mu-1321896"
                                        target="_blank">(click xem chi tiết)</a></span>
                            </li>
                            <li class="hide" data-tovalue="10" data-promotion="1632955">
                                <img src="/flaticon/air-purifier.png" alt="" class="mr-1">
                                <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua Quạt điều hòa giảm đến 55% (không áp dụng khuyến mãi khác).<br /><a
                                        href="https://www.laptopre.vn/khuyen-mai/quat-dieu-hoa-giam-den-55-khi-mua-kem-dien-tu-1522146"
                                        target="_blank">(click xem chi tiết)</a></span>
                            </li>
                            <li class="hide" data-tovalue="10" data-promotion="1624302">
                                <img src="/flaticon/kitchen.png" alt="" class="mr-1">
                                <span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">Mua Bếp điện từ đôi, Hút mùi giảm sốc đến 40% (không áp dụng khuyến mãi khác). <br /><a
                                        href="https://www.laptopre.vn/khuyen-mai/bep-tu-giam-den-4-trieu-khi-mua-kem-san-pham-dien-1425097"
                                        target="_blank">(click xem chi tiết)</a></span>
                            </li>

                        </ul>

                        <a href="javascript:void(0)"
                            onclick="$(this).remove(); $('.promoadd__list li').removeClass('hide');"
                            class="promoadd-more">Xem thêm 6 ưu đãi khác</a>
                    </div>
                </div>

                <div class="area_promotion zero mb-3 gioithieu-pc">
                    <p class="title-promotion"><b><i class="fas fa-handshake"></i> LỢI ÍCH, BẢO HÀNH, DỊCH VỤ </b>
                    </p>
                    <ul class="list-unstyled">
                        @if ($laptop->p_title1)
                            <li><span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;"><i
                                        class="fas fa-hand-point-right"></i>{{ $laptop->p_title1 }}</span>
                                <a data-toggle="modal" data-target="#ques{{ $laptop->id + 1 }}"
                                    style="color: #007BFF;font-size: 14px;font-weight: 500;cursor: pointer;">Xem chi
                                    tiết</a>
                            </li>
                        @endif
                        @if ($laptop->p_title2)
                            <li><span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;"><i
                                        class="fas fa-hand-point-right"></i>{{ $laptop->p_title2 }}</span>
                                <a data-toggle="modal" data-target="#ques{{ $laptop->id + 2 }}"
                                    style="color: #007BFF;font-size: 14px;font-weight: 500;cursor: pointer;">Xem chi
                                    tiết</a>
                            </li>
                        @endif
                        @if ($laptop->p_title3)
                            <li><span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;"><i
                                        class="fas fa-hand-point-right"></i>{{ $laptop->p_title3 }}</span>
                                <a data-toggle="modal" data-target="#ques{{ $laptop->id + 3 }}"
                                    style="color: #007BFF;font-size: 14px;font-weight: 500;cursor: pointer;">Xem chi
                                    tiết</a>
                            </li>
                        @endif
                        @if ($laptop->p_title4)
                            <li><span style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;"><i
                                        class="fas fa-hand-point-right"></i>{{ $laptop->p_title4 }}</span>
                                <a data-toggle="modal" data-target="#ques{{ $laptop->id + 4 }}"
                                    style="color: #007BFF;font-size: 14px;font-weight: 500;cursor: pointer;">Xem chi
                                    tiết</a>
                            </li>
                        @endif
                        @foreach ($laptop->policies as $key => $item)
                            <li><span
                                    style="color: #000;font-weight: 500;font-size: 14px;margin-right: 5px;">{!! $item->font_awesome !!}{{ $item->question }}</span>
                                <a data-toggle="modal" data-target="#ques{{ $key }}"
                                    style="color: #007BFF;font-size: 14px;font-weight: 500;cursor: pointer;">Xem chi
                                    tiết</a>
                            </li>
                        @endforeach
                        <!--<a class="see-more-scroll" href="{{ route('cau-hoi-thuong-gap.index') }}"-->
                        <!--    style=" float: right;  display: block;padding-top: 5px;font-size: 15px;position: relative;width: 27%;right: 0;">Xem-->
                        <!--    tất-->
                        <!--    cả</a>-->
                    </ul>
                </div>

                {{-- model answer --}}
                @if ($laptop->youtube)
                    <div class="modal fade" id="youtube" tabindex="-1" role="dialog"
                        aria-labelledby="exampleModalLongTitle" aria-hidden="true">
                        <div class="modal-dialog modal-answer" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="exampleModalLongTitle">Video về sản phẩm {{ $laptop->name }}</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times; <span class="close-css">Đóng</span></span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    {!! $laptop->youtube !!}
                                </div>
                                <div class="modal-footer mx-auto">
                                    <button type="button" class="btn btn-secondary mx-auto"
                                        data-dismiss="modal">Đóng</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
                @if ($laptop->p_title1)
                    <div class="modal fade" id="ques{{ $laptop->id + 1 }}" tabindex="-1" role="dialog"
                        aria-labelledby="exampleModalLongTitle" aria-hidden="true">
                        <div class="modal-dialog modal-answer" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="exampleModalLongTitle">{{ $laptop->p_title1 }}</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times; <span class="close-css">Đóng</span></span>

                                    </button>
                                </div>
                                <div class="modal-body">
                                    {!! $laptop->p_description1 !!}
                                </div>
                                <div class="modal-footer mx-auto">
                                    <button type="button" class="btn btn-secondary mx-auto"
                                        data-dismiss="modal">Đóng</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
                @if ($laptop->p_title2)
                    <div class="modal fade" id="ques{{ $laptop->id + 2 }}" tabindex="-1" role="dialog"
                        aria-labelledby="exampleModalLongTitle" aria-hidden="true">
                        <div class="modal-dialog modal-answer" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="exampleModalLongTitle">{{ $laptop->p_title2 }}</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times; <span class="close-css">Đóng</span></span>

                                    </button>
                                </div>
                                <div class="modal-body">
                                    {!! $laptop->p_description2 !!}
                                </div>
                                <div class="modal-footer mx-auto">
                                    <button type="button" class="btn btn-secondary mx-auto"
                                        data-dismiss="modal">Đóng</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
                @if ($laptop->p_title3)
                    <div class="modal fade" id="ques{{ $laptop->id + 3 }}" tabindex="-1" role="dialog"
                        aria-labelledby="exampleModalLongTitle" aria-hidden="true">
                        <div class="modal-dialog modal-answer" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="exampleModalLongTitle">{{ $laptop->p_title3 }}</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times; <span class="close-css">Đóng</span></span>

                                    </button>
                                </div>
                                <div class="modal-body">
                                    {!! $laptop->p_description3 !!}
                                </div>
                                <div class="modal-footer mx-auto">
                                    <button type="button" class="btn btn-secondary mx-auto"
                                        data-dismiss="modal">Đóng</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
                @if ($laptop->p_title4)
                    <div class="modal fade" id="ques{{ $laptop->id + 4 }}" tabindex="-1" role="dialog"
                        aria-labelledby="exampleModalLongTitle" aria-hidden="true">
                        <div class="modal-dialog modal-answer" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="exampleModalLongTitle">{{ $laptop->p_title4 }}</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">

                                        <span aria-hidden="true">&times; <span class="close-css">Đóng</span></span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    {!! $laptop->p_description4 !!}
                                </div>
                                <div class="modal-footer mx-auto">
                                    <button type="button" class="btn btn-secondary mx-auto"
                                        data-dismiss="modal">Đóng</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
                @foreach ($laptop->policies as $key => $item)
                    <div class="modal fade" id="ques{{ $key }}" tabindex="-1" role="dialog"
                        aria-labelledby="exampleModalLongTitle" aria-hidden="true">
                        <div class="modal-dialog modal-answer" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="exampleModalLongTitle">{{ $item->question }}</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times; <span class="close-css">Đóng</span></span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    {!! $item->answer !!}
                                </div>
                                <div class="modal-footer mx-auto">
                                    <button type="button" class="btn btn-secondary mx-auto"
                                        data-dismiss="modal">Đóng</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
                {{-- end answer --}}

                <div class="area_promotion zero mb-3">
                    <p class="title-promotion"><b><i class="fas fa-shipping-fast"></i> Vận chuyển - Giao hàng</b></p>
                    <div class="cam_ket"><a class="item"><img
                                src="https://frontend.tikicdn.com/_desktop-next/static/img/icons/compensation.svg"
                                alt=""><span>Hoàn tiền 150% nếu giả</span></a>
                        <a class="item"><img
                                src="https://frontend.tikicdn.com/_desktop-next/static/img/pdp_revamp_v2/guarantee.svg"
                                alt=""><span>Kiểm tra hàng tại nhà trước khi thanh toán</span>
                        </a>
                        <a class="item"><img
                                src="https://frontend.tikicdn.com/_desktop-next/static/img/icons/refund.svg"
                                alt=""><span>Đổi trả 7 ngày nếu sản phẩm bị lỗi</span>
                        </a>

                    </div>

                </div>
            </div>
            <!-- Kết thúc lựa chọn cấu hình -->
    </div>
    </div>
    @if ($laptop->products->count())
        <div class="container">
            <div class="row ">
                <div class="col-lg-12 ">
                    <div class="packer-products">
                        <div class="ty-subheader"><span>Giảm 10% khi mua kèm phụ kiện</span></div>
                        <div class="product-root">
                            <div class="item">
                                <img src="https://laptopre.vn/upload/{{ $laptop->picture }}" alt="1">
                            </div>
                            <div class="name">{{ $laptop->name }}</div>
                            {{-- <span class="ty-price-num">16.300.000 ₫</span> --}}
                        </div>
                        <div class="product-plus"><i class="fa fa-plus"></i></div>
                        <div class="product-list">
                            @foreach ($laptop->products as $prod)
                                <div class="content_package">
                                    <div class="content-left">
                                        <input
                                            title="{{ $prod->color->first()->config->where('active', 1)->first()->price_promotion }}"
                                            class="form-check-input checkmark" name="prod[]" type="checkbox"
                                            value="{{ $prod->color->first()->config->where('active', 1)->first()->id }}"
                                            id="defaultCheck{{ $prod->color->first()->config->where('active', 1)->first()->id }}"
                                            onclick="return getPrice({{ $prod->color->first()->config->where('active', 1)->first()->price_promotion }})">
                                        <span class="d-none"
                                            id="price-{{ $prod->id }}">{{ $prod->color->first()->config->where('active', 1)->first()->price_promotion }}</span>
                                        <label class="form-check-label ___checkbox"
                                            for="defaultCheck{{ $prod->color->first()->config->where('active', 1)->first()->id }}">
                                        </label>
                                    </div>
                                    <div class="content-center">
                                        <div class="cm-reload">
                                            <a target="_blank" href="/{{ $prod->type . '/' . $prod->slug }}">
                                                <div class="ty-product-img">
                                                    <img src="https://laptopre.vn/upload/{{ $prod->picture }}">
                                                </div>
                                            </a>
                                        </div>
                                    </div>
                                    <div class="content-right">
                                        <div><a target="_blank"
                                                href="/{{ $prod->type . '/' . $prod->slug }}">{{ $prod->name }}</a>
                                        </div>
                                        <div>
                                            <strong>{{ number_format($prod->color->first()->config->where('active', 1)->first()->price_promotion,0,',','.') }}
                                                ₫</strong>
                                            <span
                                                class="ty-list-price">{{ number_format($prod->color->first()->config->where('active', 1)->first()->price,0,',','.') }}
                                                ₫</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="total-root">
                            <div class="ty-control-group" id="price_new">
                                <p class="ty-control-group__item">
                                    <b>Tổng: </b>
                                <div class="price_config">
                                    <span class="ty-price-num"
                                        id="price_combo">{{ number_format($laptop->color->first()->config->where('active', 1)->first()->price_promotion) }}
                                        ₫</span>
                                </div>
                                </p>
                                <p></p>
                            </div>
                            @if ($laptop->status == 1)
                                <button id="buyProduct"
                                    onClick="onSubmitCart({{ $laptop->color->first()->config->where('active', 1)->first()->id }})"
                                    type="submit"><i class="fa fa-cart-plus"></i> Đặt Hàng</button>
                            @else
                                <button
                                    onclick='window.location="tel:{{ $laptop->telephone ? $laptop->telephone->phone : App\Model\Telephone::first()->phone }}"'><i
                                        class="fa fa-cart-plus"></i> Liên hệ</button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <div class="container">
        <div class="row">
            <div class="col-sm-5 col-lg-4 ticky-product gioithieu-mobile">
                <div class="card re-card st-card st-card--article js--st-card--article expand">
                    <!-- Thông số kĩ thuật máy -->
                    <div class="tableparameter">
                        <h2>Thông số kỹ thuật</h2>
                        <div class="short-parameter long-param">
                            {!! $laptop->color->first()->config->where('active', 1)->first()->long_param !!}
                        </div>
                        <button type="button" class="btn btn-primary cauhinhchitiet" data-toggle="modal"
                            data-target="#cauhinhchitiet">
                            Xem cấu hình chi tiết
                        </button>
                    </div>
                    <!-- Kết thúc thông số kĩ thật -->
                </div>
            </div>
            <div class="col-sm-7 col-lg-8">
                <!-- Mô tả sản phẩm -->
                <div class="card re-card st-card st-card--article js--st-card--article expand ">

                    <div class="card-danhgia">
                        <div class="st-pd-content" id="description">
                            {!! $laptop->color->first()->config->where('active', 1)->first()->description !!}
                        </div>

                    </div>
                    <div class="st-button-overlay" style="display: none;"><span
                            class="button-overlay js--button-overlay">Đọc thêm<span class="carret"></span></span>
                    </div>
                </div>
                <!-- kết thúc mô tả -->
            </div>
            <div class="col-sm-4 ticky-product gioithieu-pc">
                <div class="card re-card st-card st-card--article js--st-card--article expand">
                    <!-- Thông số kĩ thuật máy -->
                    <div class="tableparameter">
                        <h2>Thông số kỹ thuật</h2>
                        <div class="short-parameter long-param">
                            {!! $laptop->color->first()->config->where('active', 1)->first()->long_param !!}
                        </div>
                        <button type="button" class="btn btn-primary cauhinhchitiet" data-toggle="modal"
                            data-target="#cauhinhchitiet">
                            Xem cấu hình chi tiết
                        </button>
                    </div>
                    <!-- Kết thúc thông số kĩ thật -->
                </div>
            </div>
        </div>
    </div>

    <div class="container pt-2">
        <div class="row">
            <!-- Hàng cùng sản phẩm  -->
            <div class="col-sm-12 pb-3">
                <div id="myCarousel4" class="carousel slide" data-ride="carousel" data-interval="0">
                    <div class="carousel-inner">
                        <div class="card-header">
                            <div class="cdt-head">
                                <h1 class="cdt-head__titlenhucau">Các laptop cùng dòng</h1>
                            </div>
                        </div>
                        <div class="carousel-item active">
                            <div class="row">
                                @foreach ($sameLaptops as $product)
                                    @php
                                        $price = $product->color
                                            ->first()
                                            ->config->where('active', 1)
                                            ->first()->price;
                                        $pro_price = $product->color
                                            ->first()
                                            ->config->where('active', 1)
                                            ->first()->price_promotion;
                                        $countConfig = 0;
                                    @endphp
                                    @foreach ($product->color as $colorItem)
                                        @if ($colorItem->active == 1)
                                            @foreach ($colorItem->config as $configItem)
                                                @php
                                                    $countConfig++;
                                                @endphp
                                            @endforeach
                                        @endif
                                    @endforeach
                                    <div class="col-6 col-xs-6 col-sm-6 col-md-6 col-lg-3">
                                        <div class="cdt-product banchay prd-lap"
                                            onclick="window.location.href='{{ route('laptop.laptop.detail', [$product->type, $product->slug]) }}'">

                                            <div class="cdt-product__img">
                                                <a
                                                    href="{{ route('laptop.laptop.detail', [$product->type, $product->slug]) }}">
                                                    <img src="https://laptopre.vn/upload/{{ $product->picture }}"
                                                        alt=" " title=" " height="215">
                                                </a>
                                                <div class="cdt-product__label">
                                                    @if ($product->event)
                                                        <span class="badge badge-danger">{{ $product->event }}</span>
                                                    @endif
                                                    <span class="badge badge-warning">Trả góp
                                                        0%</span><span class="badge badge-primary">Giảm
                                                        {{ number_format($price - $pro_price, 0, ',', '.') }}đ</span>
                                                </div>
                                            </div>
                                            <div class="cdt-product__info ">
                                                <!--<div class="cdt-product__label"><span class="badge badge-warning">Trả góp-->
                                                <!--        0%</span><span class="badge badge-primary">Giảm-->
                                                <!--        {{ number_format($price - $pro_price, 0, ',', '.') }}</span>-->
                                                <!--</div>-->
                                                <h3><a href="{{ route('laptop.laptop.detail', [$product->type, $product->slug]) }}"
                                                        title="{{ $product->name }}"
                                                        class="cdt-product__name">{{ $product->name }}</a></h3>
                                                <div class="props wp-num-config">
                                                    <span class="num-config">{{ $countConfig }}</span>cấu hình
                                                    tùy chọn
                                                    @if ($product->config_public_1)
                                                        <br>
                                                        <span class="dotted">{{ $product->config_public_1 }}</span>
                                                    @endif
                                                    @if ($product->config_public_2)
                                                        <span class="dotted">{{ $product->config_public_2 }}</span>
                                                    @endif
                                                    @if ($product->config_public_3)
                                                        <span class="dotted">{{ $product->config_public_3 }}</span>
                                                    @endif
                                                    @if ($product->config_public_4)
                                                        <span class="dotted">{{ $product->config_public_4 }}</span>
                                                    @endif
                                                    @if ($product->config_public_5)
                                                        <span class="dotted">{{ $product->config_public_5 }}</span>
                                                    @endif
                                                </div>

                                                <div class="price">
                                                    <strong>{{ number_format($pro_price, 0, ',', '.') }}₫</strong>
                                                    <span>{{ number_format($price, 0, ',', '.') }}₫</span>
                                                </div>
                                                <div id="plistppromotion34658" class="cdt-product__text-promo">
                                                    <p><strong>Thêm: {{ $product->gift->count() }} quà tặng và
                                                            {{ $product->promotion->count() }} khuyến mãi</strong></p>
                                                    @if ($product->promo)
                                                        <p><strong>{{ $product->promo }}</strong></p>
                                                    @endif
                                                </div>
                                                <div class="p-action">
                                                    @if ($product->status == '0')
                                                        <span class="p-qty-hethang"> Hết hàng </span>
                                                    @elseif($product->status == '1')
                                                        <span class="p-qty"> Còn hàng </span>
                                                    @elseif($product->status == '2')
                                                        <span class="p-qty-sapve"> Hàng sắp về </span>
                                                    @else
                                                        <span class="p-qty-lienhe"> Vui lòng gọi </span>
                                                    @endif
                                                    <a href="{{ route('laptop.laptop.detail', [$product->type, $product->slug]) }}"
                                                        class="p-buy js-buyNowAjax"><i
                                                            class="fas fa-shopping-cart"></i></a>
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

        </div>
    </div>

    {{-- modal chi tiet --}}
    <div class="modal fade" id="cauhinhchitiet" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered modal-detail-param" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title title-config">Thông số kỹ thuật chi tiết
                        {{ $laptop->color->first()->config->where('active', 1)->first()->name }}
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times; <span class="close-css">Đóng</span></span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="avater-cauhinhchitiet mb-3">
                        {{-- <img src="https://laptopre.vn/upload/{{ $laptop->picture }}" alt=""> --}}
                        <div id="silder-cauhinhchitiet" class="carousel slide" data-ride="carousel">
                            <div class="carousel-inner">
                                @foreach ($laptop->color->first()->picture as $key => $picture)
                                    <div class="carousel-item {{ $key == 0 ? 'active' : '' }}">
                                        <img class="d-block  " src="https://laptopre.vn/upload/{{ $picture->url }}"
                                            alt="slide-image">
                                    </div>
                                @endforeach
                                
                            </div>
                            <a class="carousel-control-prev" href="#silder-cauhinhchitiet" role="button"
                                data-slide="prev">
                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                <span class="sr-only">Previous</span>
                            </a>
                            <a class="carousel-control-next" href="#silder-cauhinhchitiet" role="button"
                                data-slide="next">
                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                <span class="sr-only">Next</span>
                            </a>
                        </div>
                    </div>
                    <div class="table-cauhinh-t1 long-param">
                        {!! preg_replace('#<a.*?>(.*?)</a>#i', '\1', $laptop->color->first()->config->where('active', 1)->first()->long_param) !!}
                    </div>
                </div>
                <div class="modal-footer mx-auto">
                    <button type="button" class="btn btn-secondary mx-auto" data-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>
    {{-- end modal chi tiet --}}

    @if (Session::has('view_products'))
        <div class="container pt-2">
            <div class="row">
                <!-- Hàng cùng sản phẩm  -->
                <div class="col-sm-12 pb-3">
                    <div id="myCarousel" class="carousel slide" data-ride="carousel" data-interval="0">
                        <div class="carousel-inner">
                            <div class="card-header">
                                <div class="cdt-head">
                                    <h1 class="cdt-head__titlenhucau">Các sản phẩm đã xem</h1>
                                </div>
                            </div>
                            <div class="carousel-item active">
                                <div class="row">
                                    @foreach (Session::get('view_products') as $key => $product)
                                        @if (
                                            $product->color->count() > 0 &&
                                                $product->color->first()->config->where('active', 1)->count() > 0)
                                            @php
                                                $price = $product->color
                                                    ->first()
                                                    ->config->where('active', 1)
                                                    ->first()->price;
                                                $pro_price = $product->color
                                                    ->first()
                                                    ->config->where('active', 1)
                                                    ->first()->price_promotion;
                                                $countConfig = 0;
                                            @endphp
                                            @foreach ($product->color as $colorItem)
                                                @if ($colorItem->active == 1)
                                                    @foreach ($colorItem->config as $configItem)
                                                        @php
                                                            $countConfig++;
                                                        @endphp
                                                    @endforeach
                                                @endif
                                            @endforeach
                                            <div class="col-6 col-xs-6 col-sm-6 col-md-3 col-lg-3">
                                                <div class="cdt-product banchay prd-lap"
                                                    onclick="window.location.href='{{ route('laptop.laptop.detail', [$product->type, $product->slug]) }}'">

                                                    <div class="cdt-product__img">
                                                        <a
                                                            href="{{ route('laptop.laptop.detail', [$product->type, $product->slug]) }}"><img
                                                                src="https://laptopre.vn/upload/{{ $product->picture }}"
                                                                alt="{{ $product->name }}"
                                                                title="{{ $product->name }}" height="215">
                                                        </a>
                                                        <div class="cdt-product__label">
                                                            @if ($product->event)
                                                                <span
                                                                    class="badge badge-danger">{{ $product->event }}</span>
                                                            @endif
                                                            <span class="badge badge-warning">Trả góp 0%</span><span
                                                                class="badge badge-primary">Giảm
                                                                {{ number_format($price - $pro_price, 0, ',', '.') }}đ</span>

                                                        </div>
                                                    </div>
                                                    <div class="cdt-product__info ">
                                                        <!--<div class="cdt-product__label"><span class="badge badge-warning">Trả góp-->
                                                        <!--        0%</span><span class="badge badge-primary">Giảm-->
                                                        <!--        {{ number_format($price - $pro_price, 0, ',', '.') }}đ</span>-->
                                                        <!--</div>-->
                                                        <h3><a href="{{ route('laptop.laptop.detail', [$product->type, $product->slug]) }}"
                                                                title=" "
                                                                class="cdt-product__name">{{ $product->name }}</a></h3>
                                                        <div class="props wp-num-config">

                                                            <span class="num-config">{{ $countConfig }}</span>cấu
                                                            hình tùy chọn
                                                            @if ($product->config_public_1)
                                                                <br>
                                                                <span
                                                                    class="dotted">{{ $product->config_public_1 }}</span>
                                                            @endif
                                                            @if ($product->config_public_2)
                                                                <span
                                                                    class="dotted">{{ $product->config_public_2 }}</span>
                                                            @endif
                                                            @if ($product->config_public_3)
                                                                <span
                                                                    class="dotted">{{ $product->config_public_3 }}</span>
                                                            @endif
                                                            @if ($product->config_public_4)
                                                                <span
                                                                    class="dotted">{{ $product->config_public_4 }}</span>
                                                            @endif
                                                            @if ($product->config_public_5)
                                                                <span
                                                                    class="dotted">{{ $product->config_public_5 }}</span>
                                                            @endif
                                                        </div>

                                                        <div class="price">
                                                            <strong>{{ number_format($pro_price, 0, ',', '.') }}₫</strong>
                                                            <span>{{ number_format($price, 0, ',', '.') }}₫</span>
                                                        </div>
                                                        <div id="plistppromotion34658" class="cdt-product__text-promo">
                                                            <p><strong>Thêm: {{ $product->gift->count() }} quà tặng và
                                                                    {{ $product->promotion->count() }} khuyến mãi</strong>
                                                            </p>
                                                            @if ($product->promo)
                                                                <p><strong>{{ $product->promo }}</strong></p>
                                                            @endif
                                                        </div>
                                                        <div class="p-action">
                                                            @if ($product->status == '0')
                                                                <span class="p-qty-hethang"> Hết hàng </span>
                                                            @elseif($product->status == '1')
                                                                <span class="p-qty"> Còn hàng </span>
                                                            @elseif($product->status == '2')
                                                                <span class="p-qty-sapve"> Hàng sắp về </span>
                                                            @else
                                                                <span class="p-qty-lienhe"> Vui lòng gọi </span>
                                                            @endif

                                                            <a href="{{ route('laptop.laptop.detail', [$product->type, $product->slug]) }}"
                                                                class="p-buy js-buyNowAjax"><i
                                                                    class="fas fa-shopping-cart"></i></a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    @endif

    <div id="main">
        <div class="container">
            <div class="accordion" id="faq">
                <h3>Câu hỏi thường gặp</h3>

                @foreach ($laptop->policy as $key => $poli)
                    <div class="card">
                        <div class="card-header" id="faqhead{{ $key }}">
                            <a href="#" class="btn btn-header-link collapsed" data-toggle="collapse"
                                data-target="#faq{{ $key }}" aria-expanded="true"
                                aria-controls="faq{{ $key }}"> <i class="far fa-question-circle"></i>
                                {{ $poli->question }}</a>
                        </div>
                        <div id="faq{{ $key }}" class="collapse "
                            aria-labelledby="faqhead{{ $key }}" data-parent="#faq">
                            <div class="card-body">
                                {!! $poli->answer !!}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="container">
        <div class="row card-danhgia ">
            <div class="col-md-12">
                <h4>Đánh giá & Nhận xét {{ $laptop->name }}</h4>
            </div>
            <div class="col-md-4">
                <div class="c-rate__left text-center">
                    <p>Đánh Giá Trung Bình</p>
                    <div class="point">{{ round($laptop->genuineReview->avg('review')) }}/5</div>
                    <div class="list-star">
                        <ul>
                            @for ($i = 1; $i < $laptop->genuineReview->avg('review'); $i++)
                                <li data-index="{{ $i }}"><i style="color:#ea9d02" class="fas fa-star"></i>
                                </li>
                            @endfor
                            @for ($j = 5; $j > $laptop->genuineReview->avg('review'); $j--)
                                <li data-index="{{ $j }}"><i class="fas fa-star"></i></li>
                            @endfor
                        </ul>
                    </div><span>{{ $laptop->genuineReview->count() }} đánh giá </span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="c-rate__center">
                    <div class="c-progress-list">
                        <div class="c-progress-item"><label>5<i class="fas fa-star"></i></label>
                            <div class="c-progress-bar"><span class="c-progress-value"
                                    style="width: {{ $laptop->genuineReview->count() ? ($laptop->genuineReview->where('review', 5)->count() / $laptop->genuineReview->count()) * 100 : 0 }}%;"></span>
                            </div>
                            <span>{{ $laptop->genuineReview->where('review', 5)->count() }}</span>
                        </div>
                        <div class="c-progress-item"><label>4<i class="fas fa-star"></i></label>
                            <div class="c-progress-bar"><span class="c-progress-value"
                                    style="width: {{ $laptop->genuineReview->count() ? ($laptop->genuineReview->where('review', 4)->count() / $laptop->genuineReview->count()) * 100 : 0 }}%;"></span>
                            </div>
                            <span>{{ $laptop->genuineReview->where('review', 4)->count() }}</span>
                        </div>
                        <div class="c-progress-item"><label>3<i class="fas fa-star"></i></label>
                            <div class="c-progress-bar"><span class="c-progress-value"
                                    style="width: {{ $laptop->genuineReview->count() ? ($laptop->genuineReview->where('review', 3)->count() / $laptop->genuineReview->count()) * 100 : 0 }}%;"></span>
                            </div>
                            <span>{{ $laptop->genuineReview->where('review', 3)->count() }}</span>
                        </div>
                        <div class="c-progress-item"><label>2<i class="fas fa-star"></i></label>
                            <div class="c-progress-bar"><span class="c-progress-value"
                                    style="width: {{ $laptop->genuineReview->count() ? ($laptop->genuineReview->where('review', 2)->count() / $laptop->genuineReview->count()) * 100 : 0 }}%;"></span>
                            </div>
                            <span>{{ $laptop->genuineReview->where('review', 2)->count() }}</span>
                        </div>
                        <div class="c-progress-item"><label>1<i class="fas fa-star"></i></label>
                            <div class="c-progress-bar"><span class="c-progress-value"
                                    style="width: {{ $laptop->genuineReview->count() ? ($laptop->genuineReview->where('review', 1)->count(1) / $laptop->genuineReview->count()) * 100 : 0 }}%;"></span>
                            </div>
                            <span>{{ $laptop->genuineReview->where('review', 1)->count() }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4" id="review">
                <div class="c-rate__right text-center">
                    <p class="small-para">Bạn đã dùng sản phẩm này?</p><a class="btn btn-primary map-point-sm">Gửi đánh
                        giá
                        của
                        bạn</a>
                </div>
            </div>
            <div class="col-md-12">
                {{-- <div class="col-md-12 {{ Session::has('success-review') || count($errors->all()) > 0 ? '' : 'hide' }}"> --}}
                @if (Session::has('success-review'))
                    <div class="alert alert-success" role="alert">
                        {{ Session::get('success-review') }}
                    </div>
                @endif
                <hr>
                <form c action="{{ route('laptop.laptop.review', $laptop->id) }}" method="post"
                    enctype="multipart/form-data" class="c-user-rate" name="registration" id="basic-form">
                    @csrf
                    <div class="row no-gutters">
                        <div class="col">
                            <div class="c-user-rate-star text-center">
                                <p>Bạn chấm sản phẩm này bao nhiêu sao?</p>
                                <div class="list-star-danhgia">
                                    <span class="star-rating star-5">
                                        <input type="radio" name="rating" value="1"><i></i>
                                        <input type="radio" name="rating" value="2"><i></i>
                                        <input type="radio" name="rating" value="3"><i></i>
                                        <input type="radio" name="rating" value="4"><i></i>
                                        <input type="radio" name="rating" value="5"><i></i>
                                    </span>
                                </div>
                                @if ($errors->has('rating'))
                                    <span class="text-danger">{{ $errors->first('rating') }}</span>
                                @endif
                                <p class="f-err" style="display: none;">Vui lòng chọn đánh giá của bạn về sản phẩm này
                                </p>
                            </div>
                        </div>
                        <div class="col-lg-8 col-md-12 ">
                            <div class="c-user-rate-form">
                                <textarea name="description" id="txtReview" rows="4"
                                    placeholder="Bạn có khuyên người khác mua sản phẩm này không? Tại sao?">{{ old('description') }}</textarea>
                                @if ($errors->has('description'))
                                    <span class="text-danger">{{ $errors->first('description') }}</span>
                                @endif
                                <div class="submit-danhgia">
                                    <div class="form-group">
                                        <input type="file" name="picture" class="form-control-file"
                                            id="exampleFormControlFile1">
                                    </div>
                                    @if ($errors->has('picture'))
                                        <span class="text-danger">{{ $errors->first('picture') }}</span>
                                    @endif
                                    <button type="button" class="btn btn-primary gui_danhgia" data-toggle="modal"
                                        data-target="#myModal">
                                        Gửi đánh giá của bạn
                                    </button>
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- Modal -->
                    <div class="modal fade" id="myModal" tabindex="-1" role="dialog"
                        aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-review" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="exampleModalCenterTitle">Hoàn thành gửi nhận xét</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times; <span class="close-css">Đóng</span></span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <div class="form-group">
                                        <label for="name">Tên :*</label>
                                        <input type="text" class="form-control" id="name" name="name"
                                            placeholder="Nhập họ và tên" value="{{ old('name') }}">
                                        @if ($errors->has('name'))
                                            <span class="text-danger">{{ $errors->first('name') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group">
                                        <label for="phone">Số điện thoại: *</label>
                                        <input type="number" class="form-control" id="phone"
                                            placeholder="Nhập số điện thoại" name="phone"
                                            value="{{ old('phone') }}">
                                        @if ($errors->has('phone'))
                                            <span class="text-danger">{{ $errors->first('phone') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group">
                                        <label for="email">Email *</label>
                                        <input type="email" class="form-control" id="email" name="email"
                                            placeholder="Nhập email" value="{{ old('email') }}">
                                        @if ($errors->has('email'))
                                            <span class="text-danger">{{ $errors->first('email') }}</span>
                                        @endif
                                    </div>
                                    <button type="submit" class="btn btn-primary d-flex justify-content-end">Gửi
                                        đánh giá</button>
                                    <div class="form-group">
                                        <label for="captcha">Captcha</label>
                                        {!! NoCaptcha::renderJs() !!}
                                        {!! NoCaptcha::display() !!}
                                        <span class="text-danger">{{ $errors->first('g-recaptcha-response') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

        </div>
    </div>
    </div>
    <div class="container" id="danh-gia">
        <div class="row card-danhgia">
            <h4 class="card-title card-title--badge">Hỏi &amp; Đáp đánh giá về {{ $laptop->name }} <span
                    class="badge text-white"
                    style="background: rgb(220, 53, 69);">{{ $laptop->genuineReview->count() }}</span>
            </h4>
            @if ($laptop->genuineReview->count())
                @foreach ($reviews as $review)
                    <div class="c-comment-box">
                        <div class="c-comment-box__avatar">{{ $review->name[0] }}</div>
                        <div class="c-comment-box__content">

                            <div class="c-comment-name">{{ $review->name }}
                                <p class="tickbuy"
                                    style="color: #0159a0;
                            font-size: 14px;
                            line-height: 16px;
                            margin-bottom: 0;
                            margin-left: 10px;
                                font-weight: 300;">
                                    <i class="fas fa-check-circle"></i>
                                    Đã mua tại Laptopre.vn
                                </p>
                            </div>
                            <div class="list-star-customer">

                                <ul>
                                    @for ($i = 0; $i < $review->review; $i++)
                                        <li data-index="1"><i class="fas fa-star"></i>
                                        </li>
                                    @endfor
                                </ul><span> vào ngày {{ date('d/m/Y', strtotime($review->created_at)) }}</span>



                            </div>

                            <div class="c-comment-text">{{ $review->description }}</div>

                            @if ($review->picture != 'review/no-image.png')
                                <div class="c-comment-text"><img id="myImg-{{ $review->id }}" class="myImg"
                                        src="https://laptopre.vn/upload/{{ $review->picture }} " /></div>
                            @endif



                            {{-- <div class="c-comment-status"><a style="cursor: pointer;">Trả lời</a></div> --}}
                        </div>
                    </div>
                @endforeach
            @endif
            <div style="    width: 100%;

    display: flex;
    justify-content: center;">
                {{ $reviews->links() }}
            </div>
        </div>
        <!-- The Modal -->
        <div id="myModal_img" class="modal modal_img">
            <span class="close">&times;</span>
            <img class="modal-content" id="img01">
        </div>

        <script>
            $(document).ready(function() {
                $(".xem-them-loi-ich").click(function(e) {
                    e.stopPropagation();
                    if ($('.loi-ich').hasClass("is-open")) {
                        $('.loi-ich').removeClass("is-open");
                    } else {
                        $('.loi-ich').removeClass("is-open");
                        $('.loi-ich').addClass("is-open");
                    }
                });
            });
        </script>

        <script type="text/javascript">
            function getConfig(id, isFlashSale) {
                if(isFlashSale){
                    $(".check-list").removeClass("checked");
                    $(".check-list").removeClass("border-flash_Sale");
                    $(".config-" + id).addClass("checked");
                    $(".config-" + id).addClass("border-flash_Sale");
                    $(".i-"+id).show();
                } else {
                    $(".check-list").removeClass("checked");
                    $(".check-list").removeClass("border-flash_Sale");
                    $(".config-" + id).addClass("checked");
                }
                $.ajax({
                    url: "{{ route('laptop.ajax.getConfig') }}",
                    type: 'GET',
                    cache: false,
                    data: {
                        id: id,
                        isFlashSale: isFlashSale
                    },
                    success: function(data) {
                        $('html, body').animate({
                                scrollTop: $("#body-name").offset().top
                            },
                            'slow');
                        $('.priceConfig').html(data[0]);
                        $('#laptop-cart').html(data[1]);
                        $('#short-param').html(data[2]);
                        $('.long-param').html(data[3]);
                        $('#description').html(data[4]);
                        $('#btn-add-pro').html(data[5]);
                        $('#wp-installment').html(data[6]);
                        $('.price-online').html(data[7]);
                        $('.title-config').html(data[8]);
                        $('#price_combo').html(data[9]);
                        $('#main-price').html(data[10]);
                        // $('#prod').prop('checked', false);
                        $('#buyProduct').replaceWith('<button id="buyProduct" onClick="onSubmitCart(' + id +
                            ')" type="submit"><i class="fa fa-cart-plus"></i> Đặt Hàng</button>');
                    },
                    error: function() {
                        console.log("Có lỗi");
                    }
                });
            }

            function getColor(id) {
                $(".color-item").removeClass("color-active bk-product-property");
                $("#color-" + id).addClass("color-active bk-product-property");
                $.ajax({
                    url: "{{ route('laptop.ajax.getColor') }}",
                    type: 'GET',
                    cache: false,
                    data: {
                        id: id
                    },
                    success: function(data) {
                        $('html, body').animate({
                                scrollTop: $(".kIrZeZ").offset().top
                            },
                            'slow');
                        $('.myConfig').html(data[0]);
                        $('#gallery').html(data[1]);
                        $('.priceConfig').html(data[2]);
                        $('#laptop-cart').html(data[3]);
                        $('#btn-add-pro').html(data[4]);
                        $('#short-param').html(data[5]);
                        $('.long-param').html(data[6]);
                        $('#description').html(data[7]);
                        $('.price-online').html(data[8]);
                        $('.title-config').html(data[9]);
                        $('#main-price').html(data[10]);
                    },
                    error: function() {
                        console.log("Có lỗi");
                    }
                });
            }
        </script>
        <div id='bk-modal'></div>


    @stop
    @section('footer')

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
            function getPrice() {
                var sum = 0;
                $('input[name="prod[]"]:checked').each(function() {
                    var newsum = $('#defaultCheck' + this.value).attr('title');
                    sum += parseInt(newsum);
                });
                console.log(sum);
                var price = $('input[name="config_id"]:checked').attr('title');
                price = parseInt(price);
                var total = sum + price;

                total = total.toLocaleString('vi', {
                    style: 'currency',
                    currency: 'VND'
                });

                $('#price_combo').html(total);
                $('.main-price').html(total);
            }

            function onSubmitCart(idConfig) {
                var combo = '';
                $('input[name="prod[]"]:checked').each(function() {
                    combo += this.value + ',';
                });
                console.log(combo);

                var promotionValue = $("input[type='radio'][name='promotion']:checked").val();
                if (!promotionValue) {
                    var promotionValue = 1;
                }
                var href = "/cart/add/" + combo + idConfig + '/' + promotionValue;
                window.location.href = href;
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
        <script src="/templates/laptopre/assets/js/foundation.min.js"></script>
        <script src="/templates/laptopre/assets/js/setup.js"></script>





    @stop
    @section('header')
        @php
            $description = $laptop->description;
        @endphp
        <title>{{ $laptop->name }}</title>
        <meta name="keywords" content="{{ $laptop->keyword }}" />
        <meta name="news_keywords" content="{{ $laptop->keyword }}" />
        <meta name="description" content='{!! strip_tags($laptop->description) !!}' />
        <meta property="og:title" content="{{ $laptop->title }}" />
        <meta property="og:description" content='{!! strip_tags($laptop->description) !!}' />
        <meta property="og:image"
            content="https://laptopre.vn/upload/{{ $laptop->picture }}">
        <meta property="og:url" itemprop="url"
            content="{{ url()->current() }}">
        <meta property="og:type" content="website" />
        <meta itemprop="name" content="Laptop rẻ Đà Nẵng" />
        <meta itemprop="description" content='{!! strip_tags($laptop->description) !!}' />
        <meta itemprop="image" content=" https://laptopre.vn/upload/{{ $laptop->picture }}" />
        <!-- Og Image -->
        <meta property="og:image:secure_url" content="https://laptopre.vn/upload/{{ $laptop->picture }}" />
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
      "sku": "{{ $laptop->parameter->where('slug_name', 'hang-san-xuat')->count()?$laptop->parameter->where('slug_name', 'hang-san-xuat')->first()->value:'' }}-{{ $laptop->id }}",
      "brand": {
        "@type": "Brand",
        "name": "{{ $laptop->parameter->where('slug_name', 'hang-san-xuat')->count()?$laptop->parameter->where('slug_name', 'hang-san-xuat')->first()->value:'' }}"
      },
      "review": {
        "@type": "Review",
        "reviewRating": {
          "@type": "Rating",
          "ratingValue": "{{ $laptop->point_review }}",
          "bestRating": "5"
        },
        "author": {
          "@type": "Person",
          "name": "Thanh Hương Laptop"
        }
      },
      "aggregateRating": {
        "@type": "AggregateRating",
        "ratingValue": "{{ $laptop->point_review }}",
        "reviewCount": "{{ $laptop->count_review }}"
      },
      "offers": {
        "@type": "AggregateOffer",
        "url": "{{ url()->current() }}",
        "offerCount":4,
        "lowPrice": "{{ $laptop->min_price }}",
        "highPrice": "{{ $laptop->max_price }}",
        "priceCurrency": "VND",
        "itemCondition": "https://schema.org/UsedCondition",
        "availability": "https://schema.org/InStock"
      }
    }
    </script>

        <script src="https://code.jquery.com/jquery-3.6.0.js" integrity="sha256-H+K7U5CnXl1h5ywQfKtSj8PCmoN9aaq30gDh27Xc0jk="
            crossorigin="anonymous"></script>
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
        <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>

        <link rel="stylesheet" href="https://pc.baokim.vn/css/bk.css">
        <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy1/danhmucsanpham.css">
        <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy1/chitietsanpham.css">
        <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy1/chitietsanphamnew.css">
        <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy1/trangchunew.css">
        <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy1/trangchu.css">
        <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy1/main.css">
        <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy1/slider.css">
        <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy1/featureIcon.css">
        <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy1/priceProduct.css">
        <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy1/flash-sale.css">

        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/lightgallery/2.7.1/lightgallery.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/lightgallery/2.7.1/plugins/autoplay/lg-autoplay.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/lightgallery/2.7.1/plugins/fullscreen/lg-fullscreen.min.js">
        </script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/lightgallery/2.7.1/plugins/zoom/lg-zoom.min.js"></script>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/lightgallery/2.7.1/plugins/thumbnail/lg-thumbnail.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
        <link type="text/css" rel="stylesheet" href="css/lg-zoom.css" />
        <link rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/lightgallery/2.7.1/css/lightgallery.min.css" />
        <link rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/lightgallery/2.7.1/css/lg-autoplay.min.css" />
        <link rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/lightgallery/2.7.1/css/lg-comments.min.css" />
        <link rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/lightgallery/2.7.1/css/lg-fullscreen.min.css" />
        <link rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/lightgallery/2.7.1/css/lg-thumbnail.min.css" />
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightgallery/2.7.1/css/lg-zoom.min.css" />

        <link href='https://fonts.googleapis.com/css?family=Roboto' rel='stylesheet'>

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.6.0/slick.js"></script>
        <link rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/magnific-popup.min.css" />
        <script src="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/jquery.magnific-popup.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/validate-js/2.0.1/validate.min.js"></script>
        <script src="/templates/laptopre/assets/js/swiper-slider.min.js"></script>
        <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css" />


        <script>
            $(document).ready(function() {

                $(".tb").hover(function() {

                    $(".tb").removeClass("tb-active");
                    $(this).addClass("tb-active");

                    current_fs = $(".active");

                    next_fs = $(this).attr('id');
                    next_fs = "#" + next_fs + "1";

                    $("fieldset").removeClass("active");
                    $(next_fs).addClass("active");

                    current_fs.animate({}, {
                        step: function() {
                            current_fs.css({
                                'display': 'none',
                                'position': 'relative'
                            });
                            next_fs.css({
                                'display': 'block'
                            });
                        }
                    });
                });

            });
            $(document).ready(function() {

                //GLOBALS
                var nav_menu = $('.nav-menu');
                var nav_menu_wrap = $('.nav-menu-wrap');
                var nav_menu_background = $('.nav-menu-background');
                var body_cus = $('body');
                //toggle the active states
                function toggle_menu() {
                    nav_menu_wrap.toggleClass('active');
                    nav_menu_background.toggleClass('active');
                    body_cus.toggleClass('modal-open');

                }

                //toggling activate state when interacting with elements
                $('.nav-menu-toggle, .nav-menu-background, .nav-menu .close').on('click', function() {
                    toggle_menu();
                });

                //sets the height of the menu to be the same height as the body
                function set_menu_height() {
                    var body_height = $('body').height();
                    nav_menu.height(body_height);
                }
                set_menu_height();

                //if we change orientation or resize, reculate menu
                $(window).resize(function() {
                    set_menu_height();
                })

                //INDENTING
                //go through the menu and add indenting 
                function add_menu_depth() {

                    var menus = $('.menu');
                    //set depth width to be 5% of the nav menu
                    var pad_depth = (nav_menu.outerWidth() / 20);

                    //if we have menus
                    if (menus.length != 0) {
                        $.each(menus, function() {
                            var depth_count = $(this).parents('.menu').length + 1;
                            var child_elements = $(this).find('li > a');

                            $.each(child_elements, function() {
                                $(this).css('padding-left', depth_count * pad_depth);
                            });
                        })
                    }
                }
                add_menu_depth();
            });
        </script>

    @stop
    @section('dynamic')
        <script>
            dataLayer.push({
                'event': 'view_detail',
                'remarketing_data': {
                    'ecomm_prodid': '{{ $laptop->id }}',
                    'ecomm_pagetype': 'product',
                    'ecomm_totalvalue': {{ $laptop->min_price?$laptop->min_price:$laptop->color->first()->config->where('active', 1)->first()->price_promotion }}
                }
            });
        </script>
    @endsection
