@extends('templates.laptop.master')

@section('header')
    <title>Trăng Tròn Deal Ngọt - Sale Mùa Trung Thu Tại Thanh Hương</title>
    <meta name="description" content="Đón Trung Thu rực rỡ với ưu đãi đặc biệt từ Thanh Hương Technology. Giảm giá theo khung giờ tối, mua online - Trăng tròn deal ngọt!"/>
    <meta property="og:image" content="{{ url('/templates/laptopre/assets/images/trungthu/banner-chinh.jpg') }}" />
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
    <meta property="og:locale" content="vi_VN" />
    <meta property="og:type" content="website" />

    <link href='https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css">

    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/trungthu.css') }}">
    <style>
        body{
            background: linear-gradient(180deg, var(--tt-bg) 0%, var(--tt-bg-light) 50%, var(--tt-bg) 100%);
        }
    </style>
@stop

@section('content')
<h1 class="sr-only">Khuyến Mãi Trung Thu - Thanh Hương Technology</h1>
@php
    use Illuminate\Support\Str;

    // Đảm bảo luôn có giá trị trước khi dùng
    $flashsale_end = $flashsale_end ?? date('Y-m-d 23:59:59', strtotime('+1 day'));

    // =====================================================
    // CHUẨN HOÁ DỮ LIỆU: gộp nguồn sản phẩm về 1 định dạng
    // =====================================================

    // Ảnh minh hoạ phụ trên card, phân theo NHÓM sản phẩm
    $anhPhuTheoNhom = [
        'banh-trung-thu' => '/templates/laptopre/assets/images/trungthu/badge-banh.png',
        'trai-cay'        => '/templates/laptopre/assets/images/trungthu/badge-traicay.png',
        'do-uong'         => '/templates/laptopre/assets/images/trungthu/badge-douong.png',
        'ke-trang-tri'    => '/templates/laptopre/assets/images/trungthu/badge-ketrangtri.png',
    ];

    $chuanHoa = function ($sp, string $nhom, string $trangThai, bool $laFlashSale = false) use ($anhPhuTheoNhom, $flashsale_end) {
        if ($sp->color->count() == 0) return null;
        $config = $sp->color->first()->config->where('active', 1)->first();
        if (!$config) return null;

        $gia   = (float) $config->price;
        $giaKM = (float) $config->price_promotion;
        $giam  = $gia > $giaKM ? round((($gia - $giaKM) / $gia) * 100) : 0;

        $brandParam = $sp->parameter->where('slug_name', 'hang-san-xuat')->first();

        return (object) [
            'id'            => $sp->id,
            'ten'           => $sp->name,
            'anh'           => $sp->picture,
            'anh_phu'       => $anhPhuTheoNhom[$nhom] ?? null,
            'link'          => route('laptop.laptop.detail', [$sp->type, $sp->slug]),
            'gia'           => $gia,
            'gia_km'        => $giaKM,
            'giam_gia'      => $giam,
            'nhom'          => $nhom,
            'trang_thai'    => $trangThai,
            'beauty_param'  => $config->noibat_param ?? null,
            'la_flashsale'  => $laFlashSale,
            'ten_hang'      => $brandParam->slug_value ?? null,
            'logo_hang'     => @$brandParam->icon ? '/upload/'. $brandParam->icon : null,
            'flashsale_end' => $laFlashSale ? ($flashsale_end ?? date('Y-m-d 23:59:59', strtotime('+1 day'))) : null,
        ];
    };

    $danhSachSanPham = collect();

    foreach ($new_products as $sp) {
        $item = $chuanHoa($sp, 'laptop-moi', 'Trả góp 0%');
        if ($item) $danhSachSanPham->push($item);
    }
    foreach ($laprap_products as $sp) {
        $item = $chuanHoa($sp, 'pc-laprap', 'Ưu đãi khủng');
        if ($item) $danhSachSanPham->push($item);
    }
    foreach ($dongbo_products as $sp) {
        $item = $chuanHoa($sp, 'pc-dongbo', 'Ưu đãi khủng');
        if ($item) $danhSachSanPham->push($item);
    }
    foreach ($device_products as $sp) {
        $item = $chuanHoa($sp, 'van-phong', 'Giảm giá sâu');
        if ($item) $danhSachSanPham->push($item);
    }
    foreach ($manhinh_products as $sp) {
        $item = $chuanHoa($sp, 'man-hinh', 'Chỉ từ 1350k');
        if ($item) $danhSachSanPham->push($item);
    }
    foreach ($phanmem_products as $sp) {
        $item = $chuanHoa($sp, 'phan-mem', 'Giảm 10% toàn bộ');
        if ($item) $danhSachSanPham->push($item);
    }

    // Loại trùng theo id
    $danhSachSanPham = $danhSachSanPham->unique('id')->values();

    $tongSanPham   = $danhSachSanPham->count();
    $demLaptopMoi  = $danhSachSanPham->where('nhom', 'laptop-moi')->count();
    $demLaprap     = $danhSachSanPham->where('nhom', 'pc-laprap')->count();
    $demDongbo     = $danhSachSanPham->where('nhom', 'pc-dongbo')->count();
    $demDevice     = $danhSachSanPham->where('nhom', 'van-phong')->count();
    $demManhinh    = $danhSachSanPham->where('nhom', 'man-hinh')->count();
    $demPhanmem    = $danhSachSanPham->where('nhom', 'phan-mem')->count();

    $thoiGianKetThuc = $flashsale_end ?? date('Y-m-d 23:59:59', strtotime('+1 day'));

    // =====================================================
    // CẤU HÌNH KHUNG GIỜ VÀNG (18h-22h)
    // =====================================================
    $khungGioVang = [
        [
            'gio'       => '18:00 - 19:00',
            'giam_gia'  => 'Giảm 15%',
            'mau'       => 'start',
        ],
        [
            'gio'       => '19:00 - 20:00',
            'giam_gia'  => 'Giảm 20%',
            'mau'       => 'peak',
        ],
        [
            'gio'       => '20:00 - 21:00',
            'giam_gia'  => 'Giảm 25%',
            'mau'       => 'peak',
        ],
        [
            'gio'       => '21:00 - 22:00',
            'giam_gia'  => 'Giảm 30%',
            'mau'       => 'max',
        ],
    ];
