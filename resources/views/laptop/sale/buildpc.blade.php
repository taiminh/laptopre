@extends('templates.laptop.master')

@section('header')
<title>PC Lắp Ráp - Đại Tiệc Build PC | Thanh Hương Technology</title>
<meta name="description"
    content="Chọn PC lắp ráp theo 3 hạng ưu đãi Đồng - Vàng - Kim Cương trong chương trình Đại Tiệc Build PC. Cấu hình tối ưu, quà tặng giá trị đến 30 triệu đồng." />
<meta property="og:image" content="{{ url('/templates/laptopre/assets/images/daitiec/banner-laprap.jpg') }}" />
<meta property="og:url" itemprop="url" content="{{ url()->current() }}">
<meta property="og:locale" content="vi_VN" />
<meta property="og:type" content="website" />

<link href='https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap' rel='stylesheet'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css">

<link rel="stylesheet"
    href="{{ min_asset('css/base.css') }}">
<link rel="stylesheet"
    href="{{ min_asset('css/buildpc.css') }}">
@stop

@section('content')
<h1 class="sr-only">Đại Tiệc Build PC - Máy Tính Lắp Ráp Thanh Hương Technology</h1>
@php
use Illuminate\Support\Str;

$flashsale_end = $flashsale_end ?? date('Y-m-d 23:59:59', strtotime('+5 day'));

/* =====================================================
MỐC QUÀ TẶNG THEO GIÁ
===================================================== */
$mocQuaTang = [
    5000000 => ['nhan' => 'PC trên 5 triệu', 'qua' => 'Combo chuột văn phòng + lót chuột cỡ lớn, hoặc thẻ diệt virus Kaspersky/ESET 1 năm'],
    10000000 => ['nhan' => 'PC trên 10 triệu', 'qua' => 'Bàn phím bán cơ Gaming/chuột Gaming LED RGB, hoặc nâng cấp SSD 128GB lên 256GB'],
    20000000 => ['nhan' => 'PC trên 20 triệu', 'qua' => 'Combo bàn phím cơ Gaming Entry-level, hoặc RAM 8GB DDR4/SSD NVMe 512GB'],
    30000000 => ['nhan' => 'PC trên 30 triệu', 'qua' => 'Tai nghe Gaming 7.1/chuột Gaming quốc dân, hoặc nâng cấp RAM 16GB/SSD 512GB NVMe'],
    40000000 => ['nhan' => 'PC trên 40 triệu', 'qua' => 'Bàn phím cơ trung cấp gõ êm, hoặc Key Windows 11 Home chính hãng'],
    50000000 => ['nhan' => 'PC trên 50 triệu', 'qua' => 'Màn hình 19-21.5", máy in đơn năng, hoặc RAM 16GB/SSD 1TB Gen 4'],
    60000000 => ['nhan' => 'PC trên 60 triệu', 'qua' => 'Màn hình Gaming 22-24" (75/100Hz), hoặc Windows 11 Pro + Office 365'],
    80000000 => ['nhan' => 'PC trên 80 triệu', 'qua' => 'Màn hình 24-27" 144/165Hz, máy in đa năng, hoặc Gear Hi-End/RAM 32GB'],
    200000000 => ['nhan' => 'PC trên 200 triệu', 'qua' => 'Màn hình đồ hoạ 2K/4K, ghế công thái học cao cấp, hoặc máy in màu đa năng'],
    300000000 => ['nhan' => 'PC trên 300 triệu', 'qua' => 'Trọn bộ màn hình Ultrawide 34" 2K 144Hz + combo Gear cao cấp nhất'],
    500000000 => ['nhan' => 'Hạng Master · PC trên 500 triệu', 'qua' => 'Hệ thống màn hình Samsung Odyssey G9/OLED 49", hoặc hệ thống NAS Synology'],
];

$layQuaTang = function (float $gia) use ($mocQuaTang) {
    $ketQua = null;
    foreach ($mocQuaTang as $moc => $info) {
        if ($gia >= $moc) $ketQua = $info;
    }
    return $ketQua;
};

/* =====================================================
CHUẨN HOÁ DỮ LIỆU PC LẮP RÁP THEO TỪNG HẠNG
===================================================== */
$chuanHoaLapRap = function ($sp, string $hang) use ($layQuaTang) {
    if ($sp->color->count() == 0) return null;
    $config = $sp->color->first()->config->where('active', 1)->first();
    if (!$config) return null;

    $gia = (float) $config->price;
    $giaKM = (float) $config->price_promotion;
    $giam = $gia > $giaKM ? round((($gia - $giaKM) / $gia) * 100) : 0;

    $brandParam = $sp->parameter->where('slug_name', 'hang-san-xuat')->first();

    return (object) [
        'id' => $sp->id,
        'ten' => $sp->name,
        'anh' => $sp->picture,
        'link' => route('laptop.laptop.detail', [$sp->type, $sp->slug]),
        'gia' => $gia,
        'gia_km' => $giaKM,
        'giam_gia' => $giam,
        'hang' => $hang,
        'beauty_param' => $config->noibat_param ?? null,
        'ten_hang' => $brandParam->slug_value ?? null,
        'logo_hang' => @$brandParam->icon ? '/upload/' . $brandParam->icon : null,
        'qua_tang' => $layQuaTang($giaKM),
    ];
};

