
@php
    $price = $item->color->first()->config->where('active', 1)->first()->price;
    $pro_price = $item->color->first()->config->where('active', 1)->first()->price_promotion;
    $countConfig = $item->color->where('active', 1)->flatMap->config->where('active', 1)->count();
    $brandData = @$item->parameter->where('slug_name', 'hang-san-xuat')->first()->slug_value;
@endphp
<div class="cdt-product" data-brand="{{ isset($brandData) ? $brandData : '' }}" data-price="{{ $pro_price }}" data-discount="{{ $price - $pro_price }}">
    <div class="cdt-product__img">
        <a href="{{ route('laptop.laptop.detail', [$item->type, $item->slug]) }}">
            <img src="/upload/{{ $item->picture }}" alt="{{ $item->name }}" loading="lazy" decoding="async" onload="this.classList.add('loaded')" />
        </a>
        <div class="cdt-product__label">
            <span class="badge badge-danger" style="font-size:11px; padding:4px 8px;">
                -{{ $price > 0 ? round((($price - $pro_price) / $price) * 100) : 0 }}%
            </span>
        </div>
    </div>
    @if($item->type == 'laptop' || $item->type == 'may-ban')
    <div class="sale-card-specs">{!! $item->color->first()->config->where('active', 1)->first()->noibat_param !!}</div>
    @endif
    <div class="cdt-product__info">
        <a href="{{ route('laptop.laptop.detail', [$item->type, $item->slug]) }}" class="cdt-product__name">{{ $item->name }}</a>
        <div class="price_flash_sale mt-auto">
            <strong>{{ number_format($pro_price, 0, ',', '.') }}₫</strong>
            @if($price > $pro_price) <span>{{ number_format($price, 0, ',', '.') }}₫</span> @endif
        </div>
    </div>
</div>