@endphp

{{-- SỬA: Đổi từ .tt-wrapper thành .tt-page-wrapper để bao phủ cả header và footer --}}
<div class="tt-page-wrapper">

    {{-- BANNER CHÍNH - TRANH TRAN TRON --}}
    <a href="#" class="tt-hero">
        <picture>
            <source media="(max-width: 768px)" srcset="https://sondat.vn/upload/data/images/2024/trung-thu-son-dat-1t.png">
            <img loading="lazy" src="https://sondat.vn/upload/data/images/2024/trung-thu-son-dat-1t.png" alt="Trăng Tròn Deal Ngọt - Sale Mùa Trung Thu">
        </picture>
    </a>

    {{-- ĐÈN LỒNG ANIMATION --}}
    <div class="tt-lanterns">
        <div class="tt-lantern"></div>
        <div class="tt-lantern"></div>
        <div class="tt-lantern"></div>
    </div>

    <div class="tt-container">
        {{-- THANH QUYỀN LỢI --}}
        <div class="tt-perks">
            <div class="tt-perks-track">
                @for ($i = 0; $i < 2; $i++)
                    <span>Miễn phí vận chuyển toàn quốc</span>
                    <span>Trả góp 0% lãi suất</span>
                    <span>Bảo hành chính hãng</span>
                    <span>Đổi trả trong 7 ngày</span>
                    <span>Hỗ trợ 24/7</span>
                    <span>Quà tặng Trung Thu đặc biệt</span>
                    <span>Giảm giá khung giờ vàng 18h-22h</span>
                    <span>Mua online - Tiết kiệm hơn</span>
                @endfor
            </div>
        </div>

        {{-- DẢI FLASH SALE + ĐẾM NGƯỢC --}}
        <div class="tt-flash-strip">
            <div class="tt-flash-left">
                <div class="tt-moon-icon">🌕</div>
                <div class="tt-flash-text">
                    <h3>FLASH SALE TRUNG THU</h3>
                    <p>Đón rằm tháng 8 - Trăng tròn deal ngọt!</p>
                </div>
            </div>
            <div class="tt-time-badge">
                <i class="fas fa-moon"></i>
                <span>18:00 - 22:00</span>
            </div>
            <div class="tt-countdown">
                <span class="tt-countdown-label">Kết thúc sau:</span>
                <div class="tt-cd-box" data-unit="d">00</div>
                <span class="tt-cd-separator">:</span>
                <div class="tt-cd-box" data-unit="h">00</div>
                <span class="tt-cd-separator">:</span>
                <div class="tt-cd-box" data-unit="m">00</div>
                <span class="tt-cd-separator">:</span>
                <div class="tt-cd-box" data-unit="s">00</div>
                <span class="d-none" id="ttFlashEndTime">{{ $thoiGianKetThuc }}</span>
            </div>
        </div>

        {{-- KHUNG GIỜ VÀNG - 18H-22H --}}
        <div class="tt-golden-hours">
            <div class="tt-golden-header">
                <div class="tt-golden-icon">⏰</div>
                <div class="tt-golden-title">
                    <h3>Khung Giờ Vàng</h3>
                    <p>Mua trong khung giờ vàng - Càng về đêm càng giảm sâu!</p>
                </div>
            </div>
            <div class="tt-time-slots">
                @foreach($khungGioVang as $slot)
                    <div class="tt-time-slot" data-slot="{{ $slot['gio'] }}">
                        <span class="tt-slot-time">{{ $slot['gio'] }}</span>
                        <span class="tt-slot-discount">{{ $slot['giam_gia'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- THANH CÔNG CỤ: TÌM KIẾM - LỌC - SẮP XẾP --}}
        <div class="tt-toolbar">
            <div class="tt-search">
                <i class="fas fa-search"></i>
                <input type="text" id="ttSearchInput" placeholder="Tìm sản phẩm bạn cần...">
            </div>

            <div class="tt-tabs" id="ttTabs">
                <button type="button" class="tt-tab active" data-filter="all">
                    Tất cả <span>{{ $tongSanPham }}</span>
                </button>
                @if($demLaptopMoi)
                <button type="button" class="tt-tab" data-filter="laptop-moi">
                    <i class="fas fa-laptop"></i> Laptop <span>{{ $demLaptopMoi }}</span>
                </button>
                @endif
                @if($demLaprap)
                <button type="button" class="tt-tab" data-filter="pc-laprap">
                    <i class="fas fa-server"></i> PC Lắp Ráp <span>{{ $demLaprap }}</span>
                </button>
                @endif
                @if($demDongbo)
                <button type="button" class="tt-tab" data-filter="pc-dongbo">
                    <i class="fas fa-desktop"></i> PC Đồng Bộ <span>{{ $demDongbo }}</span>
                </button>
                @endif
                @if($demDevice)
                <button type="button" class="tt-tab" data-filter="van-phong">
                    <i class="fas fa-keyboard"></i> Thiết Bị <span>{{ $demDevice }}</span>
                </button>
                @endif
                @if($demManhinh)
                <button type="button" class="tt-tab" data-filter="man-hinh">
                    <i class="fas fa-tv"></i> Màn Hình <span>{{ $demManhinh }}</span>
                </button>
                @endif
                @if($demPhanmem)
                <button type="button" class="tt-tab" data-filter="phan-mem">
                    <i class="fas fa-software"></i> Phần Mềm <span>{{ $demPhanmem }}</span>
                </button>
                @endif
            </div>

            <div class="tt-sort">
                <select id="ttSortSelect">
                    <option value="default">Nổi bật nhất</option>
                    <option value="discount-desc">Giảm giá nhiều nhất</option>
                    <option value="price-asc">Giá thấp đến cao</option>
                    <option value="price-desc">Giá cao đến thấp</option>
                    <option value="name-asc">Tên A - Z</option>
                </select>
            </div>
        </div>

        <div class="tt-result-info">
            Hiển thị <strong id="ttShowingCount">0</strong> / <span id="ttTotalCount">{{ $tongSanPham }}</span> sản phẩm
        </div>

        {{-- LƯỚI SẢN PHẨM --}}
        <div class="tt-grid" id="ttGrid">
            @foreach($danhSachSanPham as $sp)
                @include('laptop.sale.trungthu-card', ['sp' => $sp])
            @endforeach
        </div>

        {{-- TRẠNG THÁI RỖNG --}}
        <div class="tt-empty d-none" id="ttEmptyState">
            <i class="fas fa-moon"></i>
            <p>Không tìm thấy sản phẩm phù hợp</p>
            <button type="button" id="ttResetFilter" class="tt-btn-reset">Xoá bộ lọc</button>
        </div>

        {{-- XEM THÊM --}}
        <div class="tt-load-more">
            <button type="button" id="ttBtnLoadMore" class="tt-btn-more">
                Xem thêm sản phẩm <i class="fas fa-angle-down"></i>
            </button>
        </div>

        {{-- THỂ LỆ CHƯƠNG TRÌNH --}}
        <div class="tt-terms" id="sec-thele">
            <h3><i class="fas fa-scroll"></i> Thể Lệ Chương Trình Trăng Tròn Deal Ngọt</h3>
            <p>Chào đón Tết Trung Thu rực rỡ, Thanh Hương Technology dành tặng ưu đãi đặc biệt cho khách hàng. Đón rằm tháng 8 - Nhận deal ngọt!</p>
            <button type="button" class="tt-btn-readmore" data-toggle="modal" data-target="#ttTermsModal">
                Xem Chi Tiết Thể Lệ
            </button>
        </div>

    </div>
</div>

{{-- MODAL THỂ LỆ --}}
<div class="modal fade" id="ttTermsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-scroll mr-2"></i> Chi Tiết Chương Trình Khuyến Mãi Trung Thu</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body p-4">
                <h6><strong>I. Thời gian chương trình</strong></h6>
                <p>Từ ngày 01/09/2026 đến hết ngày 17/09/2026 (Rằm tháng 8)</p>

                <h6><strong>II. Đối tượng áp dụng</strong></h6>
                <p>Tất cả khách hàng mua hàng online tại Thanh Hương Technology</p>

                <h6><strong>III. Nội dung khuyến mãi</strong></h6>
                <ul>
                    <li><strong>Khung giờ vàng 18h-22h:</strong> Giảm giá từ 15% đến 30% tùy khung giờ</li>
                    <li><strong>Flash Sale:</strong> Sản phẩm công nghệ giảm sốc trong thời gian giới hạn</li>
                    <li><strong>Trả góp 0%:</strong> Hỗ trợ trả góp 0% lãi suất cho laptop và PC</li>
                    <li><strong>Quà tặng:</strong> Mua online nhận ngay quà Trung Thu đặc biệt</li>
                </ul>

                <h6><strong>IV. Điều kiện và điều khoản</strong></h6>
                <ul>
                    <li>Khuyến mãi không áp dụng đồng thời với các chương trình khác</li>
                    <li>Thanh Hương Technology bảo lưu quyền thay đổi nội dung khuyến mãi</li>
                    <li>Số lượng sản phẩm khuyến mãi có hạn</li>
                </ul>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary px-5" data-dismiss="modal" style="border-radius: 30px;">Đóng</button>
            </div>
        </div>
    </div>
</div>

{{-- NÚT LÊN ĐẦU TRANG --}}
<button type="button" id="ttBackToTop" class="tt-back-top" title="Lên đầu trang">
    <i class="fas fa-arrow-up"></i>
</button>

<script>
    // Cấu hình được truyền từ Blade sang JS thuần
    window.TT_CONFIG = {
        itemsPerLoad: 12
    };
</script>
{{-- jQuery & Bootstrap JS đã nạp ở layout --}}
<script defer>
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        initDemNguoc();
        initKhungGioVang();
        initBoLocVaSapXep();
        initXemThem();
        initLenDauTrang();
    });

    /* =========================================================
    1. ĐẾM NGƯỢC FLASH SALE TRUNG THU
    ========================================================= */
    function initDemNguoc() {
        var elEndTime = document.getElementById('ttFlashEndTime');
        if (!elEndTime) return;

        var endTime = new Date(elEndTime.textContent.trim().replace(/-/g, '/')).getTime();
        var boxD = document.querySelector('.tt-cd-box[data-unit="d"]');
        var boxH = document.querySelector('.tt-cd-box[data-unit="h"]');
        var boxM = document.querySelector('.tt-cd-box[data-unit="m"]');
        var boxS = document.querySelector('.tt-cd-box[data-unit="s"]');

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
    2. KHUNG GIỜ VÀNG - HIGHLIGHT THEO GIờ HIỆN TẠI
    ========================================================= */
    function initKhungGioVang() {
        var slots = document.querySelectorAll('.tt-time-slot');
        if (slots.length === 0) return;

        function updateActiveSlot() {
            var now = new Date();
            var hour = now.getHours();
            var activeSlot = null;

            slots.forEach(function(slot) {
                slot.classList.remove('active');
                var gio = slot.getAttribute('data-slot');
                var parts = gio.split(' - ');
                if (parts.length === 2) {
                    var startHour = parseInt(parts[0].split(':')[0]);
                    var endHour = parseInt(parts[1].split(':')[0]);
                    if (hour >= startHour && hour < endHour) {
                        slot.classList.add('active');
                        activeSlot = slot;
                    }
                }
            });

            return activeSlot;
        }

        updateActiveSlot();
        setInterval(updateActiveSlot, 60000); // Cập nhật mỗi phút
    }

    /* =========================================================
    3. LỌC THEO TAB + TÌM KIẾM + SẮP XẾP + PHÂN TRANG CLIENT-SIDE
    ========================================================= */
    var trangThai = {
        boLoc: 'all',
        tuKhoa: '',
        sapXep: 'default',
        soLuongHienThi: (window.TT_CONFIG && window.TT_CONFIG.itemsPerLoad) || 12
    };

    var grid, tatCaThe, elEmpty, elLoadMoreWrap, btnLoadMore, elShowingCount;

    function initBoLocVaSapXep() {
        grid = document.getElementById('ttGrid');
        if (!grid) return;

        tatCaThe = Array.prototype.slice.call(grid.querySelectorAll('.tt-card'));
        elEmpty = document.getElementById('ttEmptyState');
        elLoadMoreWrap = document.querySelector('.tt-load-more');
        btnLoadMore = document.getElementById('ttBtnLoadMore');
        elShowingCount = document.getElementById('ttShowingCount');

        // Tab lọc
        var tabs = document.querySelectorAll('.tt-tab');
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                tabs.forEach(function (t) { t.classList.remove('active'); });
                tab.classList.add('active');
                trangThai.boLoc = tab.getAttribute('data-filter');
                trangThai.soLuongHienThi = (window.TT_CONFIG && window.TT_CONFIG.itemsPerLoad) || 12;
                renderLai();
            });
        });

        // Ô tìm kiếm
        var inputTimSm = document.getElementById('ttSearchInput');
        var timer = null;
        if (inputTimSm) {
            inputTimSm.addEventListener('input', function () {
                clearTimeout(timer);
                var gia_tri = inputTimSm.value;
                timer = setTimeout(function () {
                    trangThai.tuKhoa = gia_tri.trim().toLowerCase();
                    trangThai.soLuongHienThi = (window.TT_CONFIG && window.TT_CONFIG.itemsPerLoad) || 12;
                    renderLai();
                }, 250);
            });
        }

        // Sắp xếp
        var selectSapXep = document.getElementById('ttSortSelect');
        if (selectSapXep) {
            selectSapXep.addEventListener('change', function () {
                trangThai.sapXep = selectSapXep.value;
                renderLai();
            });
        }

        // Nút xoá bộ lọc
        var btnReset = document.getElementById('ttResetFilter');
        if (btnReset) {
            btnReset.addEventListener('click', function () {
                trangThai.boLoc = 'all';
                trangThai.tuKhoa = '';
                trangThai.sapXep = 'default';
                if (inputTimSm) inputTimSm.value = '';
                if (selectSapXep) selectSapXep.value = 'default';
                tabs.forEach(function (t) { t.classList.remove('active'); });
                var tabAll = document.querySelector('.tt-tab[data-filter="all"]');
                if (tabAll) tabAll.classList.add('active');
                trangThai.soLuongHienThi = (window.TT_CONFIG && window.TT_CONFIG.itemsPerLoad) || 12;
                renderLai();
            });
        }

        renderLai();
    }

    function locTheoDieuKien(the) {
        var khopBoLoc = trangThai.boLoc === 'all' || the.getAttribute('data-group') === trangThai.boLoc;
        var khopTuKhoa = trangThai.tuKhoa === '' || the.getAttribute('data-name').indexOf(trangThai.tuKhoa) !== -1;
        return khopBoLoc && khopTuKhoa;
    }

    function sapXepDanhSach(danhSach) {
        var arr = danhSach.slice();
        switch (trangThai.sapXep) {
            case 'price-asc':
                arr.sort(function (a, b) { return layGiaTriSo(a, 'data-price') - layGiaTriSo(b, 'data-price'); });
                break;
            case 'price-desc':
                arr.sort(function (a, b) { return layGiaTriSo(b, 'data-price') - layGiaTriSo(a, 'data-price'); });
                break;
            case 'discount-desc':
                arr.sort(function (a, b) { return layGiaTriSo(b, 'data-discount') - layGiaTriSo(a, 'data-discount'); });
                break;
            case 'name-asc':
                arr.sort(function (a, b) { return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name')); });
                break;
            default:
                break;
        }
        return arr;
    }

    function layGiaTriSo(el, thuocTinh) {
        return parseFloat(el.getAttribute(thuocTinh)) || 0;
    }

    function renderLai() {
        tatCaThe.forEach(function (the) {
            the.classList.remove('is-visible');
        });

        var ketQua = tatCaThe.filter(locTheoDieuKien);
        ketQua = sapXepDanhSach(ketQua);

        ketQua.forEach(function (the) { grid.appendChild(the); });

        var hienThi = ketQua.slice(0, trangThai.soLuongHienThi);
        hienThi.forEach(function (the) { the.classList.add('is-visible'); });

        if (ketQua.length === 0) {
            if (elEmpty) elEmpty.classList.remove('d-none');
            if (elLoadMoreWrap) elLoadMoreWrap.classList.add('d-none');
        } else {
            if (elEmpty) elEmpty.classList.add('d-none');
            if (elLoadMoreWrap) elLoadMoreWrap.classList.remove('d-none');
        }

        if (btnLoadMore) {
            if (hienThi.length >= ketQua.length) {
                btnLoadMore.disabled = true;
                btnLoadMore.innerHTML = 'Đã hiển thị tất cả sản phẩm';
            } else {
                btnLoadMore.disabled = false;
                btnLoadMore.innerHTML = 'Xem thêm sản phẩm <i class="fas fa-angle-down"></i>';
            }
        }

        if (elShowingCount) {
            elShowingCount.textContent = hienThi.length;
        }
    }

    /* =========================================================
       4. XEM THÊM
    ========================================================= */
    function initXemThem() {
        if (!btnLoadMore) return;
        btnLoadMore.addEventListener('click', function () {
            trangThai.soLuongHienThi += (window.TT_CONFIG && window.TT_CONFIG.itemsPerLoad) || 12;
            renderLai();
        });
    }

    /* =========================================================
       5. NÚT LÊN ĐẦU TRANG
    ========================================================= */
    function initLenDauTrang() {
        var btn = document.getElementById('ttBackToTop');
        if (!btn) return;

        window.addEventListener('scroll', function () {
            if (window.scrollY > 400) {
                btn.classList.add('is-visible');
            } else {
                btn.classList.remove('is-visible');
            }
        });

        btn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
})();
</script>
@stop