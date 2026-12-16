
<div class="lr-card {{ $sp->hang }}"
     data-hang="{{ $sp->hang }}"
     data-price="{{ $sp->gia_km }}"
     data-discount="{{ $sp->giam_gia }}"
     data-name="{{ Illuminate\Support\Str::lower($sp->ten) }}">

    <div class="lr-card-top">
        @if($sp->giam_gia > 0)
            <span class="lr-tag-percent">-{{ $sp->giam_gia }}%</span>
        @else
            <span class="lr-tag-build"><i class="fas fa-tools"></i> Lắp ráp theo yêu cầu</span>
        @endif

        @if($sp->logo_hang)
            <img loading="lazy" src="{{ $sp->logo_hang }}" class="lr-brand-logo" alt="{{ $sp->ten_hang }}">
        @endif
    </div>

    <a href="{{ $sp->link }}" class="lr-card-img">
        <img src="/upload/{{ $sp->anh }}" alt="{{ $sp->ten }}" loading="lazy">
    </a>

    @if(!empty($sp->beauty_param))
    <div class="lr-card-specs">
        {!! $sp->beauty_param !!}
    </div>
    @endif

    <div class="lr-card-body">

        <a href="{{ $sp->link }}" class="lr-card-title">{{ $sp->ten }}</a>

        @if(!empty($sp->qua_tang))
        <div class="lr-gift-badge">
            <i class="fas fa-gift"></i>
            <span><strong>{{ $sp->qua_tang['nhan'] }}:</strong> {{ $sp->qua_tang['qua'] }}</span>
        </div>
        @endif

        <div class="lr-price">
            <strong class="lr-price-new">{{ number_format($sp->gia_km, 0, ',', '.') }}₫</strong>
            @if($sp->gia > $sp->gia_km)
                <del class="lr-price-old">{{ number_format($sp->gia, 0, ',', '.') }}₫</del>
            @endif
        </div>

        <a href="{{ $sp->link }}" class="lr-btn-buy"><i class="fas fa-shopping-cart"></i> Mua ngay</a>
    </div>
</div>