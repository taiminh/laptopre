@php
    $mobIsEn = (function_exists('current_locale') && current_locale() === 'en');
    $featuredTiles = \App\Support\CategoryVisibility::filterLinkItems([
        [
            'url' => '/khuyen-mai',
            'img' => '/templates/laptopre/assets/images/mob-menu/featured/1.png',
            'label' => ui('header.promotions', $mobIsEn ? 'Deals & Promos' : 'Khuyến mãi'),
            'accent' => true,
        ],
        [
            'url' => '/laptop-moi',
            'img' => '/templates/laptopre/assets/images/mob-menu/featured/2.png',
            'label' => ui('header.laptop_new_item', $mobIsEn ? 'New Laptops' : 'Laptop mới'),
            'accent' => false,
        ],
        [
            'url' => '/laptop-cu',
            'img' => '/templates/laptopre/assets/images/mob-menu/featured/3.png',
            'label' => ui('header.laptop_used', $mobIsEn ? 'Used Laptops' : 'Laptop cũ'),
            'accent' => false,
        ],
        [
            'url' => '/may-ban',
            'img' => '/templates/laptopre/assets/images/mob-menu/featured/4.png',
            'label' => ui('nav.pc_desktop', $mobIsEn ? 'Desktop PCs' : 'Máy bàn PC'),
            'accent' => false,
        ],
        [
            'url' => '/man-hinh-may-tinh',
            'img' => '/templates/laptopre/assets/images/mob-menu/featured/5.png',
            'label' => ui('nav.monitor', $mobIsEn ? 'Monitors' : 'Màn hình'),
            'accent' => false,
        ],
        [
            'url' => '/phu-kien',
            'img' => '/templates/laptopre/assets/images/mob-menu/featured/6.png',
            'label' => ui('header.accessories', $mobIsEn ? 'Accessories' : 'Phụ kiện'),
            'accent' => false,
        ],
        [
            'url' => '/tin-tuc',
            'img' => '/templates/laptopre/assets/images/mob-menu/featured/7.png',
            'label' => ui('header.news', $mobIsEn ? 'Tech News' : 'Tin công nghệ'),
            'accent' => false,
        ],
        [
            'url' => '/phan-mem',
            'img' => '/templates/laptopre/assets/images/mob-menu/featured/8.png',
            'label' => ui('nav.software', $mobIsEn ? 'Software' : 'Phần mềm'),
            'accent' => false,
        ],
        [
            'url' => '/cau-hoi-thuong-gap',
            'img' => '/templates/laptopre/assets/images/mob-menu/featured/9.png',
            'label' => ui('header.faq_policy', $mobIsEn ? 'Policies' : 'Chính sách'),
            'accent' => false,
        ],
    ], 'url');

    $utilityTiles = \App\Support\CategoryVisibility::filterLinkItems([
        [
            'url' => '/laptop-moi-nhap-khau',
            'img' => '/templates/laptopre/assets/images/mob-menu/highlights/3.png',
            'label' => ui('home.cat_laptop_import', $mobIsEn ? 'Imported Laptops' : 'Laptop nhập khẩu'),
        ],
        [
            'url' => '/laptop-gaming',
            'img' => '/templates/laptopre/assets/images/mob-menu/highlights/4.png',
            'label' => ui('header.laptop_gaming', 'Laptop Gaming'),
        ],
        [
            'url' => '/linh-kien-pc',
            'img' => '/templates/laptopre/assets/images/mob-menu/highlights/7.png',
            'label' => ui('header.upgrade_parts', $mobIsEn ? 'RAM & SSD Upgrades' : 'Linh kiện RAM/SSD'),
        ],
        [
            'url' => '/cau-hoi-thuong-gap/doi-cu-lay-moi',
            'img' => '/templates/laptopre/assets/images/mob-menu/highlights/8.png',
            'label' => ui('header.trade_in', $mobIsEn ? 'Trade-In Upgrade' : 'Thu cũ đổi mới'),
        ],
        [
            'url' => '/ban-hang-doanh-nghiep',
            'img' => '/templates/laptopre/assets/images/mob-menu/highlights/9.png',
            'label' => ui('header.b2b_vat', $mobIsEn ? 'B2B Full VAT' : 'Doanh nghiệp VAT'),
        ],
        [
            'url' => '/cau-hoi-thuong-gap/huong-dan-va-tra-cuu-bao-hanh',
            'img' => '/templates/laptopre/assets/images/mob-menu/highlights/10.png',
            'label' => ui('header.wincare_warranty', $mobIsEn ? 'WinCare Warranty' : 'Bảo hành WinCare'),
        ],
    ], 'url');

    $temBadges = \App\Support\CategoryVisibility::filterLinkItems([
        [
            'url'  => '/laptop-moi',
            'tone' => 'sapphire',
            'ico'  => 'fas fa-certificate',
            'alt'  => $mobIsEn ? 'Genuine • Full VAT' : 'Chính hãng • Full VAT',
        ],
        [
            'url'  => '/laptop-cu',
            'tone' => 'gold',
            'ico'  => 'fas fa-gem',
            'alt'  => $mobIsEn ? 'Original • 99% Like New' : 'Nguyên Zin • Đẹp 99%',
        ],
        [
            'url'  => '/khuyen-mai',
            'tone' => 'rose',
            'ico'  => 'fas fa-fire-alt',
            'alt'  => $mobIsEn ? 'Deep Clearance Sale' : 'Giảm sâu kịch sàn',
        ],
        [
            'url'  => '/cau-hoi-thuong-gap/chi-nhanh-cac-cua-hang-thanh-huong',
            'tone' => 'cobalt',
            'ico'  => 'fas fa-shipping-fast',
            'alt'  => $mobIsEn ? '3 Regions • 2h Delivery' : 'Sẵn kho 3 miền • Giao 2h',
        ],
    ], 'url');

    $mobBannerExt = $mobIsEn ? '-en.jpg' : '.jpg';
    $promoBanners = [
        [
            'url' => '/khuyen-mai',
            'img' => '/templates/laptopre/assets/images/mob-menu/banners/1' . $mobBannerExt,
            'alt' => $mobIsEn ? 'Year-end Laptop Clearance Deals' : 'Săn Laptop Cuối Năm - Sẵn Kho Giá Chạm Đáy',
        ],
        [
            'url' => '/cau-hoi-thuong-gap/doi-cu-lay-moi',
            'img' => '/templates/laptopre/assets/images/mob-menu/banners/2' . $mobBannerExt,
            'alt' => $mobIsEn ? 'High Value Laptop Trade-in Program' : 'Thu Laptop Cũ Giá Cao - Lên Đời Siêu Dễ',
        ],
        [
            'url' => '/laptop-cu',
            'img' => '/templates/laptopre/assets/images/mob-menu/banners/3' . $mobBannerExt,
            'alt' => $mobIsEn ? 'Verified Used Laptops - Save up to 50%' : 'Laptop Cũ Zin Tuyển Chọn - Tiết Kiệm Đến 50%',
        ],
        [
            'url' => '/ban-hang-doanh-nghiep',
            'img' => '/templates/laptopre/assets/images/mob-menu/banners/4' . $mobBannerExt,
            'alt' => $mobIsEn ? 'Business & Workstation B2B Solutions' : 'Laptop Doanh Nhân & Workstation - Giải Pháp B2B',
        ],
    ];

    $catPromoMap = [
        'khuyen-mai' => [
            'banner'  => '/templates/laptopre/assets/images/mob-menu/banners/1' . $mobBannerExt . '?v=4',
            'url'     => '/khuyen-mai',
            'alt'     => $mobIsEn ? 'Year-end Laptop Deals' : 'Săn Laptop Cuối Năm - Giá Chạm Đáy',
            'temTone' => 'rose',
            'temIco'  => 'fas fa-fire-alt',
            'temAlt'  => $mobIsEn ? 'Deep Clearance Sale' : 'Giảm sâu kịch sàn',
        ],
        'laptop-moi' => [
            'banner'  => '/templates/laptopre/assets/images/mob-menu/banners/1' . $mobBannerExt . '?v=4',
            'url'     => '/laptop-moi',
            'alt'     => $mobIsEn ? 'Genuine Laptops Full VAT' : 'Đại lý phân phối chính hãng Full VAT',
            'temTone' => 'sapphire',
            'temIco'  => 'fas fa-certificate',
            'temAlt'  => $mobIsEn ? 'Genuine • Full VAT' : 'Chính hãng • Full VAT',
        ],
        'may-ban' => [
            'banner'  => '/templates/laptopre/assets/images/mob-menu/banners/4' . $mobBannerExt . '?v=4',
            'url'     => '/ban-hang-doanh-nghiep',
            'alt'     => $mobIsEn ? 'PC & B2B Workstation Solutions' : 'Giải Pháp B2B & Máy Trạm Doanh Nghiệp',
            'temTone' => 'cobalt',
            'temIco'  => 'fas fa-shipping-fast',
            'temAlt'  => $mobIsEn ? 'Nationwide • 2h Delivery' : 'Sẵn kho 3 miền • Giao 2h',
        ],
        'laptop-macbook' => [
            'banner'  => '/templates/laptopre/assets/images/mob-menu/banners/3' . $mobBannerExt . '?v=4',
            'url'     => '/laptop-macbook',
            'alt'     => $mobIsEn ? 'Curated MacBook Deals' : 'Laptop Zin Tuyển Chọn - Bảo Hành WinCare',
            'temTone' => 'gold',
            'temIco'  => 'fas fa-gem',
            'temAlt'  => $mobIsEn ? 'Original • 99% Like New' : 'Nguyên Zin • Đẹp 99%',
        ],
    ];
