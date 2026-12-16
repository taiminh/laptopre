<!DOCTYPE html>
<html lang="{{ current_locale() }}">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @hasSection('meta_robots')
        @yield('meta_robots')
    @else
        <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1" />
    @endif
    @hasSection('canonical')
        @yield('canonical')
    @else
        <link rel="canonical" href="{{ url()->current() }}" />
    @endif
    @foreach(active_languages() as $seoLang)
    <link rel="alternate" hreflang="{{ $seoLang->hreflang ?: $seoLang->code }}" href="{{ switch_locale_url($seoLang->code) }}" />
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ switch_locale_url(default_locale()) }}" />
    <link rel="preconnect" href="https://ajax.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="preconnect" href="https://maxcdn.bootstrapcdn.com" crossorigin>
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <link rel="dns-prefetch" href="https://fonts.gstatic.com">
    <link rel="dns-prefetch" href="https://www.googletagmanager.com">
    <link rel="dns-prefetch" href="https://analytics.tiktok.com">
    @stack('preload')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"></noscript>
    <link rel="shortcut icon" href="/templates/laptopre/assets/images/shortcut-icon.png" type="image/x-icon">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css"></noscript>
    @if(!request()->is('/', 'en', 'vi', 'khuyen-mai', '*/khuyen-mai'))
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.6.0/slick.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.6.0/slick.min.css"></noscript>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/magnific-popup.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/magnific-popup.min.css"></noscript>
    @endif

    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag() { dataLayer.push(arguments); }
      (function(w, d) {
        if (!w.$) {
          var q = [];
          w._jqQ = q;
          var stub = {
            ready: function(cb) { if (typeof cb === 'function') q.push(cb); return stub; },
            on: function() { return stub; },
            off: function() { return stub; },
            click: function() { return stub; },
            length: 0
          };
          w.$ = w.jQuery = function(fn) {
            if (typeof fn === 'function') q.push(fn);
            return stub;
          };
          w.$.fn = {};
          w.$.ajax = function() {};
          d.addEventListener('DOMContentLoaded', function() {
            if (w.jQuery && !w.jQuery._jqQFlushDone) {
              w.jQuery._jqQFlushDone = true;
              for (var i = 0; i < q.length; i++) {
                try { w.jQuery(q[i]); } catch (err) { console.error(err); }
              }
              q.length = 0;
            }
          });
        }
      })(window, document);
    </script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js" defer></script>
    @if(!request()->is('/', 'en', 'vi', 'khuyen-mai', '*/khuyen-mai'))
    <script src="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.6.0/slick.min.js" defer></script>
    @endif
    @yield('header')
    <meta name="google-site-verification" content="eVRCZHu_Fw8WY88Twsc045pW7nr_ngDPrKum2Fv4rSo" />
    @php $thSuppressTracking = (bool) request()->attributes->get('_th_suppress_tracking', false); @endphp
    <!-- Google Ads & Tag Manager queue stubs with headless/China bot filter -->
    <script>
      window.dataLayer = window.dataLayer || [];
      window.__thIsServerBotSuppressed = {{ $thSuppressTracking ? 'true' : 'false' }};
      window.__thHasAttribution = (function(w, d) {
        try {
          var l = w.location || {};
          if (/[?&](?:gclid|gbraid|wbraid|fbclid|ttclid|utm_source|utm_medium|utm_campaign|gtm_debug|_gl)=/i.test(l.search || '')) return true;
          if (/^\/(?:[a-z]{2}\/)?(?:gio-hang|dat-hang|cart|tai-khoan|lich-su-mua-hang|tra-gop)(?:\/|$)/i.test(l.pathname || '')) return true;
          var ref = (d.referrer || '').trim();
          if (ref !== '') {
            var m = ref.match(/^https?:\/\/([^\/:?#]+)/i);
            if (!m || m[1].toLowerCase() !== String(l.hostname || '').toLowerCase()) return true;
          }
        } catch (e) {}
        return false;
      })(window, document);
      window.__thIsBotBrowser = function() {
        try {
          if (window.__thIsServerBotSuppressed) return true;
          var n = window.navigator || {};
          var ua = String(n.userAgent || '');
          if (n.webdriver === true) return true;
          if (window.callPhantom || window._phantom || window.__nightmare || window.__playwright || window.__pw_manual || window.domAutomation || window.domAutomationController || window.Cypress || document.__selenium_unwrapped || document.__webdriver_evaluate) return true;
          if (/HeadlessChrome|PhantomJS|Playwright|Puppeteer|Selenium|Bytespider|ByteDance|PetalBot|Baiduspider|Sogou|YisouSpider|360Spider|HaosouSpider|Scrapy|python-requests|curl\/|wget\//i.test(ua)) return true;
          if ('languages' in n && (!n.languages || n.languages.length === 0)) return true;
          if (window.outerWidth === 0 && window.outerHeight === 0 && !/Android|iPhone|iPad|Mobile/i.test(ua)) return true;
          if (!window.__thHasAttribution) {
            var lang = String(n.language || n.userLanguage || '').toLowerCase();
            if (/^zh(?:[-_]|$)/.test(lang)) return true;
            var tz = (window.Intl && Intl.DateTimeFormat) ? String(Intl.DateTimeFormat().resolvedOptions().timeZone || '') : '';
            if (/^Asia\/(?:Shanghai|Chongqing|Harbin|Urumqi|Kashgar)$/i.test(tz)) return true;
          }
        } catch (e) {}
        return false;
      };
      window.__thTrackingAllowed = function() {
        return !window.__thIsBotBrowser();
      };
      if (window.__thTrackingAllowed()) {
        gtag('js', new Date());
        gtag('config', 'AW-1005301592');
        window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
      }
    </script>
    <script type="application/ld+json">
        {
        "@context": "https://schema.org",
        "@type": "ComputerStore",
        "name": "{{ current_locale() === 'en' ? 'THANH HUONG TECHNOLOGY - LaptopRe.Vn (Laptops, PCs & Accessories Vietnam)' : 'THANH HƯƠNG TECHNOLOGY - LaptopRe.Vn - LaptopZin.Vn (Laptop & PC Đà Nẵng - Tốt & Rẻ)' }}",
        "alternateName": "Thanh Huong Technology - LaptopRe.Vn",
        "@id": "{{ locale_url('/') }}",
        "logo": "{{ url('/templates/laptopre/assets/images/logo-thanh-huong-xanh-new.png') }}",
        "image": "{{ url('/templates/laptopre/assets/images/logo-thanh-huong-xanh-new.png') }}",
        "description": "{{ current_locale() === 'en' ? 'Trusted laptop, desktop PC, monitor, and computer accessories retailer in Da Nang, Hanoi, and Ho Chi Minh City with official warranty.' : 'Laptop rẻ Đà Nẵng, Laptop Thanh Hương uy tín tại Đà Nẵng, chuyên các dòng laptop Dell, Asus, MacBook, Surface chính hãng.' }}",
        "url": "{{ locale_url('/') }}",
        "telephone": "0969936777",
        "priceRange": "500000VND-100000000VND",
        "address": {
          "@type": "PostalAddress",
          "streetAddress": "143 Ham Nghi, Thanh Khe",
          "addressLocality": "Da Nang",
          "addressRegion": "Da Nang",
          "postalCode": "550000",
          "addressCountry": "VN"
        },
        "geo": {
          "@type": "GeoCoordinates",
          "latitude": 16.0611785,
          "longitude": 108.2110416
        },
        "openingHoursSpecification": {
          "@type": "OpeningHoursSpecification",
          "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"],
          "opens": "08:00",
          "closes": "20:00"
        },
        "sameAs": [
          "https://web.facebook.com/laptop143hamnghi",
          "https://www.youtube.com/@thanhhuongtechnology",
          "https://www.tiktok.com/@laptopre.vn_laptopzin.vn",
          "https://zalo.me/1414521354870825817"
        ]
      }
    </script>
    <!-- TikTok Pixel Queue Stub (network script deferred in footer) -->
    <script>
      !function (w, t) {
        w.TiktokAnalyticsObject = t;
        var ttq = w[t] = w[t] || [];
        ttq.methods = ["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"];
        ttq.setAndDefer = function(t, e) { t[e] = function() { t.push([e].concat(Array.prototype.slice.call(arguments, 0))); }; };
        for (var i = 0; i < ttq.methods.length; i++) ttq.setAndDefer(ttq, ttq.methods[i]);
        ttq.instance = function(t) { for (var e = ttq._i[t] || [], n = 0; n < ttq.methods.length; n++) ttq.setAndDefer(e, ttq.methods[n]); return e; };
        ttq.load = function(e, n) {
          var r = "https://analytics.tiktok.com/i18n/pixel/events.js";
          ttq._i = ttq._i || {}; ttq._i[e] = []; ttq._i[e]._u = r;
          ttq._t = ttq._t || {}; ttq._t[e] = +new Date;
          ttq._o = ttq._o || {}; ttq._o[e] = n || {};
          ttq._deferredSdkId = e;
        };
        if (!w.__thTrackingAllowed || w.__thTrackingAllowed()) {
          ttq.load('DBU2C1JC77UB463C4FCG');
          ttq.page();
        }
      }(window, 'ttq');
    </script>
  </head>
  <body> @yield('dynamic')
    @if(!$thSuppressTracking)
    <!-- Google Tag Manager (noscript) -->
    <noscript>
      <iframe src="https://www.googletagmanager.com/ns.html?id=GTM-N58F22L" height="0" width="0" style="display:none;visibility:hidden"></iframe>
    </noscript>
    <!-- End Google Tag Manager (noscript) -->
    @endif
    <!-- Start Preloader -->
    <div id="preload-block">
      <div class="square-block"></div>
    </div>
    <!-- Preloader End -->
    @php
        $setting_header = \Illuminate\Support\Facades\Cache::remember('setting_header_v1', 1800, function () {
            return App\Model\Setting::where('key', 'header')->first();
        });
        $hotlineData = session()->remember('random_hotline', function () {
            $choices = [
                [
                    'phone' => '0949121368',
                    'display' => '0949 121 368',
                    'conversion' => "gtag_report_conversion('tel:0949121368', 'AW-1005301592/pZevCL_G7oAaENjert8D')"
                ],
                [
                    'phone' => '0968886363',
                    'display' => '096 888 63 63',
                    'conversion' => "gtag_report_conversion('tel:0968886363', 'AW-1005301592/zDNMCOaW6YAaENjert8D')"
                ],
                [
                    'phone' => '0969936777',
                    'display' => '096 993 6777',
                    'conversion' => "gtag_report_conversion('tel:0969936777', 'AW-1005301592/3NvHCLzG7oAaENjert8D')"
                ]
            ];
            return $choices[array_rand($choices)];
        });
    @endphp 
     
    <header class="th-header" id="thDesktopHeader">
      <div class="th-header-main">
        <div class="container p-0" style="margin: 0 auto;">
          <div class="th-main-wrapper">
            <button class="th-menu-toggle d-lg-none" id="th-menu-open" aria-label="{{ ui('header.open_menu', 'Mở menu') }}">
              <i class="fas fa-bars"></i>
            </button>
            <a href="{{ locale_url('/') }}" class="th-logo">
              <img src="/templates/laptopre/assets/images/logo-thanh-huong-trang-new.webp" alt="Thanh Hương Laptop" width="180" height="39" fetchpriority="high" decoding="sync">
            </a>
            <div class="th-search-box d-none d-lg-flex">
              <form action="{{ locale_url('/tim-kiem') }}" class="th-search-form w-100 d-flex" role="search">
                <input type="text" name="title" class="th-search-input liveSearch" aria-label="{{ ui('common.search', 'Tìm kiếm sản phẩm') }}" placeholder="{{ $header_search_suggest['placeholders'][0] ?? ui('header.search_placeholder_full', 'Bạn cần tìm laptop, PC, phụ kiện gì?') }}" value="{{ Request::get('title') }}" autocomplete="off" data-suggest-panel="desktop">
                <button type="submit" class="th-search-btn" aria-label="{{ ui('common.search', 'Tìm kiếm') }}">
                  <i class="fas fa-search" aria-hidden="true"></i>
                </button>
              </form>
              <div class="th-search-suggest-panel th-desk-suggest-panel" id="thDeskSearchSuggest" hidden role="region" aria-label="{{ ui('common.search_suggestions', 'Gợi ý tìm kiếm') }}"></div>
            </div>
            <div class="th-actions">
              @php
                $isEnHdr = current_locale() === 'en';
                $branchesList = \App\Support\BranchCatalog::all($isEnHdr);
                $hdrCustomerLogged = session()->has('current_customer_id');
                $hdrCustomerObj = $hdrCustomerLogged ? \App\Model\StoreCustomer::currentFromSession() : null;
                $hdrVoucherBadge = app(\App\Services\VoucherService::class)->countHeaderBadge($hdrCustomerObj);
              @endphp

              @if(session()->has('current_customer_name'))
                <div class="th-user-wrap">
                    <button type="button" class="th-login-btn th-icon-only-btn is-logged-in" aria-haspopup="true" aria-expanded="false" aria-label="{{ session()->get('current_customer_name') }}">
                        @if(session()->has('current_customer_avatar'))
                            <img loading="lazy" src="{{ session()->get('current_customer_avatar') }}" alt="{{ session()->get('current_customer_name') }}" class="th-header-avatar" width="24" height="24">
                        @else
                            <i class="far fa-user-circle" aria-hidden="true"></i>
                        @endif
                    </button>

                    <div class="th-user-dropdown">
                        <div class="user-dropdown-header">
                            <strong>{{ session()->get('current_customer_name') }}</strong>
                            <small>{{ session()->get('current_customer_phone') ?? ui('header.member_label', 'Thành viên Thanh Hương') }}</small>
                        </div>
                        <ul class="user-dropdown-list">
                            <li>
                                <a href="{{ locale_url('/tai-khoan') }}"><i class="fas fa-user-cog"></i> {{ ui('header.account_info', 'Thông tin tài khoản') }}</a>
                            </li>
                            <li>
                                <a href="{{ locale_url('/tai-khoan/voucher') }}"><i class="fas fa-ticket-alt"></i> {{ $isEnHdr ? 'My Vouchers' : 'Kho Voucher của tôi' }} @if($hdrVoucherBadge > 0)<span class="badge badge-danger ml-1">{{ $hdrVoucherBadge }}</span>@endif</a>
                            </li>
                            <li>
                                <a href="{{ locale_url('/tai-khoan/lich-su-mua-hang') }}"><i class="fas fa-box-open"></i> {{ ui('header.my_orders', 'Đơn hàng của tôi') }}</a>
                            </li>
                            <li>
                                <a href="{{ locale_url('/tai-khoan/lien-he-b2b') }}"><i class="fas fa-building"></i> {{ ui('account.b2b_history_nav', 'Liên hệ Doanh nghiệp (B2B)') }}</a>
                            </li>
                            <li class="logout-item">
                                <a href="{{ locale_url('/dang-xuat') }}"><i class="fas fa-sign-out-alt"></i> {{ ui('header.logout', 'Đăng xuất') }}</a>
                            </li>
                        </ul>
                    </div>
                </div>
              @else
                <button type="button" class="th-login-btn th-icon-only-btn th-hdr-tip" data-toggle="modal" data-target="#zaloAuthModal" data-tooltip="{{ ui('header.login', 'Đăng nhập') }}" aria-label="{{ ui('header.login', 'Đăng nhập') }}">
                    <i class="far fa-user-circle" aria-hidden="true"></i>
                </button>
              @endif

              <button type="button"
                      class="th-voucher-btn th-icon-only-btn th-hdr-tip js-th-voucher-trigger"
                      data-logged-in="{{ $hdrCustomerLogged ? '1' : '0' }}"
                      data-tooltip="{{ $hdrCustomerLogged ? ($isEnHdr ? 'My Vouchers' : 'Kho Voucher') : ($isEnHdr ? 'Voucher · Get 100K' : 'Voucher · Tặng 100K') }}"
                      aria-label="{{ $isEnHdr ? 'Vouchers' : 'Voucher' }}">
                <span class="th-voucher-ico-wrap">
                  <i class="fas fa-ticket-alt" aria-hidden="true"></i>
                  @if($hdrVoucherBadge > 0)
                    <span class="th-voucher-dot" aria-hidden="true"></span>
                  @endif
                </span>
              </button>

              <a href="{{ locale_url('/gio-hang') }}" class="th-cart th-cart-compact th-hdr-tip" data-tooltip="{{ ui('header.cart', 'Giỏ hàng') }}" aria-label="{{ ui('header.cart', 'Giỏ hàng') }}">
                <i class="fas fa-shopping-bag th-cart-icon" aria-hidden="true"></i>
                <span class="th-cart-count {{ Cart::count() > 0 ? 'has-items' : '' }}">{{ Cart::count() }}</span>
              </a>

              <div class="th-city-wrap d-none d-lg-block" id="thBranchWrap">
                <button type="button" class="th-header-pill th-city-pill" id="thBranchPillBtn" aria-haspopup="true" aria-expanded="false" title="{{ $isEnHdr ? 'Showroom System (Da Nang · Hanoi · HCMC)' : 'Hệ thống 4 Chi nhánh: Đà Nẵng · Hà Nội · TP.HCM' }}" data-default-label="{{ $isEnHdr ? 'Showrooms' : 'Đà Nẵng · HN · HCM' }}">
                  <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                  <span id="thBranchPillLabel">{{ $isEnHdr ? 'Showrooms' : 'Đà Nẵng · HN · HCM' }}</span>
                  <i class="fas fa-chevron-down" style="font-size: 9px; opacity: 0.85;" aria-hidden="true"></i>
                </button>
                <div class="th-city-popover" id="thBranchPopover" role="region" aria-label="{{ ui('header.store_list', 'Hệ thống showroom') }}">
                  <div class="th-city-pop-hd">
                    <span>{{ $isEnHdr ? '4 Showroom Branches Nationwide' : 'Hệ thống 4 Chi nhánh toàn quốc' }}</span>
                  </div>
                  @foreach($branchesList as $br)
                    <button type="button"
                            class="th-city-row js-th-branch-option"
                            data-branch-key="{{ $br['key'] }}"
                            data-branch-short="{{ $isEnHdr ? $br['short_en'] : $br['short_vi'] }}">
                      <strong><i class="fas fa-map-pin" aria-hidden="true"></i> {{ $isEnHdr ? $br['title_en'] : $br['title_vi'] }} <i class="fas fa-check-circle th-city-check" aria-hidden="true"></i></strong>
                      <span>{{ $isEnHdr ? $br['address_en'] : $br['address_vi'] }} · {{ $br['phone'] }}</span>
                    </button>
                  @endforeach
                  <a href="{{ locale_url('/cau-hoi-thuong-gap/chi-nhanh-cac-cua-hang-thanh-huong') }}" class="th-city-pop-foot">
                    {{ $isEnHdr ? 'View all showroom maps & hours' : 'Xem bản đồ & giờ mở cửa 4 showroom' }} <i class="fas fa-angle-right" aria-hidden="true"></i>
                  </a>
                </div>
              </div>

              @if(active_languages()->count() > 1)
              <div class="th-lang-switcher" role="navigation" aria-label="Language Switcher">
                @foreach(active_languages() as $navLang)
                  <a href="{{ switch_locale_url($navLang->code) }}"
                     data-no-localize="1"
                     title="{{ $navLang->native_name }}"
                     aria-label="{{ $navLang->native_name }}"
                     class="th-lang-item {{ current_locale() === $navLang->code ? 'is-active' : '' }}">
                    @include('templates.laptop._flag_icon', ['code' => $navLang->code])
                  </a>
                @endforeach
              </div>
              @endif
            </div>
          </div>
        </div>
      </div>
      {{-- Dải ngành hàng trực tiếp trên Header theo cấu trúc Thế Giới Di Động --}}
      <nav class="th-header-catbar d-none d-lg-block" aria-label="{{ ui('header.categories', 'Ngành hàng sản phẩm') }}">
        <div class="container p-0 th-catbar-container">
          @php
            $headerCatMap = [];
            foreach (($header_category ?? collect()) as $hCat) {
                $headerCatMap[ltrim((string) $hCat->slug, '/')] = $hCat;
            }
            $isEnNav = (current_locale() === 'en');
            $menuIndIcons = config('menu_icons.industries', []);
            $headerIndustries = [
                ['slug' => 'laptop-moi',         'url' => '/laptop-moi',         'icon' => $menuIndIcons['laptop-moi']['fa'] ?? 'fas fa-laptop',          'img' => $menuIndIcons['laptop-moi']['img'] ?? '',         'vi' => 'Laptop mới',        'en' => 'New Laptops'],
                ['slug' => 'laptop-cu',          'url' => '/laptop-cu',          'icon' => $menuIndIcons['laptop-cu']['fa'] ?? 'fas fa-tags',            'img' => $menuIndIcons['laptop-cu']['img'] ?? '',          'vi' => 'Laptop cũ',         'en' => 'Used Laptops'],
                ['slug' => 'may-ban',            'url' => '/may-ban',            'icon' => $menuIndIcons['may-ban']['fa'] ?? 'fas fa-desktop',         'img' => $menuIndIcons['may-ban']['img'] ?? '',            'vi' => 'PC - Máy bàn',      'en' => 'Desktop PCs'],
                ['slug' => 'man-hinh-may-tinh',  'url' => '/man-hinh-may-tinh',  'icon' => $menuIndIcons['man-hinh-may-tinh']['fa'] ?? 'fas fa-tv',     'img' => $menuIndIcons['man-hinh-may-tinh']['img'] ?? '',  'vi' => 'Màn hình',          'en' => 'Monitors'],
                ['slug' => 'linh-kien-pc',       'url' => '/linh-kien-pc',       'icon' => $menuIndIcons['linh-kien-pc']['fa'] ?? 'fas fa-microchip',  'img' => $menuIndIcons['linh-kien-pc']['img'] ?? '',       'vi' => 'Linh kiện PC',      'en' => 'PC Parts'],
                ['slug' => 'linh-kien-laptop',   'url' => '/linh-kien-laptop',   'icon' => $menuIndIcons['linh-kien-laptop']['fa'] ?? 'fas fa-memory', 'img' => $menuIndIcons['linh-kien-laptop']['img'] ?? '',   'vi' => 'Linh kiện Laptop',  'en' => 'Laptop Parts'],
                ['slug' => 'phu-kien',           'url' => '/phu-kien',           'icon' => $menuIndIcons['phu-kien']['fa'] ?? 'fas fa-headphones-alt', 'img' => $menuIndIcons['phu-kien']['img'] ?? '',           'vi' => 'Phụ kiện',          'en' => 'Accessories'],
                ['slug' => 'thiet-bi-van-phong', 'url' => '/thiet-bi-van-phong', 'icon' => $menuIndIcons['thiet-bi-van-phong']['fa'] ?? 'fas fa-print', 'img' => $menuIndIcons['thiet-bi-van-phong']['img'] ?? '', 'vi' => 'Thiết bị VP',       'en' => 'Office'],
                ['slug' => 'thiet-bi-mang',      'url' => '/thiet-bi-mang',      'icon' => $menuIndIcons['thiet-bi-mang']['fa'] ?? 'fas fa-wifi',      'img' => $menuIndIcons['thiet-bi-mang']['img'] ?? '',      'vi' => 'Mạng',              'en' => 'Network'],
                ['slug' => 'phan-mem',           'url' => '/phan-mem',           'icon' => $menuIndIcons['phan-mem']['fa'] ?? 'fas fa-shield-alt',      'img' => $menuIndIcons['phan-mem']['img'] ?? '',           'vi' => 'Phần mềm',          'en' => 'Software'],
            ];
            $currPathTrim = trim((string) request()->path(), '/');
            $menuLoc = function_exists('current_locale') ? current_locale() : 'vi';
            $menuIconVer = @filemtime(config_path('menu_icons.php')) ?: 1;
          @endphp
          <ul class="th-catbar-list">
            @foreach ($headerIndustries as $ind)
              @php
                $dbCat = isset($headerCatMap[$ind['slug']]) ? $headerCatMap[$ind['slug']] : null;
                $hasChildren = $dbCat && $dbCat->child && $dbCat->child->count() > 0;
                $slugNoSlash = ltrim($ind['url'], '/');
                $isActiveInd = ($currPathTrim === $slugNoSlash || $currPathTrim === ('en/' . $slugNoSlash));
              @endphp
              <li class="th-catbar-item {{ $hasChildren ? 'has-sub' : '' }} {{ $isActiveInd ? 'is-active' : '' }}" data-ind-slug="{{ $ind['slug'] }}">
                <a href="{{ locale_url($ind['url']) }}" class="th-catbar-link">
                  @if(!empty($ind['img']))
                    <img src="{{ $ind['img'] }}" alt="" class="th-catbar-img-ico" width="16" height="16">
                  @else
                    <i class="{{ $ind['icon'] }}" aria-hidden="true"></i>
                  @endif
                  <span>{{ $isEnNav ? $ind['en'] : $ind['vi'] }}</span>
                  @if ($hasChildren)
                    <i class="fas fa-chevron-down th-catbar-caret" aria-hidden="true"></i>
                  @endif
                </a>
                @if ($hasChildren)
                  {!! \Illuminate\Support\Facades\Cache::remember('th_catbar_mega_v5_' . $menuLoc . '_' . $dbCat->id . '_' . $menuIconVer, 1800, function () use ($dbCat, $all_brands, $ind) {
                      return view('templates.laptop._desktop_catbar_mega', [
                          'dbCat'       => $dbCat,
                          'all_brands'  => $all_brands ?? null,
                          'isRightEdge' => in_array($ind['slug'], ['thiet-bi-van-phong', 'thiet-bi-mang', 'phan-mem'], true),
                      ])->render();
                  }) !!}
                @endif
              </li>
            @endforeach
          </ul>
        </div>
      </nav>
    </header>
    <nav class="nav-menu-wrap th-mob-drawer" id="thMobMenu" aria-label="{{ ui('header.categories', 'Danh mục sản phẩm') }}">
      <div class="th-mob-drawer-hd">
        <a href="{{ locale_url('/') }}" class="th-mob-drawer-logo">
          <img src="/templates/laptopre/assets/images/logo-thanh-huong-xanh-new.webp" alt="Thanh Hương Laptop" width="118" height="26">
        </a>
        <div class="th-mob-drawer-tools">
          @if(active_languages()->count() > 1)
            @foreach(active_languages() as $navLang)
              <a href="{{ switch_locale_url($navLang->code) }}"
                 data-no-localize="1"
                 title="{{ $navLang->native_name }}"
                 aria-label="{{ $navLang->native_name }}"
                 class="th-mob-drawer-lang {{ current_locale() === $navLang->code ? 'is-active' : '' }}">
                @include('templates.laptop._flag_icon', ['code' => $navLang->code])
              </a>
            @endforeach
          @endif
          <button type="button" class="th-mob-drawer-close" id="th-mob-menu-close" aria-label="{{ ui('common.close', 'Đóng menu') }}">
            <i class="fas fa-times"></i>
          </button>
        </div>
      </div>

      {{-- 1 hàng 3 cột gọn gàng trong ≡ Menu: Đăng nhập | Chính sách | Cửa hàng --}}
      <div class="th-mob-drawer-toputil">
        <div class="th-mob-du-links th-mob-du-links-3col">
          @if(session()->has('current_customer_name'))
            <a href="{{ locale_url('/tai-khoan') }}" class="th-mob-du-card is-user">
              @if(session()->has('current_customer_avatar'))
                <img loading="lazy" src="{{ session()->get('current_customer_avatar') }}" alt="{{ session()->get('current_customer_name') }}" class="th-mob-header-avatar" width="20" height="20">
              @else
                <i class="far fa-user-circle" aria-hidden="true"></i>
              @endif
              <span>{{ \Illuminate\Support\Str::limit(session()->get('current_customer_name'), 14) }}</span>
            </a>
          @else
            <button type="button" class="th-mob-du-card is-user" data-toggle="modal" data-target="#zaloAuthModal">
              <i class="far fa-user-circle" aria-hidden="true"></i>
              <span>{{ ui('header.login_short', current_locale() === 'en' ? 'Sign In' : 'Đăng nhập') }}</span>
            </button>
          @endif
          <a href="{{ locale_url('/cau-hoi-thuong-gap') }}" class="th-mob-du-card">
            <i class="fas fa-shield-alt" aria-hidden="true"></i>
            <span>{{ current_locale() === 'en' ? 'Policies' : 'Chính sách' }}</span>
          </a>
          <a href="{{ locale_url('/cau-hoi-thuong-gap/chi-nhanh-cac-cua-hang-thanh-huong') }}" class="th-mob-du-card">
            <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
            <span>{{ current_locale() === 'en' ? 'Stores' : 'Cửa hàng' }}</span>
          </a>
        </div>
        @php
          $mobIsEnBr = current_locale() === 'en';
          $mobBranchesList = \App\Support\BranchCatalog::all($mobIsEnBr);
        @endphp
        <div class="th-mob-branch-dropdown" id="thMobBranchDropdown">
          <select id="thMobBranchSelect" class="sr-only" tabindex="-1" aria-hidden="true">
            <option value="">{{ $mobIsEnBr ? 'Select branch (4 showrooms)' : 'Chọn chi nhánh (4 showroom)' }}</option>
            @foreach($mobBranchesList as $mbr)
              <option value="{{ $mbr['key'] }}">{{ $mobIsEnBr ? $mbr['title_en'] : $mbr['title_vi'] }} ({{ $mbr['phone'] }})</option>
            @endforeach
          </select>
          <button type="button"
                  id="thMobBranchBtn"
                  class="th-mob-branch-trigger"
                  aria-haspopup="listbox"
                  aria-expanded="false"
                  aria-controls="thMobBranchMenu"
                  data-default-label="{{ $mobIsEnBr ? 'Select preferred showroom' : 'Chọn chi nhánh giao dịch' }}">
            <span class="th-mob-branch-ico"><i class="fas fa-store-alt" aria-hidden="true"></i></span>
            <span class="th-mob-branch-txt">
              <span id="thMobBranchLabel">{{ $mobIsEnBr ? 'Select preferred showroom' : 'Chọn chi nhánh giao dịch' }}</span>
            </span>
            <span class="th-mob-branch-badge">4</span>
            <i class="fas fa-chevron-down th-mob-branch-chev" aria-hidden="true"></i>
          </button>
          <div class="th-mob-branch-menu" id="thMobBranchMenu" role="listbox" aria-label="{{ $mobIsEnBr ? 'Showroom list' : 'Danh sách chi nhánh' }}" hidden>
            <div class="th-mob-branch-menu-hd">
              <span>{{ $mobIsEnBr ? 'Choose showroom (save for orders)' : 'Chọn chi nhánh phục vụ (lưu theo phiên)' }}</span>
              <button type="button" class="th-mob-branch-clear js-th-branch-clear">{{ $mobIsEnBr ? 'Reset' : 'Mặc định' }}</button>
            </div>
            @foreach($mobBranchesList as $mbr)
              @php
                $cityTag = stripos($mbr['key'], 'dn') !== false ? 'ĐN' : (stripos($mbr['key'], 'hn') !== false ? 'HN' : 'HCM');
              @endphp
              <button type="button"
                      class="th-mob-branch-opt js-th-branch-option"
                      data-branch-key="{{ $mbr['key'] }}"
                      data-branch-short="{{ ($mobIsEnBr ? $mbr['title_en'] : $mbr['title_vi']) . ' · ' . $mbr['phone'] }}"
                      role="option"
                      aria-selected="false">
                <span class="th-mob-branch-tag">{{ $cityTag }}</span>
                <span class="th-mob-branch-info">
                  <strong>{{ $mobIsEnBr ? $mbr['title_en'] : $mbr['title_vi'] }}</strong>
                  <small>{{ $mobIsEnBr ? $mbr['address_en'] : $mbr['address_vi'] }} · {{ $mbr['phone'] }}</small>
                </span>
                <i class="fas fa-check-circle th-mob-branch-check" aria-hidden="true"></i>
              </button>
            @endforeach
          </div>
        </div>
      </div>

      @php
        $menuIndIconsMap = config('menu_icons.industries', []);
        $mobRailImages = [
            'khuyen-mai'         => $menuIndIconsMap['khuyen-mai']['mobile_img']         ?? '/templates/laptopre/assets/images/featured-real/laptop-moi-nhap-khau.webp',
            'laptop-moi'         => $menuIndIconsMap['laptop-moi']['mobile_img']         ?? '/templates/laptopre/assets/images/featured-real/laptop-moi.webp',
            'laptop-cu'          => $menuIndIconsMap['laptop-cu']['mobile_img']          ?? '/templates/laptopre/assets/images/featured-real/laptop-cu.webp',
            'may-ban'            => $menuIndIconsMap['may-ban']['mobile_img']            ?? '/templates/laptopre/assets/images/featured-real/pc-may-ban.webp',
            'man-hinh-may-tinh'  => $menuIndIconsMap['man-hinh-may-tinh']['mobile_img']  ?? '/templates/laptopre/assets/images/featured-real/man-hinh.webp',
            'phu-kien'           => $menuIndIconsMap['phu-kien']['mobile_img']           ?? '/templates/laptopre/assets/images/featured-real/phu-kien.webp',
            'linh-kien-pc'       => $menuIndIconsMap['linh-kien-pc']['mobile_img']       ?? '/templates/laptopre/assets/images/featured-real/linh-kien-pc.webp',
            'linh-kien-laptop'   => $menuIndIconsMap['linh-kien-laptop']['mobile_img']   ?? '/templates/laptopre/assets/images/featured-real/linh-kien-laptop.webp',
            'thiet-bi-van-phong' => $menuIndIconsMap['thiet-bi-van-phong']['mobile_img'] ?? '/templates/laptopre/assets/images/featured-real/thiet-bi-van-phong.webp',
            'thiet-bi-mang'      => $menuIndIconsMap['thiet-bi-mang']['mobile_img']      ?? '/templates/laptopre/assets/images/featured-real/thiet-bi-mang.webp',
            'phan-mem'           => $menuIndIconsMap['phan-mem']['mobile_img']           ?? '/templates/laptopre/assets/images/featured-real/phan-mem.webp',
            'may-tinh-bang'      => '/templates/laptopre/assets/images/Icon/maytinhbang/icon-apple.png',
        ];
      @endphp
      <div class="th-mob-drawer-body">
        <div class="th-mob-rail" role="tablist">
          <button type="button" class="th-mob-rail-btn is-active" data-tab="featured" role="tab" aria-selected="true">
            <span class="th-mob-rail-ico is-hot-badge"><i class="fas fa-fire" aria-hidden="true"></i></span>
            <span>{{ ui('header.featured', 'Nổi bật') }}</span>
          </button>
          @foreach(($header_category ?? collect()) as $category)
          @php
            $catSlugKey = ltrim(strtolower((string) $category->slug), '/');
            $railImgSrc = $mobRailImages[$catSlugKey] ?? null;
          @endphp
          <button type="button" class="th-mob-rail-btn" data-tab="cat-{{ $category->id }}" role="tab" aria-selected="false">
            <span class="th-mob-rail-ico {{ $railImgSrc ? 'has-img' : '' }}">
              @if($railImgSrc)
                <img src="{{ $railImgSrc }}" alt="" width="28" height="28" loading="lazy" decoding="async">
              @else
                {!! $category->icon ?: '<i class="fas fa-laptop" aria-hidden="true"></i>' !!}
              @endif
            </span>
            <span>{{ $category->tr('name') }}</span>
          </button>
          @endforeach
        </div>

        <div class="th-mob-panes" id="thMobPanes" data-src="{{ locale_url('/laptopre/mobile-drawer-panes') }}?v=9">
          <div class="th-mob-panes-loading text-center py-5 text-muted" style="font-size: 13px;">
            <i class="fas fa-spinner fa-spin mr-1"></i> {{ ui('common.loading', 'Đang tải danh mục...') }}
          </div>
        </div>
      </div>
    </nav>
    <div class="nav-menu-background"></div>

    {{-- MOBILE FIXED CHROME CHUẨN THẾ GIỚI DI ĐỘNG (2 TẦNG GỌN · PADDING 8PX · KÈM ĐIỂM NHẤN GIÁNG SINH) --}}
    @php
      $mobHdrIsEn = current_locale() === 'en';
      $mobHdrLogged = session()->has('current_customer_id') || session()->has('current_customer_name');
      $mobHdrName = $mobHdrLogged ? \Illuminate\Support\Str::limit(trim((string) session()->get('current_customer_name')), 11, '') : '';
    @endphp
    <div class="th-mob-fixed-chrome d-lg-none" id="thMobFixedChrome">
      <nav class="navbar-expand-lg nav-menumobiletablet th-mob-tgdd-hdr" id="thMobileHeader">
        {{-- TẦNG 1: [Logo + Noel] + [Voucher] + [Vị trí Showroom] + [Đăng nhập] --}}
        <div class="th-mob-tgdd-top">
          <a href="{{ locale_url('/') }}" class="th-mob-tgdd-brand" aria-label="Thanh Hương Technology">
            <img src="/templates/laptopre/assets/images/logo-thanh-huong-trang-new.webp" alt="Thanh Hương" width="102" height="22" decoding="sync">
            <span class="th-mob-noel-spark" aria-hidden="true">❄</span>
          </a>

          <button type="button"
                  class="th-mob-tgdd-pill is-voucher js-th-voucher-trigger"
                  data-logged-in="{{ session()->has('current_customer_id') ? '1' : '0' }}"
                  aria-label="Voucher">
            <span class="th-mob-vico">
              <i class="fas fa-ticket-alt" aria-hidden="true"></i>
              <span class="th-voucher-dot" aria-hidden="true"></span>
            </span>
            <span>Voucher</span>
          </button>

          <button type="button"
                  class="th-mob-tgdd-pill is-loc js-th-mob-loc-trigger"
                  id="thMobTopLocBtn"
                  aria-label="{{ $mobHdrIsEn ? 'Select showroom' : 'Chọn chi nhánh showroom' }}">
            <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
            <span id="thMobTopLocLabel">{{ $mobHdrIsEn ? 'Da Nang' : 'Đà Nẵng' }}</span>
          </button>

          @if($mobHdrLogged)
            <a href="{{ locale_url('/tai-khoan') }}" class="th-mob-tgdd-pill is-account" aria-label="{{ session()->get('current_customer_name') }}">
              @if(session()->has('current_customer_avatar'))
                <img loading="lazy" src="{{ session()->get('current_customer_avatar') }}" alt="" class="th-mob-top-avatar" width="16" height="16">
              @else
                <i class="far fa-user-circle" aria-hidden="true"></i>
              @endif
              <span>{{ $mobHdrName !== '' ? $mobHdrName : ($mobHdrIsEn ? 'Account' : 'Tài khoản') }}</span>
            </a>
          @else
            <button type="button"
                    class="th-mob-tgdd-pill is-account"
                    data-toggle="modal"
                    data-target="#zaloAuthModal"
                    aria-label="{{ ui('header.login', 'Đăng nhập') }}">
              <i class="far fa-user" aria-hidden="true"></i>
              <span>{{ $mobHdrIsEn ? 'Sign in' : 'Đăng nhập' }}</span>
            </button>
          @endif
        </div>

        {{-- TẦNG 2: THANH TRẮNG HỢP NHẤT CHUẨN TGDĐ [☰ MENU | 🔍 Tìm kiếm | 🛒 Giỏ hàng] --}}
        <div class="th-mob-tgdd-searchbar">
          <button type="button" class="nav-menu-toggle th-mob-tgdd-menubtn" aria-label="{{ ui('header.open_menu', 'Mở menu') }}">
            <i class="fas fa-bars" aria-hidden="true"></i>
            <span>MENU</span>
          </button>

          <form class="search-mobile th-mob-search-form" action="{{ locale_url('/tim-kiem') }}" role="search">
            <div class="input-search th-mob-search-pill">
              <i class="fas fa-search th-mobile-search-icon" aria-hidden="true"></i>
              <input type="search"
                     enterkeyhint="search"
                     aria-label="{{ ui('common.search', 'Tìm kiếm sản phẩm') }}"
                     class="search liveSearch"
                     name="title"
                     placeholder="{{ $header_search_suggest['placeholders'][0] ?? ui('common.search_placeholder', 'Bạn tìm gì hôm nay?') }}"
                     value="{{ Request::get('title') }}"
                     autocomplete="off"
                     data-suggest-panel="mobile">
            </div>
          </form>

          <a class="cart-contents th-mob-tgdd-cartbtn" href="{{ locale_url('/gio-hang') }}" aria-label="{{ ui('header.cart', 'Giỏ hàng') }}">
            <i class="fas fa-shopping-cart" aria-hidden="true"></i>
            <span class="th-cart-count {{ Cart::count() > 0 ? 'has-items' : '' }}">{{ Cart::count() }}</span>
          </a>
        </div>

        <div class="th-search-suggest-panel th-mob-suggest-panel" id="thMobSearchSuggest" hidden role="region" aria-label="{{ ui('common.search_suggestions', 'Gợi ý tìm kiếm') }}"></div>
        <div class="searchResult"></div>
      </nav>
    </div>
    <!-- ==================== MODAL ĐĂNG NHẬP / ĐĂNG KÝ ==================== -->
    <div class="modal fade th-auth-modal" id="zaloAuthModal" tabindex="-1" role="dialog" aria-labelledby="auth-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 440px;">
            <div class="modal-content">

                <!-- HEADER MODAL -->
                <div class="modal-header th-auth-hero">
                    <div class="th-auth-hero-top">
                        <div>
                            <span class="th-auth-badge">{{ ui('account.login_modal_badge', 'THANH HƯƠNG MEMBER') }}</span>
                            <h5 class="modal-title" id="auth-modal-title">{{ ui('account.login_modal_title', 'Đăng nhập / Đăng ký') }}</h5>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="{{ ui('common.close', 'Đóng') }}">&times;</button>
                    </div>
                    <div class="th-auth-perks">
                        <span><i class="fas fa-shipping-fast"></i> {{ ui('account.benefit_tracking', 'Theo dõi đơn 24/7') }}</span>
                        <span><i class="fas fa-shield-alt"></i> {{ ui('account.benefit_ewarranty', 'Bảo hành điện tử') }}</span>
                        <span><i class="fas fa-gift"></i> {{ ui('account.benefit_offers', 'Ưu đãi thành viên') }}</span>
                    </div>
                </div>

                <div class="modal-body">
                    <div id="authModalAlert" class="th-auth-feedback" style="display: none;" role="alert"></div>

                    <!-- ĐĂNG NHẬP DUY NHẤT BẰNG ZALO OAUTH v4 (1 CHẠM - KHÔNG CẦN OTP / MẬT KHẨU) -->
                    <div id="auth-panel-zalo">
                        @if(session('require_phone_verification'))
                            <div id="step-phone">
                                <p class="th-auth-desc" id="auth-instruction">{{ ui('header.auth_intro', 'Đăng nhập hoặc Tạo tài khoản để nhận nhiều ưu đãi từ Thanh Hương Technology.') }}</p>

                                <form id="form-send-otp" novalidate>
                                    <div class="th-auth-input-wrapper">
                                        <i class="fas fa-phone-alt"></i>
                                        <input type="tel" id="login_phone" class="th-auth-input" placeholder="{{ ui('header.auth_phone_placeholder', 'Nhập số điện thoại') }}" autocomplete="tel" inputmode="tel" maxlength="15" required>
                                    </div>

                                    <div class="th-auth-input-wrapper">
                                        <i class="far fa-user"></i>
                                        <input type="text" id="login_name" class="th-auth-input" placeholder="{{ ui('account.optional_name_placeholder', 'Họ tên của bạn (nếu tạo tài khoản mới)') }}" autocomplete="name" maxlength="100">
                                    </div>

                                    <button type="submit" id="btn-send-otp" class="th-auth-btn th-auth-btn-zalo" style="color: #ffffff;">
                                        <span class="th-auth-btn-icon th-zalo-badge" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" width="20" height="20" xmlns="http://www.w3.org/2000/svg"><path fill="#0068FF" d="M12 2C6.48 2 2 5.92 2 10.75c0 2.74 1.44 5.19 3.71 6.8-.23 1.41-.89 2.75-1.56 3.57-.2.24-.01.6.3.55 1.85-.3 3.76-1.08 4.86-1.69.85.22 1.75.34 2.69.34 5.52 0 10-3.92 10-8.75S17.52 2 12 2z"/><text x="12" y="13.2" text-anchor="middle" fill="#FFFFFF" font-family="Arial,sans-serif" font-weight="800" font-size="7.2">Zalo</text></svg>
                                        </span>
                                        <span style="color: #ffffff;">{{ ui('header.auth_continue_zalo', 'Tiếp tục bằng Zalo') }}</span>
                                    </button>
                                </form>
                            </div>

                            <div id="step-otp" style="display: none; text-align: center;">
                                <div class="th-otp-icon-wrap">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <h4 class="th-otp-heading">{{ ui('header.auth_enter_otp', 'Nhập mã xác nhận') }}</h4>
                                <p class="th-auth-desc th-otp-sub">{{ ui('header.auth_otp_sent_desc', 'Mã OTP gồm 6 số đã được gửi qua Zalo đến SĐT') }}
                                    <br><strong id="display_phone" class="th-otp-phone"></strong>
                                </p>

                                <form id="form-verify-otp" novalidate>
                                    <input type="text" id="login_otp" class="th-auth-otp-input" placeholder="••••••" maxlength="6" inputmode="numeric" autocomplete="one-time-code" required>

                                    <button type="submit" id="btn-verify-otp" class="th-auth-btn th-auth-btn-verify">
                                        {{ ui('header.auth_confirm_otp', 'Xác nhận OTP') }}
                                    </button>

                                    <div class="th-otp-actions-row">
                                        <button type="button" onclick="backToPhone()" class="th-auth-link-btn">
                                            <i class="fas fa-arrow-left"></i> {{ ui('header.auth_change_phone', 'Quay lại đổi số khác') }}
                                        </button>
                                        <button type="button" id="btn-resend-otp" class="th-auth-link-btn is-resend" disabled>
                                            <i class="fas fa-redo-alt"></i> <span id="resend-otp-text">{{ ui('account.resend_otp', 'Gửi lại mã OTP') }}</span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @else
                            <div id="zalo-oauth-box">
                                <div class="th-zalo-gift-callout" id="thZaloVoucherBanner">
                                    <div class="th-zalo-gift-ico"><i class="fas fa-gift" aria-hidden="true"></i></div>
                                    <div class="th-zalo-gift-copy">
                                        <strong>{{ current_locale() === 'en' ? 'Thanh Huong Member Gift: 100,000₫ Laptop Voucher!' : 'Tặng ngay Voucher 100.000₫ mua Laptop!' }}</strong>
                                        <span>{{ current_locale() === 'en' ? 'Exclusive for Thanh Huong members — sign in with 1 tap via Zalo to receive your 100,000₫ Laptop Voucher.' : 'Đặc quyền thành viên Thanh Hương — đăng nhập 1 chạm bằng Zalo nhận ngay Voucher 100.000₫ trong tài khoản.' }}</span>
                                    </div>
                                </div>

                                <p class="th-auth-desc" id="auth-instruction">{{ ui('header.auth_zalo_instant_intro', 'Đăng nhập nhanh chỉ với 1 chạm bằng tài khoản Zalo chính chủ — không cần mật khẩu hay mã xác thực OTP.') }}</p>

                                <a href="{{ route('redirectToZalo', ['locale' => current_locale()]) }}" data-base-href="{{ route('redirectToZalo', ['locale' => current_locale()]) }}" id="btn-zalo-oauth" class="th-auth-btn th-auth-btn-zalo" style="text-decoration: none; color: #ffffff;">
                                    <span class="th-auth-btn-icon th-zalo-badge" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" width="20" height="20" xmlns="http://www.w3.org/2000/svg"><path fill="#0068FF" d="M12 2C6.48 2 2 5.92 2 10.75c0 2.74 1.44 5.19 3.71 6.8-.23 1.41-.89 2.75-1.56 3.57-.2.24-.01.6.3.55 1.85-.3 3.76-1.08 4.86-1.69.85.22 1.75.34 2.69.34 5.52 0 10-3.92 10-8.75S17.52 2 12 2z"/><text x="12" y="13.2" text-anchor="middle" fill="#FFFFFF" font-family="Arial,sans-serif" font-weight="800" font-size="7.2">Zalo</text></svg>
                                    </span>
                                    <span style="color: #ffffff;">{{ ui('header.auth_continue_zalo', 'Tiếp tục bằng Zalo') }}</span>
                                </a>

                                <div class="th-auth-quick-wrap">
                                    <a href="{{ locale_url('/lich-su-mua-hang') }}" class="th-auth-quick-link">
                                        <i class="fas fa-search"></i> {{ ui('account.quick_track_without_login', 'Tra cứu nhanh 1 đơn bằng Mã đơn & SĐT') }}
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- ==================== MODAL VÍ VOUCHER (KHÁCH ĐÃ ĐĂNG NHẬP) ==================== -->
    <div class="modal fade th-voucher-modal" id="thVoucherWalletModal" tabindex="-1" role="dialog" aria-labelledby="th-voucher-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document" style="max-width: 500px;">
            <div class="modal-content">
                <div class="modal-header th-vmodal-hd">
                    <div>
                        <h5 class="modal-title" id="th-voucher-modal-title">
                            <i class="fas fa-ticket-alt mr-1"></i>
                            {{ current_locale() === 'en' ? 'My Vouchers & Offers' : 'Kho Voucher của tôi' }}
                        </h5>
                        <p class="th-vmodal-sub">{{ current_locale() === 'en' ? 'Tap Copy or apply directly on your Checkout page' : 'Chọn dùng ngay tại trang Thanh toán hoặc sao chép mã' }}</p>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ ui('common.close', 'Đóng') }}">&times;</button>
                </div>
                <div class="modal-body" id="thVoucherWalletBody">
                    <div class="text-center py-4 text-muted" style="font-size: 13px;">
                        <i class="fas fa-spinner fa-spin mr-1"></i> {{ ui('common.loading', 'Đang tải danh sách mã giảm giá...') }}
                    </div>
                </div>
                <div class="modal-footer th-vmodal-ft">
                    <a href="{{ locale_url('/tai-khoan/voucher') }}" class="th-vmodal-link">
                        {{ current_locale() === 'en' ? 'Manage all vouchers' : 'Quản lý Kho Voucher' }} <i class="fas fa-angle-right"></i>
                    </a>
                    <a href="{{ locale_url('/gio-hang') }}" class="th-vmodal-cta">
                        <i class="fas fa-shopping-bag"></i> {{ current_locale() === 'en' ? 'Go to Checkout' : 'Tới Giỏ hàng' }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if(session('voucher_welcome_granted') && !request()->is('tai-khoan/voucher', 'en/tai-khoan/voucher'))
        @php $wgToast = session('voucher_welcome_granted'); $wgIsEn = current_locale() === 'en'; @endphp
        <div class="th-vtoast" id="thVoucherWelcomeToast" role="status" aria-live="polite">
            <div class="th-vtoast-ico"><i class="fas fa-gift"></i></div>
            <div class="th-vtoast-body">
                <strong>{{ $wgIsEn ? 'Welcome Gift Unlocked!' : 'Chúc mừng! Tặng bạn Voucher 100K' }}</strong>
                <span>{{ $wgIsEn ? ('Code ' . $wgToast['code'] . ' (' . $wgToast['discount_badge'] . ') is ready in your wallet.') : ('Mã ' . $wgToast['code'] . ' (' . $wgToast['discount_badge'] . ' mua ' . $wgToast['scope_text'] . ') đã có trong ví của bạn.') }}</span>
                <div class="th-vtoast-acts">
                    <button type="button" class="th-vtoast-btn is-copy js-vm-copy" data-code="{{ $wgToast['code'] }}">{{ $wgIsEn ? 'Copy ' . $wgToast['code'] : 'Sao chép ' . $wgToast['code'] }}</button>
                    <a href="{{ locale_url('/tai-khoan/voucher') }}" class="th-vtoast-btn">{{ $wgIsEn ? 'My Vouchers' : 'Xem Kho Voucher' }}</a>
                </div>
            </div>
            <button type="button" class="th-vtoast-close" onclick="document.getElementById('thVoucherWelcomeToast').remove();" aria-label="Close">&times;</button>
        </div>
    @endif

    @section('js-footer') 
    <script>
      window.thSyncZaloReturnUrl = function(nextTarget) {
        var btn = document.getElementById('btn-zalo-oauth');
        if (!btn) return;
        var base = btn.getAttribute('data-base-href') || btn.getAttribute('href') || '/login/zalo';
        var params = [];
        var currentPath = (window.location.pathname || '/') + (window.location.search || '');
        params.push('return_url=' + encodeURIComponent(currentPath));
        if (nextTarget) {
          params.push('next=' + encodeURIComponent(nextTarget));
        }
        var sep = base.indexOf('?') === -1 ? '?' : '&';
        btn.setAttribute('href', base + sep + params.join('&'));
      };

      window.thOpenVoucherAuthModal = function(nextTarget) {
        window.thSyncZaloReturnUrl(nextTarget || '');
        if (window.jQuery && window.jQuery.fn && window.jQuery.fn.modal) {
          window.jQuery('#zaloAuthModal').modal('show');
        }
      };

      document.addEventListener('DOMContentLoaded', function() {
        window.thSyncZaloReturnUrl('');
        if (window.jQuery) {
          window.jQuery('#zaloAuthModal').on('show.bs.modal', function(e) {
            var trig = e && e.relatedTarget ? e.relatedTarget : null;
            var nextT = trig ? (trig.getAttribute('data-next') || '') : '';
            window.thSyncZaloReturnUrl(nextT);
          });
        }
      });

      window.thLoadVoucherWalletModal = function() {
        var body = document.getElementById('thVoucherWalletBody');
        var isEn = @json(current_locale() === 'en');
        if (!body) return;
        body.innerHTML = '<div class="text-center py-4 text-muted" style="font-size:13px;"><i class="fas fa-spinner fa-spin mr-1"></i> ' + (isEn ? 'Loading vouchers...' : 'Đang tải danh sách Voucher...') + '</div>';
        if (window.jQuery && window.jQuery.fn && window.jQuery.fn.modal) {
          window.jQuery('#thVoucherWalletModal').modal('show');
        }
        fetch('/api/my-vouchers?locale=' + (isEn ? 'en' : 'vi'), { credentials: 'same-origin' })
          .then(function(r) { return r.json(); })
          .then(function(data) {
            if (!data || !data.logged_in) {
              if (window.jQuery) window.jQuery('#thVoucherWalletModal').modal('hide');
              window.thOpenVoucherAuthModal('vouchers');
              return;
            }
            var esc = function(s) {
              return String(s == null ? '' : s).replace(/[&<>"']/g, function(ch) {
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch];
              });
            };
            var fmtMoney = function(v) {
              return new Intl.NumberFormat('vi-VN').format(Math.round(Number(v) || 0)) + '₫';
            };
            var html = '';
            if (Array.isArray(data.available) && data.available.length > 0) {
              html += '<div class="th-vm-section-lbl">' + (isEn ? 'In your wallet' : 'Mã giảm giá của bạn') + ' (' + data.available.length + ')</div>';
              data.available.forEach(function(v) {
                html += '<div class="th-vm-card">'
                  + '<div class="th-vm-stub"><strong>' + esc(v.discount_badge) + '</strong><span>' + (v.source === 'zalo_welcome' ? 'Zalo Gift' : 'Voucher') + '</span></div>'
                  + '<div class="th-vm-info">'
                  + '<div class="th-vm-name">' + esc(v.name) + '</div>'
                  + '<div class="th-vm-meta">' + esc(v.scope_text) + (v.min_order > 0 ? (' · ' + (isEn ? 'Min ' : 'Đơn từ ') + fmtMoney(v.min_order)) : '') + '</div>'
                  + '<div class="th-vm-foot"><span class="th-vm-code">' + esc(v.code) + '</span>'
                  + '<button type="button" class="th-vm-copy js-vm-copy" data-code="' + esc(v.code) + '">' + (isEn ? 'Copy' : 'Sao chép') + '</button></div>'
                  + '</div></div>';
              });
            }
            if (Array.isArray(data.public) && data.public.length > 0) {
              html += '<div class="th-vm-section-lbl mt-3">' + (isEn ? 'Available store offers' : 'Ưu đãi công khai khác') + '</div>';
              data.public.forEach(function(v) {
                html += '<div class="th-vm-card is-public">'
                  + '<div class="th-vm-stub"><strong>' + esc(v.discount_badge) + '</strong><span>' + (isEn ? 'Public' : 'Ưu đãi') + '</span></div>'
                  + '<div class="th-vm-info">'
                  + '<div class="th-vm-name">' + esc(v.name) + '</div>'
                  + '<div class="th-vm-meta">' + esc(v.scope_text) + (v.min_order > 0 ? (' · ' + (isEn ? 'Min ' : 'Đơn từ ') + fmtMoney(v.min_order)) : '') + '</div>'
                  + '<div class="th-vm-foot"><span class="th-vm-code">' + esc(v.code) + '</span>'
                  + '<button type="button" class="th-vm-claim js-vm-claim" data-id="' + esc(v.id) + '">' + (isEn ? 'Save' : 'Lưu mã') + '</button></div>'
                  + '</div></div>';
              });
            }
            if (!html) {
              html = '<div class="text-center py-4 text-muted" style="font-size:13px;">' + (isEn ? 'No active vouchers right now.' : 'Hiện chưa có mã giảm giá khả dụng.') + '</div>';
            }
            body.innerHTML = html;
          })
          .catch(function() {
            body.innerHTML = '<div class="text-center py-4 text-danger" style="font-size:13px;">' + (isEn ? 'Unable to load vouchers.' : 'Không tải được danh sách Voucher, vui lòng thử lại.') + '</div>';
          });
      };

      document.addEventListener('click', function(e) {
        var trigger = e.target.closest('.js-th-voucher-trigger');
        if (trigger) {
          e.preventDefault();
          var logged = trigger.getAttribute('data-logged-in') === '1';
          var nextTarget = trigger.getAttribute('data-next') || (window.location.pathname.indexOf('gio-hang') !== -1 ? 'cart' : 'vouchers');
          if (logged) {
            window.thLoadVoucherWalletModal();
          } else {
            window.thOpenVoucherAuthModal(nextTarget);
          }
          return;
        }
        var copyBtn = e.target.closest('.js-vm-copy');
        if (copyBtn) {
          var code = copyBtn.getAttribute('data-code') || '';
          if (navigator.clipboard && code) {
            navigator.clipboard.writeText(code);
          }
          var oldTxt = copyBtn.textContent;
          copyBtn.textContent = '✓';
          setTimeout(function() { copyBtn.textContent = oldTxt; }, 1400);
          return;
        }
        var claimBtn = e.target.closest('.js-vm-claim');
        if (claimBtn) {
          var vid = claimBtn.getAttribute('data-id');
          var csrf = document.querySelector('meta[name="csrf-token"]');
          claimBtn.disabled = true;
          fetch(@json(locale_url('/tai-khoan/voucher/claim')), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
              'X-Requested-With': 'XMLHttpRequest',
              'X-CSRF-TOKEN': csrf ? csrf.getAttribute('content') : ''
            },
            body: 'voucher_id=' + encodeURIComponent(vid)
          }).then(function(r) { return r.json(); }).then(function(res) {
            if (res && res.success) {
              window.thLoadVoucherWalletModal();
            } else {
              claimBtn.disabled = false;
            }
          }).catch(function() { claimBtn.disabled = false; });
        }
      });
    </script>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        var pl = document.getElementById('preload-block');
        if (pl) pl.style.display = 'none';

        if (window.jQuery) {
          jQuery(".mega-menu-custom").hover(function() {
            jQuery(this).children(".drop-menu-main").addClass("show");
          }, function() {
            jQuery(this).children(".drop-menu-main").removeClass("show");
          });
          jQuery('.tu_van_mua_hang').click(function(e) {
            e.stopPropagation();
            var fabMenu = document.getElementsByClassName('icon-cps-fab-menu')[0];
            if (fabMenu) fabMenu.click();
          });
        }

        // Sticky header thuần CSS — 0px layout shift
        var desktopHdr = document.getElementById('thDesktopHeader');
        var mobileHdr = document.getElementById('thMobileHeader');
        var scrollTicking = false;
        function syncHeaderShadow() {
            var scrolled = (window.pageYOffset || document.documentElement.scrollTop) > 10;
            if (desktopHdr) desktopHdr.classList.toggle('is-scrolled', scrolled);
            if (mobileHdr) mobileHdr.classList.toggle('is-scrolled', scrolled);
            scrollTicking = false;
        }
        window.addEventListener('scroll', function() {
            if (!scrollTicking) {
                window.requestAnimationFrame(syncHeaderShadow);
                scrollTicking = true;
            }
        }, { passive: true });
        window.requestAnimationFrame(syncHeaderShadow);
      });
    </script>
    <script>
      window.__thSearchConfig = {
        searchUrl: @json(locale_url('/tim-kiem')),
        suggestApi: @json(locale_url('/laptopre/search-suggest')),
        isEn: @json(current_locale() === 'en'),
        currencyUnit: @json(ui('common.currency_unit', '₫')),
        hotTitle: @json(current_locale() === 'en' ? 'Trending Searches (7d)' : 'Từ khóa & Danh mục tìm nhiều (7 ngày)'),
        dealsTitle: @json(current_locale() === 'en' ? 'Top Viewed In-Stock Laptops (7d)' : 'Top 4 Laptop còn hàng xem nhiều (7 ngày)'),
        liveTitle: @json(current_locale() === 'en' ? 'Suggested Products' : 'Sản phẩm gợi ý'),
        emptyLive: @json(current_locale() === 'en' ? 'Press Enter to search all results...' : 'Nhấn Enter để tìm tất cả sản phẩm...'),
        closeLabel: @json(ui('common.close', 'Đóng')),
        data: @json($header_search_suggest ?? ['placeholders' => [], 'hot_keywords' => [], 'deals' => []])
      };
    </script>
    <script src="/templates/laptopre/assets/js/base.js?v={{ filemtime(public_path('templates/laptopre/assets/js/base.js')) }}" defer></script>
@parent 
@endsection