
<div class="sale-card"
     data-group="{{ $sp->nhom }}"
     data-brand="{{ $sp->brand_slug ?? '' }}"
     data-price="{{ $sp->gia_km }}"
     data-discount="{{ $sp->giam_gia }}"
     data-name="{{ Illuminate\Support\Str::lower($sp->ten) }}">

    <div class="sale-card-top">
        @if($sp->giam_gia > 0)
            <span class="sale-tag-percent">-{{ $sp->giam_gia }}%</span>
        @else
            <span></span>
        @endif

        @if($sp->logo_hang)
            <img loading="lazy" src="{{ $sp->logo_hang }}" class="sale-brand-logo" alt="{{ $sp->ten_hang }}">
        @endif
    </div>

    <a href="{{ $sp->link }}" class="sale-card-img">
        <img src="/upload/{{ $sp->anh }}" alt="{{ $sp->ten }}" loading="lazy">
    </a>

    @if(!empty($sp->beauty_param) && $sp->nhom != 'van-phong')
    <div class="sale-card-specs">
            {!! $sp->beauty_param !!}
    </div>
    @endif

    <div class="sale-card-body">

        <a href="{{ $sp->link }}" class="sale-card-title">{{ $sp->ten }}</a>

        @if($sp->anh_phu)
            <img loading="lazy" src="{{ $sp->anh_phu }}" class="sale-card-promo-badge" alt="Ưu đãi thêm">
        @endif

        <div class="sale-price">
            <strong class="sale-price-new">{{ number_format($sp->gia_km, 0, ',', '.') }}₫</strong>
            @if($sp->gia > $sp->gia_km)
                <del class="sale-price-old">{{ number_format($sp->gia, 0, ',', '.') }}₫</del>
            @endif
        </div>
        @if($sp->nhom == 'laptop-moi' || $sp->nhom ==  'pc-laprap' || $sp->nhom == 'pc-dongbo')
        <div class="sale-price sale-price-hs-desktop">
            <span class="sale-price-hs-label">Giá cho HSSV:</span>
            <strong class="sale-price-hs">{{ number_format($sp->gia_km - 300000, 0, ',', '.') }}₫</strong>
        </div>
        <div class="sale-price sale-price-hs-mobile">
            <span class="sale-price-hs-label">Giá cho HSSV:</span>
            <strong class="sale-price-hs">Giảm 300K</strong>
        </div>
        @endif

    </div>
</div>