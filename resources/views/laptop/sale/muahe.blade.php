@extends('templates.laptop.master')

@section('header')
    <title>Siêu Sale Mùa Hè - Giá Sốc Công Nghệ Tại Thanh Hương</title>
    <meta name="description" content="Săn sale công nghệ lớn nhất mùa hè tại Thanh Hương Technology. Laptop, PC, phụ kiện giảm giá sâu, số lượng có hạn!"/>
    <meta property="og:image" content="{{ url('/templates/laptopre/assets/images/muahe/banner-chinh.jpg') }}" />
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
    <meta property="og:locale" content="vi_VN" />
    <meta property="og:type" content="website" />

    <link href='https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css">

    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/muahe.css') }}">
    <style>
        html, .footer{
            background: #f1f5f9;
        }
    </style>
@stop

@section('content')
<h1 class="sr-only">Siêu Sale Mùa Hè - Ưu Đãi Công Nghệ Thanh Hương Technology</h1>
@php
    use Illuminate\Support\Str;

    // Đảm bảo luôn có giá trị trước khi dùng trong các closure use() bên dưới
    $flashsale_end = $flashsale_end ?? date('Y-m-d 23:59:59', strtotime('+1 day'));

    /* =====================================================
       CHUẨN HOÁ DỮ LIỆU: mỗi danh mục là 1 SECTION RIÊNG,
       không gộp chung 1 lưới duy nhất nữa.
       Lưu ý: $config->beauty_param được giữ NGUYÊN HTML gốc
       (CPU, RAM, Card đồ họa, AI...) để hiển thị trực tiếp trên card.
    ===================================================== */

    // Ảnh minh hoạ phụ trên card, phân theo NHÓM sản phẩm
    $anhPhuTheoNhom = [
        'laptop-moi' => '/templates/laptopre/assets/images/muahe/badge-laptop.png',
        'pc-laprap'  => '/templates/laptopre/assets/images/muahe/badge-laprap.png',
        'pc-dongbo'  => '/templates/laptopre/assets/images/muahe/badge-dongbo.png',
        'man-hinh'   => '/templates/laptopre/assets/images/muahe/badge-manhinh.png',
        'van-phong'  => '/templates/laptopre/assets/images/muahe/badge-vanphong.png',
        'phan-mem'   => '/templates/laptopre/assets/images/muahe/badge-phanmem.png',
    ];

    // Banner riêng cho từng section - ảnh ngang giới thiệu chương trình sale của danh mục đó
    // (đặt ảnh thật vào các đường dẫn dưới đây, tỉ lệ khuyến nghị ~1200x200)
    $bannerTheoSection = [
        'laptop-moi' => '/templates/laptopre/assets/images/muahe/banner-laptop.jpg',
        'pc-laprap'  => '/templates/laptopre/assets/images/muahe/banner-may-ban.jpg',
        'pc-dongbo'  => '/templates/laptopre/assets/images/muahe/banner-section-dongbo.jpg',
        'van-phong'  => '/templates/laptopre/assets/images/muahe/banner-section-vanphong.jpg',
        'man-hinh'   => '/templates/laptopre/assets/images/muahe/banner-section-manhinh.jpg',
        'phan-mem'   => '/templates/laptopre/assets/images/muahe/banner-section-phanmem.jpg',
    ];

    // Tiêu đề + icon hiển thị đầu mỗi section
    $tieuDeTheoSection = [
        'laptop-moi' => ['title' => 'Laptop Mới - Trả Góp 0%',        'icon' => 'fas fa-laptop'],
        'pc-laprap'  => ['title' => 'PC Lắp Ráp - Ưu Đãi Khủng',      'icon' => 'fas fa-sync-alt'],
        'pc-dongbo'  => ['title' => 'PC Đồng Bộ - Ưu Đãi Khủng',      'icon' => 'fas fa-desktop'],
        'van-phong'  => ['title' => 'Thiết Bị Văn Phòng - Giảm Sâu',  'icon' => 'fas fa-print'],
        'man-hinh'   => ['title' => 'Màn Hình - Chỉ Từ 1.350K',       'icon' => 'fas fa-tv'],
        'phan-mem'   => ['title' => 'Phần Mềm Bản Quyền - Giảm 10%',  'icon' => 'fas fa-shield-alt'],
    ];

    $chuanHoa = function ($sp, string $nhom, string $trangThai) use ($anhPhuTheoNhom) {
        if ($sp->color->count() == 0) return null;
        $config = $sp->color->first()->config->where('active', 1)->first();
        if (!$config) return null;

        $gia   = (float) $config->price;
        $giaKM = (float) $config->price_promotion;
        $giam  = $gia > $giaKM ? round((($gia - $giaKM) / $gia) * 100) : 0;

        $brandParam = $sp->parameter->where('slug_name', 'hang-san-xuat')->first();

        return (object) [
            'id'           => $sp->id,
            'ten'          => $sp->name,
            'anh'          => $sp->picture,
            'anh_phu'      => $anhPhuTheoNhom[$nhom] ?? null,
            'link'         => route('laptop.laptop.detail', [$sp->type, $sp->slug]),
            'gia'          => $gia,
            'gia_km'       => $giaKM,
            'giam_gia'     => $giam,
            'nhom'         => $nhom,
            'trang_thai'   => $trangThai,
            'beauty_param' => $config->noibat_param ?? null,
            'ten_hang'     => $brandParam->slug_value ?? null,
            'brand_slug'   => $brandParam ? Str::slug($brandParam->slug_value) : null,
            'logo_hang'    => @$brandParam->icon ? '/upload/' . $brandParam->icon : null,
        ];
    };

    // Chuẩn hoá riêng từng nhóm sản phẩm - mỗi nhóm 1 collection độc lập cho 1 section
    $dsLaptop   = collect($new_products)->map(function ($sp) use ($chuanHoa) { return $chuanHoa($sp, 'laptop-moi', 'Trả góp 0%'); })->filter()->values();
    $dsLaprap   = collect($laprap_products)->map(function ($sp) use ($chuanHoa) { return $chuanHoa($sp, 'pc-laprap', 'Ưu đãi khủng'); })->filter()->values();
    $dsDongbo   = collect($dongbo_products)->map(function ($sp) use ($chuanHoa) { return $chuanHoa($sp, 'pc-dongbo', 'Ưu đãi khủng'); })->filter()->values();
    $dsVanPhong = collect($device_products)->map(function ($sp) use ($chuanHoa) { return $chuanHoa($sp, 'van-phong', 'Giảm giá sâu'); })->filter()->values();
    $dsManHinh  = collect($manhinh_products)->map(function ($sp) use ($chuanHoa) { return $chuanHoa($sp, 'man-hinh', 'Chỉ từ 1.350k'); })->filter()->values();
    $dsPhanMem  = collect($phanmem_products)->map(function ($sp) use ($chuanHoa) { return $chuanHoa($sp, 'phan-mem', 'Giảm 10% toàn bộ'); })->filter()->values();

    // Danh sách section sẽ render tuần tự, bỏ qua section nào không có sản phẩm.
    // 'co_loc_hang' = true CHỈ bật cho section Laptop theo đúng yêu cầu.
    $danhSachSection = collect([
        ['nhom' => 'laptop-moi', 'ds' => $dsLaptop,   'co_loc_hang' => true],
        ['nhom' => 'pc-laprap',  'ds' => $dsLaprap,   'co_loc_hang' => false],
        ['nhom' => 'pc-dongbo',  'ds' => $dsDongbo,   'co_loc_hang' => false],
        ['nhom' => 'van-phong',  'ds' => $dsVanPhong, 'co_loc_hang' => false],
        ['nhom' => 'man-hinh',   'ds' => $dsManHinh,  'co_loc_hang' => false],
        ['nhom' => 'phan-mem',   'ds' => $dsPhanMem,  'co_loc_hang' => false],
    ])->filter(function ($s) { return $s['ds']->count() > 0; })->values();

    $thoiGianKetThuc = $flashsale_end;