@endphp

<div class="th-mob-pane is-active" data-pane="featured">
  <div class="th-mob-tem-grid" aria-label="{{ ui('header.trust_highlights', $mobIsEn ? 'Service Commitments' : 'Cam kết dịch vụ') }}">
    @foreach($temBadges as $tem)
      <a href="{{ locale_url($tem['url']) }}" class="th-mob-tem-link">
        <span class="th-mob-tem-pill is-{{ $tem['tone'] }}">
          <span class="th-mob-tem-ico" aria-hidden="true"><i class="{{ $tem['ico'] }}"></i></span>
          <span class="th-mob-tem-txt">{{ $tem['alt'] }}</span>
        </span>
      </a>
    @endforeach
  </div>

  <div class="th-mob-group-hd">
    <span>{{ ui('header.featured_industries', $mobIsEn ? 'Top Categories' : 'Ngành hàng nổi bật') }}</span>
  </div>
  <div class="th-mob-grid">
    @foreach($featuredTiles as $ft)
      <a href="{{ locale_url($ft['url']) }}" class="th-mob-tile {{ $ft['accent'] ? 'is-accent' : '' }}">
        <div class="th-mob-tile-img is-drive-icon">
          <img src="{{ $ft['img'] }}" alt="{{ $ft['label'] }}" width="48" height="48" loading="eager" decoding="async">
        </div>
        <span>{{ $ft['label'] }}</span>
      </a>
    @endforeach
  </div>

  <div class="th-mob-group-hd mt-3">
    <span>{{ ui('header.hot_programs', $mobIsEn ? 'Promotions & Trade-In' : 'Ưu đãi & Chương trình') }}</span>
  </div>
  <div class="th-mob-banner-track">
    @foreach($promoBanners as $bn)
      <a href="{{ locale_url($bn['url']) }}" class="th-mob-banner-card">
        <img src="{{ $bn['img'] }}?v=3" alt="{{ $bn['alt'] }}" width="1000" height="380" loading="lazy" decoding="async">
      </a>
    @endforeach
  </div>

  <div class="th-mob-group-hd mt-3">
    <span>{{ ui('header.special_services', $mobIsEn ? 'Special Services & Solutions' : 'Tiện ích & Nhóm chuyên biệt') }}</span>
  </div>
  <div class="th-mob-grid">
    @foreach($utilityTiles as $ut)
      <a href="{{ locale_url($ut['url']) }}" class="th-mob-tile">
        <div class="th-mob-tile-img is-drive-icon">
          <img src="{{ $ut['img'] }}" alt="{{ $ut['label'] }}" width="48" height="48" loading="lazy" decoding="async">
        </div>
        <span>{{ $ut['label'] }}</span>
      </a>
    @endforeach
  </div>

  <div class="th-mob-group-hd mt-3">
    <span>{{ ui('header.support_account', $mobIsEn ? 'Customer Support' : 'Khách hàng & Hỗ trợ') }}</span>
  </div>
  <div class="th-mob-quick-list">
    <a href="{{ locale_url('/cau-hoi-thuong-gap') }}" class="th-mob-quick-row">
      <i class="fas fa-shield-alt"></i>
      <span>{{ ui('header.faq_policy', $mobIsEn ? 'Policies & FAQ' : 'Chính sách & FAQ') }}</span>
      <i class="fas fa-chevron-right ml-auto"></i>
    </a>
    <a href="{{ locale_url('/lich-su-mua-hang') }}" class="th-mob-quick-row">
      <i class="fas fa-box-open"></i>
      <span>{{ ui('header.order_history', $mobIsEn ? 'Track Your Order' : 'Tra cứu đơn hàng') }}</span>
      <i class="fas fa-chevron-right ml-auto"></i>
    </a>
    <a href="{{ locale_url('/cau-hoi-thuong-gap/chi-nhanh-cac-cua-hang-thanh-huong') }}" class="th-mob-quick-row">
      <i class="fas fa-map-marker-alt"></i>
      <span>{{ ui('header.store_list', $mobIsEn ? 'Stores (Da Nang · Hanoi · HCMC)' : 'Danh sách cửa hàng (Đà Nẵng · Hà Nội · TP.HCM)') }}</span>
      <i class="fas fa-chevron-right ml-auto"></i>
    </a>
    <a href="{{ locale_url('/ban-hang-doanh-nghiep') }}" class="th-mob-quick-row">
      <i class="fas fa-building"></i>
      <span>{{ ui('header.b2b', $mobIsEn ? 'Enterprise B2B Sales' : 'Bán hàng doanh nghiệp') }}</span>
      <i class="fas fa-chevron-right ml-auto"></i>
    </a>
    <a href="tel:{{ $hotlineData['phone'] }}" class="th-mob-quick-row is-hotline" onclick="return {{ $hotlineData['conversion'] }};">
      <i class="fas fa-phone-alt"></i>
      <span>Hotline: <strong>{{ $hotlineData['display'] }}</strong></span>
      <i class="fas fa-chevron-right ml-auto"></i>
    </a>
  </div>
