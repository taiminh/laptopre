@extends('templates.laptop.master')
@section('content')
    <section class="store-system-section pb-4 pb-lg-5">
        <div class="container">
            <nav class="breadcrumb" aria-label="breadcrumb">
                <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
                <span class="separator">›</span>
                <a class="unactive">{{ ui('header.store_list', 'Hệ thống cửa hàng') }}</a>
            </nav>

            <div class="row mb-4 mt-2">
                <div class="col-12 text-center">
                    <h1 class="section-main-title">{{ ui('footer.branch_title', 'Hệ thống showroom') }} — Thanh Hương Technology</h1>
                    <p class="text-muted">{{ ui('common.free_shipping', 'Luôn sẵn sàng phục vụ quý khách trên toàn quốc') }}</p>
                </div>
            </div>

            <div class="row">
                
                <div class="col-lg-4 mb-4 mb-lg-0">
                    <div class="nav flex-column nav-pills custom-store-pills" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                        @foreach ($branchs as $key => $branch)
                        <a class="nav-link {{$key == 0?'active':''}}" id="tab-{{ $key }}" data-toggle="pill" href="#v-pills-{{ $key }}" role="tab" aria-selected="true">
                            <div class="store-nav-icon"><i class="fas fa-store"></i></div>
                            <div class="store-nav-info">
                                <span class="store-nav-city">{{ $branch->tr('name') }}</span>
                            </div>
                        </a>
                        @endforeach

                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="tab-content bg-white border-box-radius p-3 p-md-4 shadow-sm" id="v-pills-tabContent">
                        
                        @foreach ($branchs as $key => $branch)
                        <div class="tab-pane fade show {{$key == 0?'active':''}}" id="v-pills-{{ $key }}" role="tabpanel" aria-labelledby="tab-{{ $key }}">
                            <h4 class="store-detail-title text-primary mb-3"><i class="fas fa-map-marker-alt mr-2"></i>{{ $branch->tr('name') }}</h4>
                            <div class="row">
                                <div class="col-md-6 mb-3 mb-md-0">
                                    <div class="store-image-wrapper">
                                        <img loading="lazy" src="/upload/{{ $branch->image }}" alt="{{ $branch->tr('name') }}" class="img-fluid rounded border">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="store-info-list mb-3">
                                        <div class="info-item"><h3>{{ ui('footer.contact_branches', 'Thông tin liên hệ:') }}</h3></div>
                                        <div class="info-item"><i class="fas fa-map-marker-alt"></i> <span>{{ $branch->tr('address') }}</span></div>
                                        <div class="info-item"><i class="far fa-clock"></i> <span>{{ $branch->activity }}</span></div>
                                        <div class="info-item phone"><i class="fas fa-phone-alt"></i> <span>{{ $branch->telesale }}</span></div>
                                    </div>
                                    <div class="store-map-wrapper rounded overflow-hidden border">
                                        {!! $branch->map !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endforeach

                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-12">
                    <div class="bg-white border-box-radius p-4 shadow-sm">
                        @if(current_locale() === 'en')
                        <h4 class="text-center text-primary mb-2">Leading Quality &amp; Customer Service</h4>
                        <p class="text-center text-muted mb-4">Thanh Huong Technology operates retail showrooms nationwide, dedicated to delivering authentic devices and reliable after-sales support.</p>
                        <ul class="service-grid-list">
                            <li><i class="fas fa-check-circle"></i> <span>Convenient, secure customer parking with dedicated security staff.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Proactive &amp; friendly service culture: Smile – Greet – Care – Thank.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Wide range of laptops, PCs, and accessories across every price segment.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Trusted retailer of genuine Apple, Dell, Lenovo, HP, ASUS &amp; MSI devices.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Spacious hands-on demo area to experience the latest flagship hardware.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Knowledgeable tech specialists to match the right specs to your needs.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Fast installment plans via ACS, FE Credit, Home Credit, and HD SAISON.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Flexible payments: cash, bank transfer, domestic ATM, Visa, and Mastercard.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Express delivery with free shipping within a 20 km radius.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Official manufacturer warranty standards on all products.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Flexible return &amp; exchange policies protecting customer rights.</span></li>
                        </ul>
                        @else
                        <h4 class="text-center text-primary mb-2">Chất lượng &amp; Dịch vụ hàng đầu</h4>
                        <p class="text-center text-muted mb-4">Laptop Thanh Hương với hệ thống bán lẻ trải khắp 3 miền, luôn không ngừng nỗ lực mang đến dịch vụ tốt nhất cho khách hàng trên toàn quốc.</p>
                        
                        <ul class="service-grid-list">
                            <li><i class="fas fa-check-circle"></i> <span>Nơi để xe tiện lợi với đội ngũ bảo vệ phục vụ nhiệt tình, đảm bảo an ninh tuyệt đối.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Nhân viên luôn chủ động: Cười – Chào – Chăm sóc – Cảm ơn.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Sản phẩm đa dạng, dải giá phong phú đi kèm nhiều chương trình khuyến mãi hấp dẫn.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Tự hào là nhà phân phối thiết bị Apple chính hãng uy tín.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Không gian thoải mái, thỏa sức trải nghiệm thực tế các siêu phẩm công nghệ hot nhất.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Đội ngũ tư vấn viên am hiểu sâu, giúp bạn chọn đúng sản phẩm phù hợp nhu cầu.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Hỗ trợ trả góp siêu tốc qua: ACS, FE Credit, Home Credit, HD SaiSon.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Thanh toán linh hoạt: Tiền mặt, chuyển khoản, thẻ ATM nội địa, Visa, Master.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Giao hàng tận nơi siêu tốc, miễn phí giao hàng trong bán kính 20 Km.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Chế độ bảo hành chính hãng chuẩn mực cho mọi sản phẩm.</span></li>
                            <li><i class="fas fa-check-circle"></i> <span>Chính sách đổi trả linh hoạt, bảo vệ tối đa quyền lợi khách hàng.</span></li>
                        </ul>
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </section>
@stop
@section('header')
    <title>{{ ui('pages.location_page_title', 'Hệ thống showroom & Điểm bán hàng - Thanh Hương Technology') }}</title>
    <meta name="keywords" content="Laptop rẻ" />
    <meta name="news_keywords" content="Laptop rẻ" />
    <meta name="description" content="Laptop rẻ Đà Nẵng"/>
    <meta property="og:title" content="Laptop rẻ - Laptop rẻ Đà Nẵng" />
    <meta property="og:description" content="Laptop rẻ Đà Nẵng" />
    <meta property="og:image" content= "{{ url('/templates/laptopre/assets/images/BannerHieuS.png') }}" />
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
    <meta property="og:type" content="website" />
    <meta itemprop="name" content="Laptop rẻ" />
    <meta itemprop="description" content="Laptop rẻ Đà Nẵng" />
    <meta itemprop="image" content= "" />
    <!-- Og Image -->
    <meta property="og:image:secure_url" content="/templates/laptopre/assets/images/BannerHieuS.png" />
    <meta property="og:image:type" content="image/png" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="627" />
    <meta property="og:image:alt" content="Laptop rẻ" />
    
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/trangchu.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/location.css') }}">
    <script>
        /*Script functionality*/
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
@section('footer')

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            $(document).click(function() {
                var $item = $(".shopping-cart");
                if ($item.hasClass("active")) {
                    $item.removeClass("active");
                }
            });

            $('.shopping-cart').each(function() {
                var delay = $(this).index() * 50 + 'ms';
                $(this).css({
                    '-webkit-transition-delay': delay,
                    '-moz-transition-delay': delay,
                    '-o-transition-delay': delay,
                    'transition-delay': delay
                });
            });
            $('#cart').click(function(e) {
                e.stopPropagation();
                $(".shopping-cart").toggleClass("active");
            });

            $('#addtocart').click(function(e) {
                e.stopPropagation();
                $(".shopping-cart").toggleClass("active");
            });
            $('#select-tabset').on('change', function() {
                var el = document.getElementById(this.value);
                if (el) el.click();
            });
        });
    </script>
@endsection
@section('dynamic')
    <script>
     dataLayer.push({
        'event': 'view_home',
        'remarketing_data': {      
           'ecomm_pagetype': 'home'
        }
       });
    </script>
@endsection