@endphp

<div class="sale-wrapper">

    {{-- BANNER KHUYẾN MÃI - PHẦN NỔI BẬT NHẤT TRANG --}}
    <a href="#" class="sale-hero">
        <picture>
            <source media="(max-width: 768px)" srcset="/templates/laptopre/assets/images/muahe/banner-mobile.jpg">
            <img src="/templates/laptopre/assets/images/muahe/banner-chinh.jpg" alt="Banner Sale Mùa Hè">
        </picture>
    </a>

    {{-- THANH QUYỀN LỢI CHẠY NGANG --}}
    <div class="sale-perks">
        <div class="sale-perks-track">
            @for ($i = 0; $i < 2; $i++)
                <span><i class="fas fa-shipping-fast"></i> Miễn phí vận chuyển toàn quốc</span>
                <span><i class="fas fa-credit-card"></i> Trả góp 0% lãi suất</span>
                <span><i class="fas fa-shield-alt"></i> Bảo hành chính hãng</span>
                <span><i class="fas fa-undo-alt"></i> Đổi trả trong 7 ngày</span>
                <span><i class="fas fa-headset"></i> Hỗ trợ 24/7</span>
                <span><i class="fas fa-tags"></i> Bao giá rẻ toàn thị trường</span>
                <span><i class="fas fa-tools"></i> Hỗ trợ kỹ thuật trọn đời</span>
                <span><i class="fas fa-broom"></i> Vệ sinh, bảo dưỡng miễn phí định kỳ</span>
                <span><i class="fas fa-gift"></i> Quà tặng và ưu đãi chính hãng</span>
                <span><i class="fas fa-file-invoice"></i> Xuất hóa đơn VAT đầy đủ</span>
                <span><i class="fas fa-headset"></i> Hỗ trợ kỹ thuật 24/7</span>
            @endfor
        </div>
    </div>

    <div class="container">

        {{-- DẢI FLASH SALE + ĐẾM NGƯỢC --}}
        <div class="sale-flash-strip">
            <div class="sale-flash-left">
                <i class="fas fa-bolt"></i>
                <div>
                    <strong>FLASH SALE GIẢI NHIỆT</strong>
                    <small>Giá sốc trong thời gian giới hạn</small>
                </div>
            </div>
            <div class="sale-countdown" id="saleCountdown">
                <div class="sale-cd-box" data-unit="d">00</div><span>:</span>
                <div class="sale-cd-box" data-unit="h">00</div><span>:</span>
                <div class="sale-cd-box" data-unit="m">00</div><span>:</span>
                <div class="sale-cd-box" data-unit="s">00</div>
                <span class="d-none" id="saleFlashEndTime">{{ $thoiGianKetThuc }}</span>
            </div>
        </div>

        {{-- CÁC SECTION SẢN PHẨM - MỖI DANH MỤC 1 SECTION RIÊNG --}}
        @foreach($danhSachSection as $section)
            @php
                $nhom    = $section['nhom'];
                $ds      = $section['ds'];
                $info    = $tieuDeTheoSection[$nhom] ?? ['title' => $nhom, 'icon' => 'fas fa-tag'];
                $banner  = $bannerTheoSection[$nhom] ?? null;
                $gridId  = 'sale-grid-' . $nhom;
            @endphp
            <section class="sale-section" id="section-{{ $nhom }}" data-section="{{ $nhom }}">

                @if($banner)
                    <div class="sale-section-banner">
                        <img src="{{ $banner }}" alt="{{ $info['title'] }}" loading="lazy">
                    </div>
                @endif

                <div class="sale-section-head">
                    <h2 class="sale-section-title"><i class="{{ $info['icon'] }}"></i> {{ $info['title'] }}</h2>
                    <span class="sale-section-count">{{ $ds->count() }} sản phẩm</span>
                </div>

                @if($section['co_loc_hang'] && isset($brand_laptop) && $brand_laptop->count())
                    {{-- Bộ lọc theo hãng sản xuất - chỉ có ở section Laptop.
                         Click 1 lần: active lọc theo hãng đó. Click lại lần 2: bỏ lọc, hiện lại tất cả. --}}
                    <div class="sale-brand-filter" data-target-grid="{{ $gridId }}">
                        @foreach($brand_laptop as $brand)
                            @php $mhLogo = th_brand_chip_logo($brand, $brand_laptop); @endphp
                            <button type="button" class="sale-brand-pill" data-brand="{{ Str::slug($brand->slug) }}">
                            <img alt="{{ $brand->name ?? '' }}" loading="lazy" src="{{ $mhLogo ?: '/upload/' . $brand->image_logo }}" style="height: 22px; width: auto; max-width: 84px; object-fit: contain;">
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="sale-grid" id="{{ $gridId }}">
                    @foreach($ds as $sp)
                        @include('laptop.sale.san-pham-card', ['sp' => $sp])
                    @endforeach
                </div>

                <div class="sale-empty d-none" data-empty-for="{{ $gridId }}">
                    <i class="fas fa-box-open"></i>
                    <p>Không tìm thấy sản phẩm phù hợp</p>
                </div>

                @if($ds->count() > 8)
                    <div class="sale-load-more">
                        <button type="button" class="sale-btn-more" data-target="{{ $gridId }}">
                            Xem thêm sản phẩm <i class="fas fa-angle-down"></i>
                        </button>
                    </div>
                @endif
            </section>
        @endforeach

        {{-- THỂ LỆ CHƯƠNG TRÌNH --}}
        <div class="sale-terms" id="sec-thele">
            <h3><i class="fas fa-bullhorn"></i> Thể Lệ Chương Trình Sale Mùa Hè</h3>
            <p>Chào đón mùa hè rực rỡ, Thanh Hương Technology tung ra hàng ngàn khuyến mãi sập sàn. Mua sắm cực đã, nhận ngay quà xịn sò bảo vệ bạn khỏi nắng hè gay gắt. Click xem ngay!</p>
            <button type="button" class="sale-btn-readmore" data-toggle="modal" data-target="#saleTermsModal">
                Xem Chi Tiết Thể Lệ
            </button>
        </div>
        
        <div class="mt-3">
            <a href="/cau-hoi-thuong-gap/thu-cu-doi-moi-toi-ngay-laptoprevn-thu-mua-laptop" target="_blank"><img alt="Thu mua laptop cũ" loading="lazy" src="/storage/photos/1/bai-viet/thu-mua-laptop-cu/Artboard-4.png" width="100%" /></a>
        </div>
        <div class="mt-3">
            <a href="/cau-hoi-thuong-gap/re-hon-hoan-tien" target="_blank"><img alt="Chương trình khuyến mãi mùa hè" loading="lazy" src="/storage/photos/1/H%C3%8CNH%20%E1%BA%A2NH%20C%E1%BB%ACA%20H%C3%80NG/penner/the%20new%20(1351%20%C3%97%20356%20px).png" width="100%" /></a>
        </div>
        <div class="mt-3">
            <a href="/cau-hoi-thuong-gap/chinh-sach-dac-quyen-cho-thanh-vien-vip-uu-dai-len-toi-1-300-000-vnd-va-tich-diem-thanh-vien-thanh-huong-technology" target="_blank"><img alt="Ưu đãi thanh toán" loading="lazy" src="/storage/photos/1/HÌNH ẢNH CỬA HÀNG/penner/Thanh Toán/Black Gold Luxury Prom Night Party Event Ticket.png" width="100%" /></a>
        </div>
    </div>