</div>

@foreach(($header_category ?? collect()) as $category)
@php
    $catSlugNorm = ltrim(strtolower((string) $category->slug), '/');
    $catPromo = $catPromoMap[$catSlugNorm] ?? null;
@endphp
<div class="th-mob-pane" data-pane="cat-{{ $category->id }}">
  <a href="{{ locale_url('/' . $category->slug) }}" class="th-mob-viewall">
    <span>{{ ui('common.view_all', $mobIsEn ? 'View all' : 'Xem tất cả') }} {{ $category->tr('name') }}</span>
    <i class="fas fa-chevron-right"></i>
  </a>

  @if($catPromo)
    <div class="th-mob-cat-promo">
      <a href="{{ locale_url($catPromo['url']) }}" class="th-mob-cat-banner">
        <img src="{{ $catPromo['banner'] }}?v=2" alt="{{ $catPromo['alt'] }}" width="1000" height="380" loading="lazy" decoding="async">
      </a>
      <div class="th-mob-cat-tem">
        <a href="{{ locale_url($catPromo['url']) }}" class="th-mob-tem-link">
          <span class="th-mob-tem-pill is-{{ $catPromo['temTone'] }}">
            <span class="th-mob-tem-ico" aria-hidden="true"><i class="{{ $catPromo['temIco'] }}"></i></span>
            <span class="th-mob-tem-txt">{{ $catPromo['temAlt'] }}</span>
          </span>
        </a>
      </div>
    </div>
  @endif

  @if($category->child->count() > 0)
    @foreach($category->child as $children)
      @if($children->child->count() > 0)
        <div class="th-mob-group-hd">
          <a href="{{ locale_url('/' . $children->slug) }}">{{ $children->tr('name') }} <i class="fas fa-chevron-right"></i></a>
        </div>
        <div class="th-mob-grid">
          @foreach($children->child as $child)
            @include('templates.laptop._mob_tile', ['tileItem' => $child, 'parentCategory' => $category])
          @endforeach
        </div>
      @endif
    @endforeach

    @php
      $flatChildren = $category->child->filter(function ($ch) { return $ch->child->count() === 0; });
    @endphp
    @if($flatChildren->count() > 0)
      <div class="th-mob-grid mt-2">
        @foreach($flatChildren as $ch)
          @include('templates.laptop._mob_tile', ['tileItem' => $ch, 'parentCategory' => $category])
        @endforeach
      </div>
    @endif
  @else
    <div class="th-mob-quick-list">
      <a href="{{ locale_url('/khuyen-mai') }}" class="th-mob-quick-row">
        <i class="fas fa-bolt"></i><span>{{ ui('header.promotions', $mobIsEn ? 'Promotions & Deals' : 'Chương trình khuyến mãi') }}</span><i class="fas fa-chevron-right ml-auto"></i>
      </a>
      <a href="{{ locale_url('/cau-hoi-thuong-gap') }}" class="th-mob-quick-row">
        <i class="fas fa-shield-alt"></i><span>{{ ui('header.faq_policy', $mobIsEn ? 'Policies & Warranty' : 'Chính sách & Bảo hành') }}</span><i class="fas fa-chevron-right ml-auto"></i>
      </a>
    </div>
  @endif
</div>
@endforeach