// 3 biến được controller truyền ra
$dsHangDong = collect();
foreach ($laprap_tier1 as $sp) {
    $item = $chuanHoaLapRap($sp, 'dong');
    if ($item) $dsHangDong->push($item);
}
$dsHangDong = $dsHangDong->unique('id')->values();

$dsHangVang = collect();
foreach ($laprap_tier2 as $sp) {
    $item = $chuanHoaLapRap($sp, 'vang');
    if ($item) $dsHangVang->push($item);
}
$dsHangVang = $dsHangVang->unique('id')->values();

$dsHangKimCuong = collect();
foreach ($laprap_tier3 as $sp) {
    $item = $chuanHoaLapRap($sp, 'kimcuong');
    if ($item) $dsHangKimCuong->push($item);
}
$dsHangKimCuong = $dsHangKimCuong->unique('id')->values();

$demDong = $dsHangDong->count();
$demVang = $dsHangVang->count();
$demKimCuong = $dsHangKimCuong->count();
$thoiGianKetThuc = $flashsale_end;

$danhSachSEO = $dsHangDong->concat($dsHangVang)->concat($dsHangKimCuong);
@endphp

<div class="lr-wrapper">

    {{-- BANNER CHÍNH --}}
    <a href="/cau-hoi-thuong-gap/dai-tiec-build-pc-rinh-tron-goc-may" class="lr-hero" target="_blank">
        <picture>
            <source media="(max-width: 465px)"
                srcset="/templates/laptopre/assets/images/buildpc/buildpc-banner.jpg">
            <img src="/templates/laptopre/assets/images/buildpc/buildpc-banner.jpg" alt="PC Lắp Ráp - Đại Tiệc Build PC">
        </picture>
    </a>

    {{-- THANH QUYỀN LỢI --}}
    <div class="dtp-perks">
        <div class="dtp-perks-track">
            @for ($i = 0; $i < 2; $i++)
                <span><i class="fas fa-tools"></i> Miễn phí lắp đặt & tối ưu cấu hình</span>
                <span><i class="fas fa-credit-card"></i> Trả góp 0% lãi suất</span>
                <span><i class="fas fa-shield-alt"></i> Bảo hành chính hãng toàn bộ linh kiện</span>
                <span><i class="fas fa-shipping-fast"></i> Giao hàng & lắp đặt toàn quốc</span>
                <span><i class="fas fa-gift"></i> Quà tặng trao tay ngay khi nhận máy</span>
                <span><i class="fas fa-headset"></i> Tư vấn build cấu hình theo nhu cầu</span>
            @endfor
        </div>
    </div>

    <div class="lr-container">

        {{-- FLASH SALE + ĐẾM NGƯỢC --}}
        <div class="lr-flash-strip">
            <div class="lr-flash-left">
                <i class="fas fa-bolt"></i>
                <div>
                    <strong>Đại Tiệc Build PC</strong>
                    <small>Ưu đãi PC lắp ráp kết thúc sau</small>
                </div>
            </div>
            <div class="lr-countdown" id="lrCountdown">
                <div class="lr-cd-box" data-unit="d">00</div><span>:</span>
                <div class="lr-cd-box" data-unit="h">00</div><span>:</span>
                <div class="lr-cd-box" data-unit="m">00</div><span>:</span>
                <div class="lr-cd-box" data-unit="s">00</div>
                <span class="d-none" id="lrFlashEndTime">{{ $thoiGianKetThuc }}</span>
            </div>
        </div>

        {{-- ============================================================
             HẠNG ĐỒNG: QUÀ TẶNG → SẢN PHẨM
        ============================================================ --}}
        
        {{-- QUÀ TẶNG HẠNG ĐỒNG (3 cột) --}}
        <section class="lr-tier-section">
            <div class="lr-tier-head-section">
                <span class="lr-tier-tag dong"><i class="fas fa-shield-alt"></i> Hạng Đồng</span>
                <h2>Quà Tặng Khởi Đầu — PC Trên 5 - 20 Triệu</h2>
                <p>Chọn cấu hình phù hợp với nhu cầu, nhận quà tặng tương ứng từ 200K - 500K ngay khi nhận máy.</p>
            </div>

            <div class="lr-tier-grid lr-tier-grid-3">
                {{-- PC trên 5 triệu --}}
                <div class="lr-tier-card dong is-expanded active-tab"> <!-- Mặc định chọn ở Mobile -->
                    <div class="lr-tier-card-head dong" onclick="handleTierToggle(this)">
                        <span class="lr-rank-badge"><i class="fas fa-shield-alt"></i></span>
                        <div class="lr-tier-card-head-text">
                            <span class="label">PC trên</span>
                            <strong>5 Triệu</strong>
                        </div>
                        <div class="lr-tier-toggle"><i class="fas fa-chevron-down"></i></div>
                    </div>
                    <div class="lr-tier-body-wrapper">
                        <div class="lr-tier-body">
                            <span class="lr-tier-gift-value"><i class="fas fa-gift"></i> Quà tặng ~200.000₫</span>
                            <span class="lr-tier-choice-label">Chọn 1 trong 2 ưu đãi</span>
                            <div class="lr-tier-options">
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/chuot-and-lot.jpg" alt="Combo chuột văn phòng"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 1</span>
                                        <p>Combo Chuột văn phòng (Logitech/Fuhlen) + Lót chuột cỡ lớn</p>
                                    </div>
                                </div>
                                <p class="lr-tier-option-or">HOẶC</p>
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/kaspersky.jpg" alt="Thẻ diệt virus"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 2</span>
                                        <p>Thẻ bản quyền diệt Virus Kaspersky/ESET 1 năm</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- PC trên 10 triệu --}}
                <div class="lr-tier-card dong is-expanded">
                    <div class="lr-tier-card-head dong" onclick="handleTierToggle(this)">
                        <span class="lr-rank-badge"><i class="fas fa-shield-alt"></i></span>
                        <div class="lr-tier-card-head-text">
                            <span class="label">PC trên</span>
                            <strong>10 Triệu</strong>
                        </div>
                        <div class="lr-tier-toggle"><i class="fas fa-chevron-down"></i></div>
                    </div>
                    <div class="lr-tier-body-wrapper">
                        <div class="lr-tier-body">
                            <span class="lr-tier-gift-value"><i class="fas fa-gift"></i> Quà tặng ~300.000₫</span>
                            <span class="lr-tier-choice-label">Chọn 1 trong 2 ưu đãi</span>
                            <div class="lr-tier-options">
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/chuot-or-phim.jpg" alt="Bàn phím Gaming"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 1</span>
                                        <p>Bàn phím bán cơ Gaming (Dareu/Fuhlen) hoặc Chuột Gaming LED RGB</p>
                                    </div>
                                </div>
                                <p class="lr-tier-option-or">HOẶC</p>
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/ssd-256.jpg" alt="Nâng cấp SSD"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 2</span>
                                        <p>Nâng cấp miễn phí từ SSD 128GB lên SSD 256GB tốc độ cao</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- PC trên 20 triệu --}}
                <div class="lr-tier-card dong is-expanded">
                    <div class="lr-tier-card-head dong" onclick="handleTierToggle(this)">
                        <span class="lr-rank-badge"><i class="fas fa-shield-alt"></i></span>
                        <div class="lr-tier-card-head-text">
                            <span class="label">PC trên</span>
                            <strong>20 Triệu</strong>
                        </div>
                        <div class="lr-tier-toggle"><i class="fas fa-chevron-down"></i></div>
                    </div>
                    <div class="lr-tier-body-wrapper">
                        <div class="lr-tier-body">
                            <span class="lr-tier-gift-value"><i class="fas fa-gift"></i> Quà tặng ~500.000₫</span>
                            <span class="lr-tier-choice-label">Chọn 1 trong 2 ưu đãi</span>
                            <div class="lr-tier-options">
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/ban-phim-co.jpg" alt="Bàn phím cơ Gaming"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 1</span>
                                        <p>Combo Bàn phím cơ Gaming Entry-level (Dareu EK87...)</p>
                                    </div>
                                </div>
                                <p class="lr-tier-option-or">HOẶC</p>
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/ram-16-or-ssd-500gb.jpg" alt="RAM 8GB / SSD NVMe"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 2</span>
                                        <p>Tặng thêm 1 thanh RAM 8GB DDR4 hoặc nâng cấp lên SSD NVMe 512GB</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- SẢN PHẨM HẠNG ĐỒNG --}}
        <section class="lr-section" id="lr-sec-dong">
            <div class="lr-section-head dong">
                <span class="lr-badge dong"><i class="fas fa-shield-alt"></i></span>
                <div class="lr-section-head-text">
                    <h2>Hạng Đồng — PC Lắp Ráp Cơ Bản</h2>
                    <p>Cấu hình trên 5 - 20 triệu, tặng quà từ 200K - 500K theo mốc giá.</p>
                </div>
                <span class="lr-section-count"><span id="lrCountDong">0</span>/{{ $demDong }} sản phẩm</span>
            </div>

            <div class="lr-grid" id="lrGridDong" data-hang="dong">
                @foreach($dsHangDong as $sp)
                @include('laptop.sale.buildpc-card', ['sp' => $sp])
                @endforeach
            </div>

            <div class="lr-empty d-none" id="lrEmptyDong">
                <i class="fas fa-box-open"></i>
                <p>Không tìm thấy cấu hình phù hợp ở Hạng Đồng</p>
            </div>

            @if($demDong > 0)
            <div class="lr-load-more" id="lrLoadMoreDong">
                <button type="button" class="lr-btn-more" data-hang="dong">
                    Xem thêm PC Hạng Đồng <i class="fas fa-angle-down"></i>
                </button>
            </div>
            @endif
        </section>

        {{-- ============================================================
             HẠNG VÀNG: QUÀ TẶNG → SẢN PHẨM (4 cột)
        ============================================================ --}}
        
        <section class="lr-tier-section">
            <div class="lr-tier-head-section">
                <span class="lr-tier-tag vang"><i class="fas fa-medal"></i> Hạng Vàng</span>
                <h2>Quà Tặng Nâng Tầm — PC Trên 30 - 60 Triệu</h2>
                <p>Dành cho game thủ, streamer, designer, editor và người dùng cần hiệu năng cao. Quà tặng từ 700K - 1.7 triệu.</p>
            </div>

            <div class="lr-tier-grid lr-tier-grid-4">
                {{-- PC trên 30 triệu --}}
                <div class="lr-tier-card vang is-expanded active-tab"> <!-- Mặc định chọn ở Mobile -->
                    <div class="lr-tier-card-head vang" onclick="handleTierToggle(this)">
                        <span class="lr-rank-badge"><i class="fas fa-medal"></i></span>
                        <div class="lr-tier-card-head-text">
                            <span class="label">PC trên</span>
                            <strong>30 Triệu</strong>
                        </div>
                        <div class="lr-tier-toggle"><i class="fas fa-chevron-down"></i></div>
                    </div>
                    <div class="lr-tier-body-wrapper">
                        <div class="lr-tier-body">
                            <span class="lr-tier-gift-value"><i class="fas fa-gift"></i> Quà tặng ~700.000₫</span>
                            <span class="lr-tier-choice-label">Chọn 1 trong 2 ưu đãi</span>
                            <div class="lr-tier-options">
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/tai-nghe-or-chuot.jpg" alt="Tai nghe Gaming"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 1</span>
                                        <p>Tai nghe Gaming 7.1 cao cấp hoặc Chuột Gaming quốc dân (Logitech G102/Razer...)</p>
                                    </div>
                                </div>
                                <p class="lr-tier-option-or">HOẶC</p>
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/ram-16-or-ssd-500gb.jpg" alt="RAM 16GB / SSD 512GB"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 2</span>
                                        <p>Nâng cấp RAM 16GB DDR4 hoặc SSD NVMe 512GB tốc độ cao</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- PC trên 40 triệu --}}
                <div class="lr-tier-card vang is-expanded">
                    <div class="lr-tier-card-head vang" onclick="handleTierToggle(this)">
                        <span class="lr-rank-badge"><i class="fas fa-medal"></i></span>
                        <div class="lr-tier-card-head-text">
                            <span class="label">PC trên</span>
                            <strong>40 Triệu</strong>
                        </div>
                        <div class="lr-tier-toggle"><i class="fas fa-chevron-down"></i></div>
                    </div>
                    <div class="lr-tier-body-wrapper">
                        <div class="lr-tier-body">
                            <span class="lr-tier-gift-value"><i class="fas fa-gift"></i> Quà tặng ~1.000.000₫</span>
                            <span class="lr-tier-choice-label">Chọn 1 trong 2 ưu đãi</span>
                            <div class="lr-tier-options">
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/ban-phim-co.jpg" alt="Bàn phím cơ trung cấp"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 1</span>
                                        <p>Bàn phím cơ trung cấp gõ êm (Dareu/KBtalKing) hoặc Key Windows 11 Home</p>
                                    </div>
                                </div>
                                <p class="lr-tier-option-or">HOẶC</p>
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/windows-11-home.jpg" alt="Windows 11"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 2</span>
                                        <p>Key Windows 11 Home chính hãng hoặc nâng cấp SSD 1TB Gen 4</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- PC trên 50 triệu --}}
                <div class="lr-tier-card vang is-expanded">
                    <div class="lr-tier-card-head vang" onclick="handleTierToggle(this)">
                        <span class="lr-rank-badge"><i class="fas fa-medal"></i></span>
                        <div class="lr-tier-card-head-text">
                            <span class="label">PC trên</span>
                            <strong>50 Triệu</strong>
                        </div>
                        <div class="lr-tier-toggle"><i class="fas fa-chevron-down"></i></div>
                    </div>
                    <div class="lr-tier-body-wrapper">
                        <div class="lr-tier-body">
                            <span class="lr-tier-gift-value"><i class="fas fa-gift"></i> Quà tặng ~1.500.000₫</span>
                            <span class="lr-tier-choice-label">Chọn 1 trong 2 ưu đãi</span>
                            <div class="lr-tier-options">
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/man-hinh-19-21.jpg" alt="Màn hình văn phòng"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 1</span>
                                        <p>Màn hình 19-21.5" hoặc máy in đơn năng</p>
                                    </div>
                                </div>
                                <p class="lr-tier-option-or">HOẶC</p>
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/ram-16-or-ssd-1tb.jpg" alt="RAM 16GB / SSD 1TB"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 2</span>
                                        <p>RAM 16GB DDR4 hoặc SSD 1TB Gen 4</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- PC trên 60 triệu --}}
                <div class="lr-tier-card vang is-expanded">
                    <div class="lr-tier-card-head vang" onclick="handleTierToggle(this)">
                        <span class="lr-rank-badge"><i class="fas fa-medal"></i></span>
                        <div class="lr-tier-card-head-text">
                            <span class="label">PC trên</span>
                            <strong>60 Triệu</strong>
                        </div>
                        <div class="lr-tier-toggle"><i class="fas fa-chevron-down"></i></div>
                    </div>
                    <div class="lr-tier-body-wrapper">
                        <div class="lr-tier-body">
                            <span class="lr-tier-gift-value"><i class="fas fa-gift"></i> Quà tặng ~1.700.000₫</span>
                            <span class="lr-tier-choice-label">Chọn 1 trong 2 ưu đãi</span>
                            <div class="lr-tier-options">
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/man-hinh-22-24.jpg" alt="Màn hình Gaming"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 1</span>
                                        <p>Màn hình Gaming 22-24" (75/100Hz) hoặc Windows 11 Pro + Office 365</p>
                                    </div>
                                </div>
                                <p class="lr-tier-option-or">HOẶC</p>
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/win-11-pro-and-office.jpg" alt="Windows + Office"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 2</span>
                                        <p>Windows 11 Pro + Office 365 Personal 1 năm hoặc RAM 32GB DDR4</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- SẢN PHẨM HẠNG VÀNG --}}
        <section class="lr-section" id="lr-sec-vang">
            <div class="lr-section-head vang">
                <span class="lr-badge vang"><i class="fas fa-medal"></i></span>
                <div class="lr-section-head-text">
                    <h2>Hạng Vàng — PC Lắp Ráp Hiệu Năng Cao</h2>
                    <p>Cấu hình trên 30 - 60 triệu, tặng quà từ 700K - 1.7 triệu theo mốc giá.</p>
                </div>
                <span class="lr-section-count"><span id="lrCountVang">0</span>/{{ $demVang }} sản phẩm</span>
            </div>

            <div class="lr-grid" id="lrGridVang" data-hang="vang">
                @foreach($dsHangVang as $sp)
                @include('laptop.sale.buildpc-card', ['sp' => $sp])
                @endforeach
            </div>

            <div class="lr-empty d-none" id="lrEmptyVang">
                <i class="fas fa-box-open"></i>
                <p>Không tìm thấy cấu hình phù hợp ở Hạng Vàng</p>
            </div>

            @if($demVang > 0)
            <div class="lr-load-more" id="lrLoadMoreVang">
                <button type="button" class="lr-btn-more" data-hang="vang">
                    Xem thêm PC Hạng Vàng <i class="fas fa-angle-down"></i>
                </button>
            </div>
            @endif
        </section>

        {{-- ============================================================
             HẠNG KIM CƯƠNG: QUÀ TẶNG → SẢN PHẨM (4 cột)
        ============================================================ --}}
        
        <section class="lr-tier-section">
            <div class="lr-tier-head-section">
                <span class="lr-tier-tag kimcuong"><i class="fas fa-gem"></i> Hạng Kim Cương</span>
                <h2>Quà Tặng Đỉnh Cao — PC Trên 80 Triệu</h2>
                <p>Dành cho builder chuyên nghiệp, workstation đồ hoạ, server mini và gaming high-end. Quà tặng từ 5 - 30 triệu.</p>
            </div>

            <div class="lr-tier-grid lr-tier-grid-4">
                {{-- PC trên 80 triệu --}}
                <div class="lr-tier-card kimcuong is-expanded active-tab"> <!-- Mặc định chọn ở Mobile -->
                    <div class="lr-tier-card-head kimcuong" onclick="handleTierToggle(this)">
                        <span class="lr-rank-badge"><i class="fas fa-gem"></i></span>
                        <div class="lr-tier-card-head-text">
                            <span class="label">PC trên</span>
                            <strong>80 Triệu</strong>
                        </div>
                        <div class="lr-tier-toggle"><i class="fas fa-chevron-down"></i></div>
                    </div>
                    <div class="lr-tier-body-wrapper">
                        <div class="lr-tier-body">
                            <span class="lr-tier-gift-value"><i class="fas fa-gift"></i> Quà tặng ~5.000.000₫</span>
                            <span class="lr-tier-choice-label">Chọn 1 trong 2 ưu đãi</span>
                            <div class="lr-tier-options">
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/man-hinh-24-27.jpg" alt="Màn hình Gaming 27 inch"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 1</span>
                                        <p>Màn hình 24-27" 144/165Hz Gaming hoặc máy in đa năng</p>
                                    </div>
                                </div>
                                <p class="lr-tier-option-or">HOẶC</p>
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/may-in-da-nang.jpg" alt="Máy in đa năng"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 2</span>
                                        <p>Gear Hi-End: Tai nghe, chuột, bàn phím cao cấp hoặc RAM 32GB DDR4</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- PC trên 200 triệu --}}
                <div class="lr-tier-card kimcuong is-expanded">
                    <div class="lr-tier-card-head kimcuong" onclick="handleTierToggle(this)">
                        <span class="lr-rank-badge"><i class="fas fa-gem"></i></span>
                        <div class="lr-tier-card-head-text">
                            <span class="label">PC trên</span>
                            <strong>200 Triệu</strong>
                        </div>
                        <div class="lr-tier-toggle"><i class="fas fa-chevron-down"></i></div>
                    </div>
                    <div class="lr-tier-body-wrapper">
                        <div class="lr-tier-body">
                            <span class="lr-tier-gift-value"><i class="fas fa-gift"></i> Quà tặng ~12.000.000₫</span>
                            <span class="lr-tier-choice-label">Chọn 1 trong 2 ưu đãi</span>
                            <div class="lr-tier-options">
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/man-hinh-2k-4k.jpg" alt="Màn hình đồ hoạ 2K/4K"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 1</span>
                                        <p>Màn hình đồ hoạ 2K/4K chuyên dụng hoặc ghế công thái học cao cấp</p>
                                    </div>
                                </div>
                                <p class="lr-tier-option-or">HOẶC</p>
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/may-in-mau.png" alt="Máy in màu"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 2</span>
                                        <p>Máy in màu đa năng hoặc nâng cấp full SSD NVMe 2TB</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- PC trên 300 triệu --}}
                <div class="lr-tier-card kimcuong is-expanded">
                    <div class="lr-tier-card-head kimcuong" onclick="handleTierToggle(this)">
                        <span class="lr-rank-badge"><i class="fas fa-gem"></i></span>
                        <div class="lr-tier-card-head-text">
                            <span class="label">PC trên</span>
                            <strong>300 Triệu</strong>
                        </div>
                        <div class="lr-tier-toggle"><i class="fas fa-chevron-down"></i></div>
                    </div>
                    <div class="lr-tier-body-wrapper">
                        <div class="lr-tier-body">
                            <span class="lr-tier-gift-value"><i class="fas fa-gift"></i> Quà tặng ~20.000.000₫</span>
                            <span class="lr-tier-choice-label">Chọn 1 trong 2 ưu đãi</span>
                            <div class="lr-tier-options">
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/man-hinh-khung.jpg" alt="Màn hình Ultrawide"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 1</span>
                                        <p>Trọn bộ màn hình Ultrawide 34" 2K 144Hz + combo Gear cao cấp nhất</p>
                                    </div>
                                </div>
                                <p class="lr-tier-option-or">HOẶC</p>
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/nas.png" alt="NAS Synology"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 2</span>
                                        <p>Hệ thống màn hình Samsung Odyssey G9/OLED 49" hoặc NAS Synology</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- PC trên 500 triệu - Hạng Master --}}
                <div class="lr-tier-card kimcuong is-expanded">
                    <div class="lr-tier-card-head kimcuong lr-tier-card-master" onclick="handleTierToggle(this)">
                        <span class="lr-rank-badge lr-rank-badge-master"><i class="fas fa-crown"></i></span>
                        <div class="lr-tier-card-head-text">
                            <span class="label">Hạng Master</span>
                            <strong>500 Triệu</strong>
                        </div>
                        <div class="lr-tier-toggle"><i class="fas fa-chevron-down"></i></div>
                    </div>
                    <div class="lr-tier-body-wrapper">
                        <div class="lr-tier-body">
                            <span class="lr-tier-gift-value lr-tier-gift-master"><i class="fas fa-gift"></i> Quà tặng ~30.000.000₫</span>
                            <span class="lr-tier-choice-label">Chọn 1 trong 2 ưu đãi</span>
                            <div class="lr-tier-options">
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/man-hinh-khung.jpg" alt="Samsung Odyssey G9"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 1</span>
                                        <p>Hệ thống màn hình Samsung Odyssey G9/OLED 49"</p>
                                    </div>
                                </div>
                                <p class="lr-tier-option-or">HOẶC</p>
                                <div class="lr-tier-option">
                                    <div class="lr-tier-option-img"><img loading="lazy" src="/templates/laptopre/assets/images/buildpc/nas.png" alt="NAS Synology"></div>
                                    <div class="lr-tier-option-body">
                                        <span class="lr-tier-option-tag">Lựa chọn 2</span>
                                        <p>Hệ thống NAS Synology hoặc combo gear cao cấp nhất</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- SẢN PHẨM HẠNG KIM CƯƠNG --}}
        <section class="lr-section" id="lr-sec-kimcuong">
            <div class="lr-section-head kimcuong">
                <span class="lr-badge kimcuong"><i class="fas fa-gem"></i></span>
                <div class="lr-section-head-text">
                    <h2>Hạng Kim Cương — PC Lắp Ráp Đỉnh Cao</h2>
                    <p>Cấu hình trên 80 - 500+ triệu, tặng quà từ 5 - 30 triệu theo mốc giá.</p>
                </div>
                <span class="lr-section-count"><span id="lrCountKimcuong">0</span>/{{ $demKimCuong }} sản phẩm</span>
            </div>

            <div class="lr-grid" id="lrGridKimcuong" data-hang="kimcuong">
                @foreach($dsHangKimCuong as $sp)
                @include('laptop.sale.buildpc-card', ['sp' => $sp])
                @endforeach
            </div>

            <div class="lr-empty d-none" id="lrEmptyKimcuong">
                <i class="fas fa-box-open"></i>
                <p>Không tìm thấy cấu hình phù hợp ở Hạng Kim Cương</p>
            </div>

            @if($demKimCuong > 0)
            <div class="lr-load-more" id="lrLoadMoreKimcuong">
                <button type="button" class="lr-btn-more" data-hang="kimcuong">
                    Xem thêm PC Hạng Kim Cương <i class="fas fa-angle-down"></i>
                </button>
            </div>
            @endif
        </section>

        {{-- ============================================================
             THỂ LỆ VÀ CHƯƠNG TRÌNH KHÁC
        ============================================================ --}}
        <div class="lr-terms" id="sec-thele">
            <h3><i class="fas fa-bullhorn"></i> Thể Lệ Đại Tiệc Build PC — PC Lắp Ráp</h3>
            <p>Mỗi mức giá PC lắp ráp tương ứng với 1 gói quà tặng hoặc nâng cấp linh kiện giá trị lên đến 30.000.000₫.
                Chọn cấu hình càng cao, đặc quyền càng lớn.</p>
            <a class="lr-btn-readmore" href="/cau-hoi-thuong-gap/dai-tiec-build-pc-rinh-tron-goc-may" target="_blank">
                Xem Chi Tiết Thể Lệ
            </a>
        </div>

        {{-- CÁC CHƯƠNG TRÌNH KHÁC --}}
        <div class="lr-banners mt-4">
            @php
                $saleBuildPcPromos = \App\Support\PromoBannerResolver::forSlot('buildpc_promo', ['page' => 'buildpc', 'scopes' => ['buildpc']]);
            @endphp
            @foreach($saleBuildPcPromos as $bpb)
                @php $bpbLink = $bpb->resolveLink(); @endphp
                <div class="lr-banner-item mb-3">
                    <a href="{{ $bpbLink !== '' ? $bpbLink : 'javascript:void(0)' }}" @if($bpbLink !== '' && $bpb->open_new_tab) target="_blank" rel="noopener" @endif>
                        {!! \App\Support\ResponsiveImageHelper::renderBanner($bpb->resolveDesktopImage(), $bpb->resolveMobileImage(), ['alt' => $bpb->resolveAlt(), 'lazy' => true]) !!}
                    </a>
                </div>
            @endforeach
            <div class="lr-banner-item mb-3">
                <a href="/cau-hoi-thuong-gap/thu-cu-doi-moi-toi-ngay-laptoprevn-thu-mua-laptop" target="_blank">
                    <img loading="lazy" src="/storage/photos/1/bai-viet/thu-mua-laptop-cu/Artboard-4.png" alt="Thu cũ đổi mới - Lên đời máy mới">
                </a>
            </div>
            <div class="lr-banner-item mt-3">
                <a href="/cau-hoi-thuong-gap/re-hon-hoan-tien" target="_blank">
                    <img loading="lazy" src="/storage/photos/1/H%C3%8CNH%20%E1%BA%A2NH%20C%E1%BB%ACA%20H%C3%80NG/penner/the%20new%20(1351%20%C3%97%20356%20px).png" alt="Trả góp 0% lãi suất qua thẻ tín dụng">
                </a>
            </div>
            <div class="lr-banner-item mt-3">
                <a href="/cau-hoi-thuong-gap/chinh-sach-dac-quyen-cho-thanh-vien-vip-uu-dai-len-toi-1-300-000-vnd-va-tich-diem-thanh-vien-thanh-huong-technology" target="_blank">
                    <img loading="lazy" src="/storage/photos/1/HÌNH ẢNH CỬA HÀNG/penner/Thanh Toán/Black Gold Luxury Prom Night Party Event Ticket.png" alt="Bảo hành mở rộng Extended Care">
                </a>
            </div>
        </div>

    </div>
