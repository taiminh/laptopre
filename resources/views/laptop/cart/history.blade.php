@extends('templates.laptop.master')
@section('content')
<h1 class="sr-only">Tra cứu lịch sử mua hàng - Thanh Hương Technology</h1>

    <!-- Demo header-->
    <section class=" header">
        <div class="container py-4">
            <div class="row">
                @if($orders->count())
                <div class="col-md-3">
                    <!-- Tabs nav -->
                    <div class="nav flex-column nav-pills nav-pills-custom" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                        <a class="nav-link mb-3 p-3  active" id="v-pills-home-tab" data-toggle="pill" href="#v-pills-home" role="tab" aria-controls="v-pills-home" aria-selected="true">
                            <i class="far fa-list-alt"></i> <span>Danh sách đơn hàng đã mua</span></a>

                        <a class="nav-link mb-3 p-3 " id="v-pills-profile-tab" data-toggle="pill" href="#v-pills-profile" role="tab" aria-controls="v-pills-profile" aria-selected="false">
                            <i class="far fa-user-circle"></i> <span>Thông tin cá nhân và sổ địa chỉ</span></a>

                    </div>
                </div>
                <div class="col-md-9">
                    <!-- Tabs content -->
                    <div class="user" data-customer="1086229721">
                        Chào anh/chị
                        <b>{{ $orders->first()->name }}</b> - <b>{{ $orders->first()->phone_number }}</b>
                        {{-- <a href="#" class="logout-h">Thoát tài khoản</a>
                        <a class="about-s">|</a>
                        <a class="feed-back">
                            <i class="far fa-comments"></i> Phản hồi, góp ý
                        </a> --}}

                    </div>
                    <div class="tab-content" id="v-pills-tabContent">
                        <div class="tab-pane fade rounded bg-white show active p-4" id="v-pills-home" role="tabpanel" aria-labelledby="v-pills-home-tab">
                            <div class="list table-responsive" id="list_order"> <b>Đơn hàng đã mua gần đây</b>
                                <aside class="h-date mb-3">
                                    <i class="far fa-question-circle"></i> <span>Đây là danh sách đơn hàng bạn đã mua tại cửa hàng</span>
                                </aside>


                                <!-- lap -->
                                <table class="table" cellpadding="0" cellspacing="0">
                                    <tbody>
                                        <tr>
                                            <th>Mã đơn hàng</th>
                                            <th>Sản phẩm</th>
                                            <th>Giá</th>
                                            <th>Ngày đặt mua</th>
                                            <th>Trạng thái</th>
                                        </tr>
                                        @foreach($orders as $order)
                                        @foreach($order->config as $config)
                                        <tr class="" data-id="0">
                                            <td>
                                                #{{ $order->id }}
                                            </td>
                                            <td style="width:40%">
                                                <img alt="{{ $config->color->product->name ?? '' }}" loading="lazy" style="width:200px" src="/upload/{{ $config->color->product->picture }}">
                                                <div>
                                                    <a href="{{ route('laptop.laptop.detail', [$config->color->product->type, $config->color->product->slug]) }}">{{ $config->name }}</a>
                                                </div>
                                            </td>
                                            <td>
                                                <b>{{ number_format($config->price_promotion, 0, ',', '.') }}₫</b>
                                            </td>
                                            <td><span>{{ $config->created_at }}</span></td>
                                            <td>
                                                <p class="success">Đã xử lý</p>
                                            </td>
                                        </tr>
                                        @endforeach
                                        @endforeach

                                    </tbody>
                                </table>
                                <!-- end -->
                                <!-- Dành cho mobile -->

                                @foreach($orders as $order)
                                @foreach($order->config as $config)
                                <div class="item" data-id="0">
                                    <div class="order-head">
                                        Đơn hàng:
                                        <a href="#">#{{ $order->id }}</a>
                                    </div>
                                    <div class="item-container">
                                        <div>
                                            <div class="left">
                                                <a href="{{ route('laptop.laptop.detail', [$config->color->product->type, $config->color->product->slug]) }}">{{ $config->name }}</a>
                                                <span>{{ $config->created_at }}</span>
                                            </div>
                                            <div class="right">
                                                <b>{{ number_format($config->price_promotion, 0, ',', '.') }}₫</b>
                                                <i class="success">Đã xử lý</i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                                @endforeach

                            </div>
                        </div>

                        <div class="tab-pane fade  rounded bg-white p-4" id="v-pills-profile" role="tabpanel" aria-labelledby="v-pills-profile-tab">
                            <div class="profile">
                                <h4>Thông tin cá nhân</h4>

                                <div class="fillinform">
                                    <div class="fillname "><input value="{{ $orders->first()->name }}" maxlength="50" class="capitalize untouched pristine required" readonly>
                                        <!---->
                                    </div>
                                    <div class="fillname"><input value="{{ $orders->first()->phone_number }}" type="tel" maxlength="10" class="untouched pristine required" readonly>
                                        <!---->
                                    </div>
                                </div>
                                <h4>Địa chỉ nhận hàng</h4>
                                <div class="form-check form-check-inline mb-2">
                                    <input class="form-check-input" type="radio" name="exampleRadios" id="exampleRadios1" value="option1" checked>
                                    <label class="form-check-label" for="inlineRadio1">{{ $orders->first()->address }}</label>
{{-- 
                                <div class="deli-address">
                                    <form action="du-an" method="GET">
                                        <p class="mb-0"><b>Thêm địa chỉ nhận hàng mới</b></p>
                                        <div class="div_tp">
                                            <div class="select "><select class="btn-click" name="pa_thanh-pho" id="slct1">
                                                    <option selected="">Tỉnh / Thành Phố</option>
                                                    <option value="ho-chi-minh">TP. Hồ Chí Minh</option>
                                                    <option value="da-nang">TP. Đà Nẵng</option>
                                                </select></div>
                                            <p></p>
                                        </div>
                                        <div class="div_quan">
                                            <div class="select"><select class="btn-click" name="pa_quan-huyen" id="selectList">
                                                    <option selected="" disabled="">Quận / Huyện</option>
                                                </select></div>
                                            <p></p>
                                        </div>
                                        <div class="div_quan">
                                            <div class="select"><select class="btn-click" name="pa_phuong-xa" id="selectList">
                                                    <option selected="" disabled="">Phường / Xã</option>
                                                </select></div>
                                            <p></p>
                                        </div>
                                        <div class="filladdress select"><input placeholder="Số nhà, tên đường" maxlength="255" class="btn-click untouched pristine required">
                                            <!---->
                                        </div>

                                    </form>
                                </div>

                                <a href="javascript:AddressSubmit()" class="button">CẬP NHẬT</a>
 --}}


                            </div>
                        </div>


                    </div>
                </div>
                @else
                <div class="col-md-12">
                    <!-- Tabs content -->
                    <div class="user text-center">
                        Xin chào, chúng tôi không tìm được khách hàng có số điện thoại là {{ $phone }}
                    </div>
                </div>
                @endif
            </div>
        </div>
    </section>