</div>

{{-- MODAL THỂ LỆ --}}
<div class="modal fade" id="saleTermsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-file-alt mr-2"></i> Chi Tiết Chương Trình Khuyến Mãi</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body p-4">
                <p>Đang cập nhật thể lệ chương trình...</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary px-5" data-dismiss="modal" style="border-radius: 30px;">Đóng</button>
            </div>
        </div>
    </div>
</div>

{{-- Đã bỏ nút "Lên đầu trang" (position:fixed) theo yêu cầu hạn chế dùng fixed,
     tránh chồng lấn với header và khung chat (Messenger/Zalo) tích hợp trên site. --}}

<script>
    // Cấu hình được truyền từ Blade sang JS thuần
    window.SALE_CONFIG = {
        itemsPerLoad: 8
    };
</script>
{{-- jQuery & Bootstrap JS đã nạp ở layout --}}
<script defer>
    (function () {
        'use strict';

        var SO_SAN_PHAM_MOI_LAN = 4;

        document.addEventListener('DOMContentLoaded', function () {
            initDemNguoc();
            initCacSection();
            initLocHangSanXuat();
        });

        /* =========================================================
        1. ĐẾM NGƯỢC FLASH SALE
        ========================================================= */
        function initDemNguoc() {
            var elEndTime = document.getElementById('saleFlashEndTime');
            if (!elEndTime) return;

            var endTime = new Date(elEndTime.textContent.trim().replace(/-/g, '/')).getTime();
            var boxD = document.querySelector('.sale-cd-box[data-unit="d"]');
            var boxH = document.querySelector('.sale-cd-box[data-unit="h"]');
            var boxM = document.querySelector('.sale-cd-box[data-unit="m"]');
            var boxS = document.querySelector('.sale-cd-box[data-unit="s"]');

            function capNhat() {
                var now = new Date().getTime();
                var conLai = endTime - now;

                if (conLai <= 0) {
                    [boxD, boxH, boxM, boxS].forEach(function (el) { if (el) el.textContent = '00'; });
                    return;
                }

                var d = Math.floor(conLai / (1000 * 60 * 60 * 24));
                var h = Math.floor((conLai % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                var m = Math.floor((conLai % (1000 * 60 * 60)) / (1000 * 60));
                var s = Math.floor((conLai % (1000 * 60)) / 1000);

                if (boxD) boxD.textContent = padSo(d);
                if (boxH) boxH.textContent = padSo(h);
                if (boxM) boxM.textContent = padSo(m);
                if (boxS) boxS.textContent = padSo(s);
            }

            capNhat();
            setInterval(capNhat, 1000);
        }

        function padSo(so) {
            return so.toString().padStart(2, '0');
        }

        /* =========================================================
        2. PHÂN TRANG "XEM THÊM" - ĐỘC LẬP CHO TỪNG SECTION
        ========================================================= */
        function initCacSection() {
            var luoiSanPham = document.querySelectorAll('.sale-grid');

            luoiSanPham.forEach(function (grid) {
                grid._trangThai = { soLuongHienThi: SO_SAN_PHAM_MOI_LAN };
                capNhatHienThi(grid);
            });

            document.querySelectorAll('.sale-btn-more').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var gridId = btn.getAttribute('data-target');
                    var grid = document.getElementById(gridId);
                    if (!grid || !grid._trangThai) return;

                    grid._trangThai.soLuongHienThi += SO_SAN_PHAM_MOI_LAN;
                    capNhatHienThi(grid);
                });
            });
        }

        function capNhatHienThi(grid) {
            var trangThai = grid._trangThai || { soLuongHienThi: SO_SAN_PHAM_MOI_LAN };
            var tatCaThe = Array.prototype.slice.call(grid.querySelectorAll('.sale-card'));

            // Chỉ tính những thẻ đang khớp bộ lọc hãng (nếu section có bộ lọc)
            var phuHop = tatCaThe.filter(function (the) { return the.dataset.matchBrand !== '0'; });

            tatCaThe.forEach(function (the) { the.classList.remove('is-visible'); });

            var hienThi = phuHop.slice(0, trangThai.soLuongHienThi);
            hienThi.forEach(function (the) { the.classList.add('is-visible'); });

            var btnMore = document.querySelector('.sale-btn-more[data-target="' + grid.id + '"]');
            if (btnMore) {
                btnMore.parentElement.style.display = (hienThi.length >= phuHop.length) ? 'none' : '';
            }

            var elEmpty = document.querySelector('.sale-empty[data-empty-for="' + grid.id + '"]');
            if (elEmpty) {
                elEmpty.classList.toggle('d-none', phuHop.length > 0);
            }
        }

        function xemLaiTuDau(grid) {
            if (grid._trangThai) {
                grid._trangThai.soLuongHienThi = SO_SAN_PHAM_MOI_LAN;
            }
            capNhatHienThi(grid);
        }

        /* =========================================================
        3. LỌC THEO HÃNG SẢN XUẤT (RIÊNG SECTION LAPTOP)
           Click 1 lần vào 1 hãng -> active, chỉ hiện đúng hãng đó.
           Click lại lần 2 vào chính hãng đang active -> deactive,
           quay lại hiện toàn bộ laptop.
        ========================================================= */
        function initLocHangSanXuat() {
            document.querySelectorAll('.sale-brand-filter').forEach(function (thanhLoc) {
                var gridId = thanhLoc.getAttribute('data-target-grid');
                var grid = document.getElementById(gridId);
                if (!grid) return;

                var cacPill = Array.prototype.slice.call(thanhLoc.querySelectorAll('.sale-brand-pill'));

                cacPill.forEach(function (pill) {
                    pill.addEventListener('click', function () {
                        var dangActive = pill.classList.contains('active');

                        cacPill.forEach(function (p) { p.classList.remove('active'); });

                        if (!dangActive) {
                            pill.classList.add('active');
                        }
                        // Nếu pill vừa click đang active trước đó (click lần 2) -> đã bỏ active ở trên -> hiện lại tất cả

                        var hangDangChon = pill.classList.contains('active') ? pill.getAttribute('data-brand') : null;
                        var theSanPham = grid.querySelectorAll('.sale-card');

                        theSanPham.forEach(function (the) {
                            var khop = !hangDangChon || the.getAttribute('data-brand') === hangDangChon;
                            the.dataset.matchBrand = khop ? '1' : '0';
                        });

                        xemLaiTuDau(grid);
                    });
                });
            });
        }
    })();
</script>
@stop