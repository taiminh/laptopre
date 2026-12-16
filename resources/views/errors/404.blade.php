@extends('templates.laptop.master')

@section('header')
    <title>404 - {{ ui('error.404_title', 'Không tìm thấy trang') }} | Thanh Hương Technology</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="{{ ui('error.404_desc', 'Đường dẫn không tồn tại hoặc sản phẩm đã ngừng kinh doanh. Mời bạn tìm kiếm sản phẩm khác tại Thanh Hương Technology.') }}">
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <style>
        .th-404-wrap { background: #f3f4f6; padding: 28px 0 40px; min-height: 62vh; }
        .th-404-card { background: #fff; border-radius: 14px; padding: 32px 24px; box-shadow: 0 4px 20px rgba(15, 23, 42, .05); text-align: center; }
        .th-404-badge { display: inline-flex; align-items: center; justify-content: center; gap: 10px; font-size: clamp(54px, 11vw, 88px); font-weight: 800; line-height: 1; color: #1b7ad8; letter-spacing: -2px; margin-bottom: 10px; }
        .th-404-badge span { display: inline-flex; align-items: center; justify-content: center; width: clamp(54px, 10vw, 76px); height: clamp(54px, 10vw, 76px); border-radius: 50%; background: linear-gradient(135deg, #ffd400, #ffb800); color: #0b2d52; font-size: clamp(24px, 5vw, 34px); box-shadow: 0 6px 16px rgba(255, 184, 0, .28); }
        .th-404-h1 { font-size: clamp(20px, 4vw, 26px); font-weight: 700; color: #111827; margin: 6px 0 8px; }
        .th-404-sub { font-size: 14px; color: #6b7280; max-width: 560px; margin: 0 auto 20px; line-height: 1.6; }
        .th-404-search { max-width: 520px; margin: 0 auto 18px; display: flex; background: #fff; border: 2px solid #48a3f6; border-radius: 10px; overflow: hidden; }
        .th-404-search input { flex: 1; min-width: 0; border: 0; padding: 11px 14px; font-size: 14px; outline: none; }
        .th-404-search button { border: 0; background: #48a3f6; color: #fff; font-weight: 600; font-size: 14px; padding: 0 18px; cursor: pointer; white-space: nowrap; }
        .th-404-search button:hover { background: #014682; }
        .th-404-cta { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-bottom: 24px; }
        .th-404-btn-home { display: inline-flex; align-items: center; gap: 7px; padding: 10px 20px; border-radius: 8px; background: #48a3f6; color: #fff !important; font-weight: 700; font-size: 14px; text-decoration: none !important; }
        .th-404-btn-call { display: inline-flex; align-items: center; gap: 7px; padding: 10px 18px; border-radius: 8px; background: #fef2f2; color: #dc2626 !important; border: 1px solid #fecaca; font-weight: 700; font-size: 14px; text-decoration: none !important; }
        .th-404-cats { display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; max-width: 820px; margin: 0 auto; }
        .th-404-cat { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; padding: 12px 8px; border-radius: 10px; background: #f8fafc; border: 1px solid #e5e7eb; color: #1f2937 !important; font-size: 12.5px; font-weight: 600; text-decoration: none !important; transition: .15s; min-height: 76px; }
        .th-404-cat:hover { border-color: #48a3f6; background: #eff6ff; color: #1b7ad8 !important; }
        .th-404-cat i { font-size: 18px; color: #1b7ad8; }
        .th-404-suggest { margin-top: 22px; background: #fff; border-radius: 14px; padding: 20px; box-shadow: 0 4px 20px rgba(15, 23, 42, .05); }
        .th-404-suggest-hd { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
        .th-404-suggest-hd h2 { font-size: 17px; font-weight: 700; color: #111827; margin: 0; }
        .th-404-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
        .th-404-prod { display: flex; flex-direction: column; border: 1px solid #eef2f7; border-radius: 10px; padding: 10px; text-decoration: none !important; color: #111827 !important; transition: .15s; background: #fff; }
        .th-404-prod:hover { border-color: #48a3f6; box-shadow: 0 6px 16px rgba(72, 163, 246, .08); }
        .th-404-prod img { width: 100%; height: 150px; object-fit: contain; margin-bottom: 8px; }
        .th-404-prod-name { font-size: 13px; font-weight: 600; line-height: 1.4; height: 37px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; margin-bottom: 6px; }
        .th-404-prod-price { font-size: 14px; font-weight: 700; color: #d70018; }
        @media (max-width: 991px) {
            .th-404-cats { grid-template-columns: repeat(3, 1fr); }
            .th-404-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 575px) {
            .th-404-wrap { padding: 14px 0 28px; }
            .th-404-card { padding: 22px 14px; }
            .th-404-cats { grid-template-columns: repeat(2, 1fr); gap: 8px; }
            .th-404-suggest { padding: 14px; }
            .th-404-prod img { height: 120px; }
        }
    </style>
@stop

@section('content')
@php
    $suggestedProducts = collect();
    try {
        $suggestedProducts = \Illuminate\Support\Facades\Cache::remember('err404_suggested_v1', 1800, function () {
            return \App\Model\Product::with(['color' => function ($q) {
                    $q->where('active', 1)->with(['config' => function ($qc) {
                        $qc->where('active', 1);
                    }]);
                }])
                ->where('active', 1)
                ->where('status', 1)
                ->where('type', 'laptop')
                ->orderBy('condition', 'desc')
                ->orderBy('id', 'desc')
                ->limit(4)
                ->get();
        });
    } catch (\Throwable $e) {
        $suggestedProducts = collect();
    }
@endphp
<section class="th-404-wrap">
    <div class="container">
        <div class="th-404-card">
            <div class="th-404-badge" aria-hidden="true">4<span><i class="fas fa-search"></i></span>4</div>
            <h1 class="th-404-h1">{{ ui('error.404_heading', 'Rất tiếc, không tìm thấy trang bạn yêu cầu!') }}</h1>
            <p class="th-404-sub">
                {{ ui('error.404_sub', 'Liên kết có thể đã bị thay đổi, nhập sai hoặc sản phẩm tạm ngừng kinh doanh. Bạn có thể tìm nhanh sản phẩm bên dưới hoặc chọn danh mục phổ biến.') }}
            </p>

            <form action="{{ locale_url('/tim-kiem') }}" method="get" class="th-404-search" role="search">
                <input type="text" name="title" placeholder="{{ ui('header.search_placeholder_full', 'Bạn cần tìm laptop, PC, màn hình gì?') }}" aria-label="{{ ui('common.search', 'Tìm kiếm') }}">
                <button type="submit"><i class="fas fa-search mr-1"></i> {{ ui('common.search', 'Tìm kiếm') }}</button>
            </form>

            <div class="th-404-cta">
                <a href="{{ locale_url('/') }}" class="th-404-btn-home">
                    <i class="fas fa-home"></i> {{ ui('error.back_home', 'Quay lại trang chủ') }}
                </a>
                <a href="tel:0968886363" class="th-404-btn-call">
                    <i class="fas fa-phone-alt"></i> Hotline: 096 888 6363
                </a>
            </div>

            <div class="th-404-cats">
                <a href="{{ locale_url('/laptop') }}" class="th-404-cat">
                    <i class="fas fa-laptop"></i><span>{{ ui('nav.laptop', 'Laptop') }}</span>
                </a>
                <a href="{{ locale_url('/laptop-cu-re-hon-toi-70') }}" class="th-404-cat">
                    <i class="fas fa-tags"></i><span>{{ ui('nav.used_laptop', 'Laptop Cũ') }}</span>
                </a>
                <a href="{{ locale_url('/may-ban') }}" class="th-404-cat">
                    <i class="fas fa-desktop"></i><span>{{ ui('nav.pc_desktop', 'Máy bàn PC') }}</span>
                </a>
                <a href="{{ locale_url('/man-hinh-may-tinh') }}" class="th-404-cat">
                    <i class="fas fa-tv"></i><span>{{ ui('nav.monitor', 'Màn hình') }}</span>
                </a>
                <a href="{{ locale_url('/phu-kien') }}" class="th-404-cat">
                    <i class="fas fa-keyboard"></i><span>{{ ui('nav.accessories', 'Phụ kiện') }}</span>
                </a>
                <a href="{{ locale_url('/tin-tuc') }}" class="th-404-cat">
                    <i class="fas fa-newspaper"></i><span>{{ ui('nav.news', 'Tin công nghệ') }}</span>
                </a>
            </div>
        </div>

        @if($suggestedProducts->count() > 0)
        <div class="th-404-suggest">
            <div class="th-404-suggest-hd">
                <h2>{{ ui('error.suggested_products', 'Sản phẩm nổi bật gợi ý cho bạn') }}</h2>
                <a href="{{ locale_url('/laptop') }}" style="font-size:13px;font-weight:600;color:#1b7ad8;">
                    {{ ui('common.view_all', 'Xem tất cả') }} <i class="fas fa-angle-right"></i>
                </a>
            </div>
            <div class="th-404-grid">
                @foreach($suggestedProducts as $prod)
                    @php
                        $c = $prod->color->first();
                        $cfg = $c ? $c->config->first() : null;
                        $p = $cfg ? ($cfg->price_promotion ?: $cfg->price) : ($prod->min_price ?? 0);
                        $href = locale_url(route('laptop.laptop.detail', [$prod->type, $prod->slug], false));
                    @endphp
                    <a href="{{ $href }}" class="th-404-prod">
                        <img loading="lazy" src="/upload/{{ $prod->resize_picture ?: $prod->picture }}" alt="{{ $prod->tr('name') }}">
                        <div class="th-404-prod-name">{{ $prod->tr('name') }}</div>
                        @if($p > 0)
                            <div class="th-404-prod-price">{{ number_format($p, 0, ',', '.') }}₫</div>
                        @else
                            <div class="th-404-prod-price" style="color:#1b7ad8;">{{ ui('product.call_us', 'Vui lòng gọi') }}</div>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</section>
@stop