</div>


<button type="button" id="lrBackTop" class="lr-back-top" title="Lên đầu trang">
    <i class="fas fa-arrow-up"></i>
</button>

<script type="application/ld+json">
    {!! json_encode([
        "@context" => "https://schema.org",
        "@type" => "ItemList",
        "itemListElement" => $danhSachSEO->values()->map(function ($sp, $i) {
            return [
                "@type" => "ListItem",
                "position" => $i + 1,
                "item" => [
                    "@type" => "Product",
                    "name" => $sp->ten,
                    "image" => "https://laptopre.vn/upload/" . $sp->anh,
                    "url" => $sp->link,
                    "offers" => [
                        "@type" => "Offer",
                        "priceCurrency" => "VND",
                        "price" => (string) $sp->gia_km,
                        "availability" => "https://schema.org/InStock",
                        "url" => $sp->link,
                    ],
                ],
            ];
        })->toArray(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>

<script>
    window.LR_CONFIG = { itemsPerLoad: 8 };
    function handleTierToggle(headerEl) {
        const card = headerEl.closest('.lr-tier-card');
        const grid = headerEl.closest('.lr-tier-grid');
        const allCards = grid.querySelectorAll('.lr-tier-card');
        const isMobile = window.innerWidth <= 992;

        if (isMobile) {
            // Hành vi TABS trên Mobile: Chỉ mở 1 cái đang click
            if (!card.classList.contains('active-tab')) {
                allCards.forEach(c => c.classList.remove('active-tab', 'is-expanded'));
                card.classList.add('active-tab', 'is-expanded');
            }
        } else {
            // Hành vi ACCORDION trên PC: Đóng/mở cả hàng ngang cùng lúc
            const isExpanded = card.classList.contains('is-expanded');
            allCards.forEach(c => {
                if (isExpanded) {
                    c.classList.remove('is-expanded', 'active-tab');
                } else {
                    c.classList.add('is-expanded', 'active-tab');
                }
            });
        }
    }
</script>
{{-- jQuery & Bootstrap JS đã nạp ở layout --}}
<script defer>
    (function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        initDemNguoc();
        initModal();
        initBoLocVaSapXep();
        initXemThem();
        initLenDauTrang();
    });

    function initDemNguoc() {
        var elEndTime = document.getElementById('lrFlashEndTime');
        if (!elEndTime) return;

        var endTime = new Date(elEndTime.textContent.trim().replace(/-/g, '/')).getTime();
        var boxD = document.querySelector('.lr-cd-box[data-unit="d"]');
        var boxH = document.querySelector('.lr-cd-box[data-unit="h"]');
        var boxM = document.querySelector('.lr-cd-box[data-unit="m"]');
        var boxS = document.querySelector('.lr-cd-box[data-unit="s"]');

        function capNhat() {
            var conLai = endTime - new Date().getTime();
            if (conLai <= 0) {
                [boxD, boxH, boxM, boxS].forEach(function (el) { if (el) el.textContent = '00'; });
                return;
            }
            var d = Math.floor(conLai / 86400000);
            var h = Math.floor((conLai % 86400000) / 3600000);
            var m = Math.floor((conLai % 3600000) / 60000);
            var s = Math.floor((conLai % 60000) / 1000);
            if (boxD) boxD.textContent = padSo(d);
            if (boxH) boxH.textContent = padSo(h);
            if (boxM) boxM.textContent = padSo(m);
            if (boxS) boxS.textContent = padSo(s);
        }
        function padSo(n) { return n.toString().padStart(2, '0'); }

        capNhat();
        setInterval(capNhat, 1000);
    }

    function initModal() {
        var overlay = document.getElementById('lrTermsModal');
        var openBtn = document.querySelector('[data-target="#lrTermsModal"]');
        var closeBtn = document.getElementById('lrCloseTerms');
        var closeBtn2 = document.getElementById('lrCloseTerms2');
        if (!overlay) return;

        function open() {
            overlay.classList.add('is-open');
            overlay.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        }
        function close() {
            overlay.classList.remove('is-open');
            overlay.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        if (openBtn) openBtn.addEventListener('click', open);
        if (closeBtn) closeBtn.addEventListener('click', close);
        if (closeBtn2) closeBtn2.addEventListener('click', close);
        overlay.addEventListener('click', function (e) { if (e.target === overlay) close(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    }

    var HANG_LIST = ['dong', 'vang', 'kimcuong'];
    var trangThai = {
        tuKhoa: '',
        sapXep: 'default',
        soLuongHienThi: { dong: layItemsPerLoad(), vang: layItemsPerLoad(), kimcuong: layItemsPerLoad() }
    };
    var refs = {};

    function layItemsPerLoad() {
        return (window.LR_CONFIG && window.LR_CONFIG.itemsPerLoad) || 8;
    }

    function vietHoa(s) { return s.charAt(0).toUpperCase() + s.slice(1); }

    function initBoLocVaSapXep() {
        HANG_LIST.forEach(function (hang) {
            var grid = document.getElementById('lrGrid' + vietHoa(hang));
            if (!grid) return;
            refs[hang] = {
                grid: grid,
                cards: Array.prototype.slice.call(grid.querySelectorAll('.lr-card')),
                empty: document.getElementById('lrEmpty' + vietHoa(hang)),
                loadMoreWrap: document.getElementById('lrLoadMore' + vietHoa(hang)),
                btnMore: document.querySelector('#lrLoadMore' + vietHoa(hang) + ' .lr-btn-more'),
                countEl: document.getElementById('lrCount' + vietHoa(hang))
            };
        });

        var inputTimKiem = document.getElementById('lrSearchInput');
        var timer = null;
        if (inputTimKiem) {
            inputTimKiem.addEventListener('input', function () {
                clearTimeout(timer);
                var giaTri = inputTimKiem.value;
                timer = setTimeout(function () {
                    trangThai.tuKhoa = giaTri.trim().toLowerCase();
                    HANG_LIST.forEach(function (h) { trangThai.soLuongHienThi[h] = layItemsPerLoad(); });
                    renderLaiTatCa();
                }, 250);
            });
        }

        var selectSapXep = document.getElementById('lrSortSelect');
        if (selectSapXep) {
            selectSapXep.addEventListener('change', function () {
                trangThai.sapXep = selectSapXep.value;
                renderLaiTatCa();
            });
        }

        renderLaiTatCa();
    }

    function locTheoDieuKien(the) {
        return trangThai.tuKhoa === '' || the.getAttribute('data-name').indexOf(trangThai.tuKhoa) !== -1;
    }

    function sapXepDanhSach(ds) {
        var arr = ds.slice();
        switch (trangThai.sapXep) {
            case 'price-asc': arr.sort(function (a, b) { return layGiaTriSo(a, 'data-price') - layGiaTriSo(b, 'data-price'); }); break;
            case 'price-desc': arr.sort(function (a, b) { return layGiaTriSo(b, 'data-price') - layGiaTriSo(a, 'data-price'); }); break;
            case 'discount-desc': arr.sort(function (a, b) { return layGiaTriSo(b, 'data-discount') - layGiaTriSo(a, 'data-discount'); }); break;
            case 'name-asc': arr.sort(function (a, b) { return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name')); }); break;
            default: break;
        }
        return arr;
    }

    function layGiaTriSo(el, attr) { return parseFloat(el.getAttribute(attr)) || 0; }

    function renderLaiTatCa() {
        HANG_LIST.forEach(renderLaiHang);
    }

    function renderLaiHang(hang) {
        var r = refs[hang];
        if (!r) return;

        r.cards.forEach(function (the) { the.classList.remove('is-visible'); });

        var ketQua = r.cards.filter(locTheoDieuKien);
        ketQua = sapXepDanhSach(ketQua);
        ketQua.forEach(function (the) { r.grid.appendChild(the); });

        var hienThi = ketQua.slice(0, trangThai.soLuongHienThi[hang]);
        hienThi.forEach(function (the) { the.classList.add('is-visible'); });

        if (ketQua.length === 0) {
            if (r.empty) r.empty.classList.remove('d-none');
            if (r.loadMoreWrap) r.loadMoreWrap.classList.add('d-none');
        } else {
            if (r.empty) r.empty.classList.add('d-none');
            if (r.loadMoreWrap) r.loadMoreWrap.classList.remove('d-none');
        }

        if (r.btnMore) {
            if (hienThi.length >= ketQua.length) {
                r.btnMore.classList.add('d-none');
            } else {
                r.btnMore.disabled = false;
            }
        }

        if (r.countEl) r.countEl.textContent = hienThi.length;
    }

    function initXemThem() {
        document.querySelectorAll('.lr-btn-more').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var hang = btn.getAttribute('data-hang');
                trangThai.soLuongHienThi[hang] += layItemsPerLoad();
                renderLaiHang(hang);
            });
        });
    }

    function initLenDauTrang() {
        var btn = document.getElementById('lrBackTop');
        if (!btn) return;
        window.addEventListener('scroll', function () {
            if (window.scrollY > 400) { btn.classList.add('is-visible'); }
            else { btn.classList.remove('is-visible'); }
        });
        btn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
})();
</script>
@stop