</body>

<script>
    (function() {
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



    })();
</script>

@stop
@section('header')
    <title>Laptop rẻ - Laptop rẻ Đà Nẵng</title>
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

    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    {{-- jQuery, Popper & Bootstrap JS đã nạp ở layout --}}

    <link rel="stylesheet" href="{{ min_asset('css/legacy/danhmucsanpham.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/legacy/nhathongminh.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/legacy/trangchu.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/legacy/trangchunew.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/legacy/lichsumuahang.css') }}">

    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.6.3/css/all.css" as="style"
        onload="this.onload=null;this.rel='stylesheet'"
        integrity="sha384-UHRtZLI+pbxtHCWp1t77Bi1L4ZtiqrqD80Kn4Z8NTSRyMA2Fd33n5dQ8lWUE00s/" crossorigin="anonymous">
    {{-- slick đã được nạp (defer) ở layout --}}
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

    <script>
        function getQty(theForm, rowId) {
            var qty = theForm.value;
            var rowId = rowId;
            $.ajax({
                // url: "",
                url: "{{ route('laptop.cart.update') }}",
                type: 'POST',
                cache: false,
                data: {
                    _token: '{{ csrf_token() }}',
                    qty: qty,
                    rowId: rowId,
                },
                success: function(data) {
                    $('#total-card-first').html(data);
                    $('#total-card-second').html(data);
                    $('#total-card-third').html(data);
                    $('#total-card-four').html(data);
                },
                error: function() {
                    console.log("Có lỗi");
                }
            });
        }

    </script>

@stop
@section('dynamic')
    <script>
     dataLayer.push({
        'event': 'view_other',
        'remarketing_data': {      
           'ecomm_pagetype': 'other'
        }
       });
    </script>
@endsection
