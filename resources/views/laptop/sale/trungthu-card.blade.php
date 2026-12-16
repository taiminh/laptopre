{{--
    PARTIAL: THẺ SẢN PHẨM MÙA TRUNG THU - TRANH TRAN DEAL NGOT
    Đặt tại: resources/views/pages/sale/partials/san-pham-card-trungthu.blade.php
    Biến truyền vào: $sp (object chuẩn hoá từ trungthu.blade.php)

    Theme Trung Thu với màu sắc ấm áp: vàng cam, đỏ trung thu
--}}
<div class="tt-card"
     data-group="{{ $sp->nhom }}"
     data-price="{{ $sp->gia_km }}"
     data-discount="{{ $sp->giam_gia }}"
     data-name="{{ Illuminate\Support\Str::lower($sp->ten) }}">

    <div class="tt-card-top">
        @if($sp->giam_gia > 0)
            <span class="tt-tag-percent">-{{ $sp->giam_gia }}%</span>
        @else
            <span></span>
        @endif

        @if($sp->logo_hang)
            <img loading="lazy" src="{{ $sp->logo_hang }}" class="tt-brand-logo" alt="{{ $sp->ten_hang }}">
        @endif
    </div>

    <a href="{{ $sp->link }}" class="tt-card-img">
        <img src="/upload/{{ $sp->anh }}" alt="{{ $sp->ten }}" loading="lazy">
    </a>

    @if(!empty($sp->beauty_param) && $sp->nhom != 'van-phong')
    <div class="tt-card-specs">
        {!! $sp->beauty_param !!}
    </div>
    @endif

    <div class="tt-card-body">

        <a href="{{ $sp->link }}" class="tt-card-title">{{ $sp->ten }}</a>

        @if($sp->anh_phu)
            <img loading="lazy" src="{{ $sp->anh_phu }}" class="tt-card-promo-badge" alt="Ưu đãi thêm">
        @endif

        <div class="tt-price">
            <strong class="tt-price-new">{{ number_format($sp->gia_km, 0, ',', '.') }}đ</strong>
            @if($sp->gia > $sp->gia_km)
                <del class="tt-price-old">{{ number_format($sp->gia, 0, ',', '.') }}đ</del>
            @endif
        </div>

        {{-- Badge Trung Thu đặc biệt cho laptop/PC --}}
        @if($sp->nhom == 'laptop-moi' || $sp->nhom == 'pc-laprap' || $sp->nhom == 'pc-dongbo')
        <div class="tt-price">
            <span class="tt-price-moon">🌕 Deal Trung Thu</span>
        </div>
        @endif

        <a href="{{ $sp->link }}" class="tt-btn-buy">
            <i class="fas fa-shopping-cart"></i> Mua Ngay
        </a>
    </div>
</div>