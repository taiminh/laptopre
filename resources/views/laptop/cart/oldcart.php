@extends('templates.laptop.master')
@section('content')
@php $arr = "["; @endphp
    @if (Cart::count() > 0)
        <div class="container">
            <div class="row justify-content-md-center">
                <div class="col-lg-6">
                    <div class="yourCart top-content"><a href="/" class="buymore">Mua thêm sản
                            phẩm khác</a><span>Giỏ hàng của bạn</span>
                    </div>
                    <br>
                    <br>
                    <div class="middleCart">
                        <ul class="listing-cart mb-0">
                            {{-- {{ dd(Cart::content()) }} --}}
                            
                            @foreach (Cart::content() as $keyitem => $item)
                            @if($keyitem <=9)
                                @php 
                                    $arr .= "'$item->id',"; 
                                @endphp
                            @endif
                                @php
                                    $config = App\Model\Config::find($item->options['config']);
                                @endphp
                                <li class="product-item">
                                    <div class="imgsp"><a href="javascript:void(0)"><img
                                                src="/upload/{{ $item->options['image'] }}"
                                                class=" ls-is-cached lazyloaded"></a>
                                    </div>
                                    <div class="infosp">
                                        <div class="name-price">
                                            <div class="name-container">
                                                <a href="{{ url($item->options->product->type . '/' . $item->options->slug) }}"
                                                    class="product-item__name">{{ $item->name }} </a>
                                                <div class="cauhinh"> {{ $config->name }}</div>
                                            </div>
                                            <span>
                                                @if ($item->price)
                                                    {{ number_format($item->price, 0, ',', '.') }}₫
                                                <strike>{{ number_format($item->options['price_origin'], 0, ',', '.') }}₫</strike>
                                                @elseif($config->color->product->min_price)
                                                    {{ number_format($config->color->product->min_price, 0, ',', '.') }}₫
                                                @endif
                                            </span>
                                        </div>
                                        <div class="clearfix"></div>

                                        {{-- màu --}}
                                        <div class="choose-color">
                                            <aside class=""><span>Màu:

                                                </span>
                                                <div
                                                    style="background: {{ $item->options['color']->code }}; width: 22px; height: 19px; display: inline-block; margin-left: 8px;border-radius: 2px;">
                                                </div>
                                            </aside>
                                            <div class="choosenumber" id="qtt">
                                                <div class="input-group plus-minus-input">
                                                    {{-- <div class="input-group-button">
                                                        <button type="button" class="button hollow circle"
                                                            data-quantity="minus" data-field="quantity">
                                                            <i class="fa fa-minus" aria-hidden="true"
                                                                onclick="decreNum()"></i>
                                                        </button>
                                                    </div> --}}
                                                    {{-- <input class="input-group-field" type="number" name="quantity"
                                                        value="num"> --}}
                                                    <input type="number" id="qty" min="0" max="10"
                                                        value="{{ $item->qty }}"
                                                        onchange="return getQty(this, '{{ $item->rowId }}')" name="qty">
                                                    {{-- <div class="input-group-button">
                                                        <button type="button" class="button hollow circle"
                                                            data-quantity="plus" data-field="quantity">
                                                            <i class="fa fa-plus" aria-hidden="true"
                                                                ></i>
                                                        </button>
                                                    </div> --}}

                                                    {{-- BTN XÓA --}}
                                                    <button class="btn-del-item"
                                                        onclick="window.location.href='{{ route('cart.remove', $item->rowId) }}'"><i
                                                            class="fas fa-times"></i>
                                                        Xóa
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- sp khuyên mai --}}
                                    @if ($item->options['product']->gift->count() > 0)
                                        <div class="area_promotion zero">
                                            <div class="title-promotion">
                                                <p class="title"><i class="fas fa-gift" style="color: #0159a0"></i> Sản phẩm
                                                    khuyến mãi</p>
                                                <div class="btn-show-hide">
                                                    <button id="hide_{{ $keyitem }}"
                                                        onclick='hideItem("{{ $keyitem }}" , "hide_{{ $keyitem }}")'>Hiển thị</button>
                                                </div>
                                            </div>

                                            <div class="hieu_{{ $keyitem }}" style="display: none;">
                                                @foreach ($item->options['product']->gift as $key => $gift)
                                                    <div class="st-promoProduct__item"><label class="img"><img
                                                                src="/upload/{{ $gift->products->picture }}"
                                                                alt="{{ $gift->name }}">
                                                        </label>
                                                        <div class="info">
                                                            <div class="top"><a href="javascript:void(0)"
                                                                    class="text-decoration-none"
                                                                    style="color: #5d5d5d"><span class="name">Tặng ngay
                                                                        {{ $gift->name }}</span><span class="name"
                                                                        style="font-weight:600;color:#000">,
                                                                        {{ number_format($gift->price, 0, ',', '.') }}₫</span></a>
                                                            </div>
                                                            <div class="center">
                                                                <div class="re-price-strike mr-3">
                                                                    {{ number_format($gift->price, 0, ',', '.') }}₫
                                                                </div>
                                                                <div class="re-price re-red ">
                                                                    0₫
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                </li>
                            @endforeach
                        </ul>
                        <div class="area-total">
                            <div class="total-price"><strong>Tổng
                                    tiền:</strong><strong id="total-card-first"> {{ Cart::total() }}₫</strong></div>
                        </div>
                        <form class="form-customer" action="{{ route('order.create') }}" method="post">
                            @csrf
                            @foreach (Cart::content() as $row)
                                <input type="hidden" value="{{ $row->options['config'] }}" name="list_config[]">
                                <input type="hidden" value="{{ $row->qty }}" name="list_qty[]">
                                <input type="hidden" value="{{ $row->options['promotion_id'] }}" name="list_promotion[]">
                            @endforeach

                            <div class="infor-customer">
                                <h4>THÔNG TIN KHÁCH HÀNG:</h4>
                                <div class="sex-customer">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" id="anh" name="gender" value="Anh"
                                            checked {{ old('gender') == 'Anh' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="anh">Anh</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" id="chi" name="gender" value="Chị"
                                            {{ old('gender') == 'Chị' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="chi">Chị</label>
                                    </div>
                                    @error('gender')
                                        <div class="text text-danger">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="fillinform">
                                    <div class="row">
                                        {{-- Tên --}}
                                        <div class="col-md-12">
                                            <div class="fillname"><input placeholder="Họ và Tên" maxlength="50" name="name"
                                                    class="capitalize untouched pristine required"
                                                    value="{{ old('name') }}">
                                                @error('name')
                                                    <div class="text text-danger">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>

                                        {{-- email --}}
                                        <div class="col-md-6">
                                            <div class="fillname"><input placeholder="Email" type="email" name="email" class="untouched pristine required" value="{{ old('email') }}">
                                                @error('email')
                                                    <div class="text text-danger">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>

                                        {{-- sdt --}}
                                        <div class="col-md-6">
                                            <div class="fillname"><input placeholder="Số điện thoại" type="number"
                                                    name="phone_number" maxlength="10" class="untouched pristine required"
                                                    value="{{ old('phone_number') }}">
                                                @error('phone_number')
                                                    <div class="text text-danger">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>

                                    </div>

                                </div>
                            </div>
                            <div class="choosegetgoods">
                                <h4>Chọn cách thức nhận hàng:</h4>
                                <ul class="nav nav-tabs" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" data-toggle="tab" href="#tabs-1"
                                            onclick="return getTab('giao-hang')" role="tab">Giao hàng tận
                                            nơi</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-toggle="tab" href="#tabs-2"
                                            onclick="return getTab('sieu-thi')" role="tab">Nhận tại siêu thị</a>
                                    </li>
                                     <li class="nav-item">
                                        <a class="nav-link" data-toggle="tab" href="#tabs-3"
                                            onclick="return getTab('dia-chi-nuoc-ngoai')" role="tab">Địa chỉ nước ngoài</a>
                                    </li>

                                    <script>
                                        function getTab(address) {
                                            $.ajax({
                                                url: "{{ route('cart.get-dom-receive') }}",
                                                type: 'GET',
                                                cache: false,
                                                data: {
                                                    address: address
                                                },
                                                success: function(data) {
                                                    $('#content-tab').html(data);
                                                },
                                                error: function() {
                                                    console.log("Có lỗi");
                                                }
                                            });
                                        }

                                        function getDistrict(theForm) {
                                            var id = theForm.value;
                                            $.ajax({
                                                url: "{{ route('installment.getdistrict') }}",
                                                type: 'GET',
                                                cache: false,
                                                data: {
                                                    idCity: id
                                                },
                                                success: function(data) {

                                                    $('#list_district').html(data);

                                                },
                                                error: function() {
                                                    console.log("Có lỗi");
                                                }
                                            });
                                        }

                                        function getWard(theForm) {
                                            var id = theForm.value;
                                            $.ajax({
                                                url: "{{ route('installment.getWard') }}",
                                                type: 'GET',
                                                cache: false,
                                                data: {
                                                    idDistrict: id
                                                },
                                                success: function(data) {
                                                    if(data == ''){
                                                        $('.div_phuong').hide();
                                                    }else{
                                                       $('#list_ward').html(data); 
                                                    }
                                                },
                                                error: function() {
                                                    console.log("Có lỗi");
                                                }
                                            });
                                        }

                                    </script>

                                </ul>

                                <!-- Tab panes -->
                                <div class="tab-content" id="content-tab">
                                    <div class="tab-pane active" id="tabs-1" role="tabpanel">
                                        <div class="choose-content current">
                                            <div class="deli-address">
                                                <p>Chọn địa chỉ của bạn</p>
                                                <div class="div_tp">
                                                    <div class="select ">
                                                        <select class="btn-click" onchange="return getDistrict(this)"
                                                            name="city_id" id="slct1">
                                                            <option value="0">Chọn Tỉnh / Thành phố</option>
                                                            @foreach ($listCity as $city)
                                                                <option value="{{ $city->id }}">
                                                                    {{ $city->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        @error('city_id')
                                                            <div class="text text-danger">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                </div>
                                                <div class="div_quan">
                                                    <div class="select">
                                                        <select class="btn-click" name="district_id" id="list_district"
                                                            onchange="return getWard(this)">
                                                            <option selected="" disabled="">Quận / Huyện</option>
                                                        </select>
                                                        @error('district_id')
                                                            <div class="text text-danger">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                </div>
                                                <div class="div_phuong">
                                                    <div class="select"><select class="btn-click" name="ward_id"
                                                            id="list_ward">
                                                            <option selected="" disabled="">Phường / Xã</option>
                                                        </select></div>
                                                </div>
                                                <div class="filladdress select"><input placeholder="Số nhà, tên đường"
                                                        maxlength="255" name="address"
                                                        class="btn-click untouched pristine required">
                                                    @error('address')
                                                        <div class="text text-danger">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>
                                            <div class="anotheroption">
                                                <div class="form-group">
                                                    <label for="exampleFormControlTextarea1">Yêu cầu khác ( Không bắt
                                                        buộc)</label>
                                                    <textarea class="form-control" id="exampleFormControlTextarea1"
                                                        rows="3"></textarea>
                                                    @error('note')
                                                        <div class="text text-danger">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>
                                           
                                            
                                        </div>
                                        <div class="pt-3 pttt">
                                          <h4>PHƯƠNG THỨC THANH TOÁN:</h4>                           <div class="form-check form-switch">
                                            <input class="form-check-input" type="radio" id="cod" name="payment" value="Thanh toán khi giao hàng(COD)" checked>
                                            <label class="form-check-label" for="cod">Thanh toán khi giao hàng(COD)</label>
                                        </div>
                                        <!-- <div class="form-check form-switch">
                                             <input class="form-check-input" type="radio" id="ck" name="payment" value="Chuyển khoản qua ngân hàng">
                                             <label class="form-check-label" for="ck">Chuyển khoản qua ngân hàng</label>
                                        </div>-->
                                    
                                    
                                        <article class="d-none">
                                    
                                        </article>
                                        <article class="d-none">
                                                <div class="text-center" style="font-size:17px">Thông tin ngân hàng</div>
        <p>Ngân hàng: Ngân hàng Vietcombank</p>
        <p>Tên tài khoản: Lê Thị Thu Hương</p>
        <p>Số tài khoản: 0041000188186</p>
        <hr>
        <p>Ngân hàng: Ngân hàng Techcombank</p>
        <p>Tên tài khoản: Trần Nam Thanh</p>
        <p>Số tài khoản: 19027558217037</p>
        <hr>
        <p>Ngân hàng: Ngân hàng MB Bank</p>
        <p>Tên tài khoản: Lê Thị Thu Hương</p>
        <p>Số tài khoản: 0942191368</p>
        <hr>
        <p><strong>Cú pháp chuyển khoản:</strong> TT[dấu cách]Mã Đơn Hàng[dấu cách] SĐT</p>
        <small>Lưu ý: Mã đơn hàng sẽ hiển thị sau khi bạn đặt hàng thành công</small>
    </article>

                                          
                                          
                                        </div>
                                        
                                        
                                        <div class="pt-3 text-center">
                                            Nhân viên bán hàng sẽ liên hệ lại để xác nhận đơn hàng, trước khi gửi hàng
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="finaltotal">
                                <div class="totalmoney"><strong>Tổng tiền:</strong><strong
                                        id="total-card-second">{{ Cart::total() }}₫</strong>
                                </div>
                                <button onclick="this.form.submit(); this.disabled=true; this.value='Sending…'; " type="submit"><b
                                        style="text-transform:uppercase">Đặt
                                        hàng</b></button><small>Bạn có thể chọn hình thức thanh toán sau khi đặt
                                    hàng</small>
                            </div>

                        </form>

                    </div>
                </div>

                <div class="col-lg-3 pt-3 sticky-sibar">
                    <div class="card-support mt-4">
                        <div class="card-support-heading">
                            <h5 class="card-support-title">
                                CỘNG GIỎ HÀNG</h5>
                        </div>
                        <div class="card-support-body">
                            <div class="finaltotal stickki p-0">
                                <div class="totalmoney"><strong>Tạm
                                        tính:</strong><strong id="total-card-third">{{ Cart::total() }}₫</strong>
                                </div>
                                <div class="totalmoney "><strong>Khuyến mãi:</strong><strong>0₫ </strong></div>
                                <div class="totalmoney"><strong>Tổng
                                        tiền:</strong><strong id="total-card-four">{{ Cart::total() }}₫</strong>
                                </div>
                                <!--<button type="button" class=""><b style="text-transform:uppercase">TIẾN HÀNH ĐẶT-->
                                <!--        HÀNG</b></button><small>Bạn có thể chọn hình thức thanh toán sau khi đặt-->
                                <!--    hàng</small>-->
                            </div>
                        </div>
                    </div>

                    <div class="st-boxPromo-new d-none">
                        <div class="title">Chọn 1 trong {{ $promotions->count() }} khuyến mãi sau:</div>
                        <ul class="st-boxPromo__list">
                            {{-- @foreach (Cart::content() as $row)
                                <input type="hidden" value="{{ $row->options['config'] }}" name="list_config[]">
                                <input type="hidden" value="{{ $row->qty }}" name="list_qty[]">
                                <input type="hidden" value="{{ $row->options['promotion_id'] }}" name="list_promotion[]">
                            @endforeach --}}

                            @foreach ($promotions as $key => $promotion)
                                <li>
                                    <div class="radio">
                                        <input type="radio" id="promotion-{{ $promotion->id }}" name="promotion"
                                            value="{{ $promotion->id }}" {{ $key == 0 ? 'checked' : '' }}>
                                        <i class="fas fa-gift" style="color: #0159a0"></i>
                                        <label for="promotion-{{ $promotion->id }}"
                                            class="d-inline">{{ $promotion->name }}</label>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                </div>
            </div>
        </div>
        <script>
            $(document).on('click', '.map-point-sm', function() {
                var show = $(this).data('show');
                $(show).removeClass("hide");
            });
            jQuery(document).ready(function() {
                // This button will increment the value
                $('[data-quantity="plus"]').click(function(e) {
                    // Stop acting like a button
                    e.preventDefault();
                    // Get the field name
                    fieldName = $(this).attr('data-field');
                    // Get its current value
                    var currentVal = parseInt($('input[name=' + fieldName + ']').val());
                    // If is not undefined
                    if (!isNaN(currentVal)) {
                        // Increment
                        $('input[name=' + fieldName + ']').val(currentVal + 1);
                    } else {
                        // Otherwise put a 0 there
                        $('input[name=' + fieldName + ']').val(0);
                    }
                });
                // This button will decrement the value till 0
                $('[data-quantity="minus"]').click(function(e) {
                    // Stop acting like a button
                    e.preventDefault();
                    // Get the field name
                    fieldName = $(this).attr('data-field');
                    // Get its current value
                    var currentVal = parseInt($('input[name=' + fieldName + ']').val());
                    // If it isn't undefined or its greater than 0
                    if (!isNaN(currentVal) && currentVal > 0) {
                        // Decrement one
                        $('input[name=' + fieldName + ']').val(currentVal - 1);
                    } else {
                        // Otherwise put a 0 there
                        $('input[name=' + fieldName + ']').val(0);
                    }
                });
            });

        </script>
    @else
        <div class="container">
            <div class="row justify-content-md-center">
                <div class="col-lg-6">
                    <br>
                    <div class="middleCart">
                        <div class="cartempty"><i class="fas fa-shopping-cart"></i><span>Không có sản phẩm nào trong giỏ
                                hàng</span><a href="/" class="backhome">Về trang chủ</a>
                            <p>Khi cần trợ giúp vui lòng gọi <a href="tel:023636630888">0236 3663.888</a> hoặc <a
                                    href="tel:0931978999">0931.978.999</a> (7h30 - 22h)</p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    @endif

    <script>
        $('[name=tab]').each(function (i, d) {
            var p = $(this).prop('checked');
            //   console.log(p);
            if (p) {
                $('article').eq(i)
                    .addClass('on');
            }
        });

        $('[name=payment]').on('change', function () {
            var p = $(this).prop('checked');

            // $(type).index(this) == nth-of-type
            var i = $('[name=tab]').index(this);

            $('article').removeClass('on');
            $('article').eq(i).addClass('on');
        });
    </script>
@stop
@section('header')
    <title>Laptop rẻ - Laptop rẻ Đà Nẵng</title>
    <meta name="keywords" content="Laptop rẻ" />
    <meta name="news_keywords" content="Laptop rẻ" />
    <meta name="description" content="Laptop rẻ Đà Nẵng"/>
    <meta property="og:title" content="Laptop rẻ - Laptop rẻ Đà Nẵng" />
    <meta property="og:description" content="Laptop rẻ Đà Nẵng" />
    <meta property="og:image" content= "/templates/laptopre/assets/images/BannerHieuS.png" />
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
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy/danhmucsanpham.css">
    <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy/nhathongminh.css">
    <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy/trangchu.css">
    <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy/trangchunew.css">
    <link rel="stylesheet" href="/templates/laptopre/assets/css/legacy/thanhtoan.css">

    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.6.3/css/all.css" as="style"
        onload="this.onload=null;this.rel='stylesheet'"
        integrity="sha384-UHRtZLI+pbxtHCWp1t77Bi1L4ZtiqrqD80Kn4Z8NTSRyMA2Fd33n5dQ8lWUE00s/" crossorigin="anonymous">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.6.0/slick.js"></script>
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
        $('nav li').hover(function() {
            $('nav li:first-child').toggleClass("active");
        });

    </script>

    <script>
        function hideItem(id, id_nut) {
            if ($(".hieu_" + id).is(':visible')) {
                $(".hieu_" + id).hide();
                document.getElementById(id_nut).innerHTML = "Hiển thị";
            } else {
                $(".hieu_" + id).show();
                document.getElementById(id_nut).innerHTML = "Thu gọn";
            }
        }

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
     <style>
        .pttt article {

            display: none;
        }
        .pttt article p{
            margin-bottom:10px;
        }
        .pttt .form-check{
            padding: 10px 10px 10px 1.75rem;
            background: #f6f6f6;
            margin-bottom: 10px;
                border: 1px solid #e1e1e1;
        }
        .pttt article.on {
            display: block;
            background: #f6f6f6;
            padding: 5px 10px;
            border: 1px solid #e1e1e1;
            margin-top: 10px;
        }
    </style>
@stop
@section('dynamic')
    <script>
     dataLayer.push({
        'event': 'Event_Checkout',
        'remarketing_data': {      
           'ecomm_prodid': {!! rtrim($arr, ", ") !!}],
           'ecomm_totalvalue': {{ str_replace('.', '', Cart::total()) }}
        }
       });
    </script>
@endsection
