@extends('templates.laptop.master')

@section('meta_robots')
    <meta name="robots" content="noindex, nofollow">
@stop

@section('header')
    @php $isEnV = (function_exists('current_locale') && current_locale() === 'en'); @endphp
    <title>{{ $isEnV ? 'My Voucher Wallet - Thanh Huong Technology' : 'Kho Voucher của tôi - Thanh Hương Technology' }}</title>
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/user.css') }}">
    <style>
        .thu-voucher-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }
        @media (max-width: 767.98px) {
            .thu-voucher-grid { grid-template-columns: 1fr; }
        }
        .thu-vticket {
            display: flex;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            overflow: hidden;
            transition: border-color 0.16s ease, box-shadow 0.16s ease;
        }
        .thu-vticket:hover {
            border-color: #93c5fd;
            box-shadow: 0 8px 20px rgba(1, 89, 160, 0.08);
        }
        .thu-vticket.is-muted {
            opacity: 0.62;
            background: #f8fafc;
        }
        .thu-vticket-stub {
            width: 112px;
            flex-shrink: 0;
            background: linear-gradient(135deg, #0159a0 0%, #3698f5 100%);
            color: #ffffff !important;
            padding: 14px 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            border-right: 2px dashed rgba(255, 255, 255, 0.5);
        }
        .thu-vticket-stub * { color: #ffffff !important; }
        .thu-vticket.is-muted .thu-vticket-stub {
            background: #64748b;
        }
        .thu-vticket-val {
            font-size: 16px;
            font-weight: 800;
            line-height: 1.2;
        }
        .thu-vticket-tag {
            margin-top: 5px;
            font-size: 10.5px;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.22);
            padding: 2px 7px;
            border-radius: 999px;
            white-space: nowrap;
        }
        .thu-vticket-body {
            flex: 1;
            min-width: 0;
            padding: 13px 15px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 8px;
        }
        .thu-vticket-title {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
            line-height: 1.35;
        }
        .thu-vticket-meta {
            font-size: 12px;
            color: #64748b;
            line-height: 1.45;
            margin-top: 3px;
        }
        .thu-vticket-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding-top: 8px;
            border-top: 1px dashed #e2e8f0;
            flex-wrap: wrap;
        }
        .thu-vcode-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12.5px;
            font-weight: 700;
            color: #0159a0;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            padding: 4px 9px;
            border-radius: 7px;
        }
        .thu-vactions {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .thu-vbtn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            height: 30px;
            padding: 0 11px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
            text-decoration: none !important;
            transition: all 0.14s ease;
        }
        .thu-vbtn:hover { border-color: #0159a0; color: #0159a0; }
        .thu-vbtn.is-primary {
            background: #0159a0;
            border-color: #0159a0;
            color: #ffffff !important;
        }
        .thu-vbtn.is-primary i { color: #ffffff !important; }
        .thu-vbtn.is-primary:hover {
            background: #01467f;
            color: #ffffff !important;
        }
        .thu-welcome-gift-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border: 1px solid #93c5fd;
            border-radius: 14px;
            padding: 15px 18px;
            margin-bottom: 18px;
        }
        .thu-welcome-gift-banner strong { color: #0159a0; }
    </style>
@stop

@section('content')
@php $isEnV = (function_exists('current_locale') && current_locale() === 'en'); @endphp
<main class="th-user-wrapper">
    <div class="container">
        <nav class="breadcrumb mb-2" aria-label="breadcrumb">
            <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
            <span class="separator">›</span>
            <a href="{{ locale_url('/tai-khoan') }}">{{ ui('header.my_account', 'Tài khoản của tôi') }}</a>
            <span class="separator">›</span>
            <span class="unactive">{{ $isEnV ? 'Voucher Wallet' : 'Kho Voucher' }}</span>
        </nav>

        <div class="th-user-header">
            <h1 class="th-user-h1">{{ $isEnV ? 'My Voucher Wallet' : 'Kho Voucher của tôi' }}</h1>
            <p class="th-user-sub">{{ $isEnV ? 'All exclusive Zalo member vouchers & available store discounts ready for checkout.' : 'Quản lý các mã giảm giá được tặng và ưu đãi sẵn sàng áp dụng tại trang thanh toán.' }}</p>
        </div>

        @if(session('voucher_welcome_granted'))
            @php $wg = session('voucher_welcome_granted'); @endphp
            <div class="thu-welcome-gift-banner">
                <div>
                    <div style="font-size:15px;font-weight:800;color:#0f172a;">
                        <i class="fas fa-gift text-primary mr-1"></i>
                        {{ $isEnV ? 'Welcome Gift Unlocked!' : 'Chúc mừng bạn nhận quà chào mừng Zalo!' }}
                    </div>
                    <div style="font-size:13px;color:#334155;margin-top:3px;">
                        {{ $isEnV ? 'Voucher' : 'Mã giảm giá' }} <strong>{{ $wg['code'] }}</strong> ({{ $wg['discount_badge'] }} · {{ $wg['scope_text'] }}) {{ $isEnV ? 'is ready in your wallet and will be suggested automatically at checkout.' : 'đã được lưu vào ví và tự động đề xuất tại trang thanh toán.' }}
                    </div>
                </div>
                <a href="{{ locale_url('/laptop-moi') }}" class="thu-vbtn is-primary" style="height:36px;padding:0 16px;">
                    <i class="fas fa-laptop"></i> {{ $isEnV ? 'Shop Laptops Now' : 'Mua Laptop ngay' }}
                </a>
            </div>
        @endif

        @if(session('success'))
            <div class="th-alert th-alert--success"><i class="fas fa-check-circle"></i><span>{{ session('success') }}</span></div>
        @endif
        @if(session('error'))
            <div class="th-alert th-alert--danger"><i class="fas fa-exclamation-triangle"></i><span>{{ session('error') }}</span></div>
        @endif

        <div class="th-user-layout">
            @include('auth.user._sidebar', ['customer' => $customer, 'stats' => $stats, 'voucherCount' => $voucherCount, 'active' => 'vouchers'])

            <div class="th-user-main">
                {{-- 1. VOUCHER SẴN SÀNG SỬ DỤNG --}}
                <div class="th-panel">
                    <div class="th-panel-header">
                        <h3><i class="fas fa-ticket-alt"></i> {{ $isEnV ? 'Available Vouchers' : 'Mã giảm giá đang có' }} ({{ $wallet['available']->count() }})</h3>
                        <a href="{{ locale_url('/gio-hang') }}" class="th-btn th-btn--outline th-btn--sm">
                            <i class="fas fa-shopping-bag"></i> {{ $isEnV ? 'Go to Checkout' : 'Tới Giỏ hàng' }}
                        </a>
                    </div>
                    <div class="th-panel-body">
                        @if($wallet['available']->count() > 0)
                            <div class="thu-voucher-grid">
                                @foreach($wallet['available'] as $uv)
                                    @php $v = $uv->voucher; @endphp
                                    @if($v)
                                    <div class="thu-vticket">
                                        <div class="thu-vticket-stub">
                                            <div class="thu-vticket-val">{{ $v->discountBadgeText($isEnV) }}</div>
                                            <span class="thu-vticket-tag">{{ $uv->source === 'zalo_welcome' ? 'Zalo Gift' : ($isEnV ? 'Active' : 'Sẵn sàng') }}</span>
                                        </div>
                                        <div class="thu-vticket-body">
                                            <div>
                                                <h4 class="thu-vticket-title">{{ $v->name }}</h4>
                                                <div class="thu-vticket-meta">
                                                    <div><i class="fas fa-layer-group mr-1"></i> {{ $isEnV ? 'Scope:' : 'Ngành hàng:' }} <strong>{{ $v->scopeLabelsText($isEnV) }}</strong></div>
                                                    <div><i class="fas fa-shopping-cart mr-1"></i> {{ $v->min_order_amount > 0 ? (($isEnV ? 'Min order: ' : 'Đơn tối thiểu: ') . number_format($v->min_order_amount, 0, ',', '.') . '₫') : ($isEnV ? 'No minimum order' : 'Áp dụng mọi giá trị đơn') }}</div>
                                                    @if($uv->expires_at || $v->expires_at)
                                                        <div><i class="far fa-clock mr-1"></i> HSD: {{ ($uv->expires_at ?: $v->expires_at)->format('d/m/Y') }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="thu-vticket-foot">
                                                <span class="thu-vcode-pill">{{ strtoupper($uv->code) }}</span>
                                                <div class="thu-vactions">
                                                    <button type="button" class="thu-vbtn js-copy-vcode" data-code="{{ strtoupper($uv->code) }}">
                                                        <i class="far fa-copy"></i> {{ $isEnV ? 'Copy' : 'Sao chép' }}
                                                    </button>
                                                    <a href="{{ locale_url($v->apply_scope === 'types' && in_array('laptop', (array)$v->applicable_types, true) ? '/laptop-moi' : '/gio-hang') }}" class="thu-vbtn is-primary">
                                                        {{ $isEnV ? 'Use now' : 'Dùng ngay' }}
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-4 text-muted" style="font-size:13.5px;">
                                <i class="fas fa-ticket-alt fa-2x mb-2" style="opacity:0.3;"></i>
                                <div>{{ $isEnV ? 'You have no available vouchers in your wallet yet.' : 'Bạn chưa có mã giảm giá nào khả dụng trong ví.' }}</div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- 2. MÃ CÔNG KHAI CÓ THỂ LƯU THÊM --}}
                @if($wallet['public']->count() > 0)
                <div class="th-panel">
                    <div class="th-panel-header">
                        <h3><i class="fas fa-sparkles"></i> {{ $isEnV ? 'Public Promotions You Can Save' : 'Ưu đãi công khai có thể lưu ngay' }}</h3>
                    </div>
                    <div class="th-panel-body">
                        <div class="thu-voucher-grid">
                            @foreach($wallet['public'] as $pv)
                                <div class="thu-vticket">
                                    <div class="thu-vticket-stub" style="background:linear-gradient(135deg,#0f766e 0%,#14b8a6 100%);">
                                        <div class="thu-vticket-val">{{ $pv->discountBadgeText($isEnV) }}</div>
                                        <span class="thu-vticket-tag">{{ $isEnV ? 'Public' : 'Ưu đãi' }}</span>
                                    </div>
                                    <div class="thu-vticket-body">
                                        <div>
                                            <h4 class="thu-vticket-title">{{ $pv->name }}</h4>
                                            <div class="thu-vticket-meta">
                                                <div><i class="fas fa-layer-group mr-1"></i> {{ $pv->scopeLabelsText($isEnV) }}</div>
                                                <div><i class="fas fa-shopping-cart mr-1"></i> {{ $pv->min_order_amount > 0 ? (($isEnV ? 'Min order: ' : 'Đơn tối thiểu: ') . number_format($pv->min_order_amount, 0, ',', '.') . '₫') : ($isEnV ? 'No minimum order' : 'Không yêu cầu giá trị tối thiểu') }}</div>
                                            </div>
                                        </div>
                                        <div class="thu-vticket-foot">
                                            <span class="thu-vcode-pill">{{ strtoupper($pv->code) }}</span>
                                            <form method="POST" action="{{ locale_url('/tai-khoan/voucher/claim') }}" style="margin:0;">
                                                @csrf
                                                <input type="hidden" name="voucher_id" value="{{ $pv->id }}">
                                                <button type="submit" class="thu-vbtn is-primary">
                                                    <i class="fas fa-plus"></i> {{ $isEnV ? 'Save' : 'Lưu vào ví' }}
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif

                {{-- 3. ĐÃ SỬ DỤNG / HẾT HẠN --}}
                @if($wallet['used']->count() > 0 || $wallet['expired']->count() > 0)
                <div class="th-panel">
                    <div class="th-panel-header">
                        <h3><i class="fas fa-history"></i> {{ $isEnV ? 'Used & Expired Vouchers' : 'Lịch sử mã đã dùng & hết hạn' }}</h3>
                    </div>
                    <div class="th-panel-body">
                        <div class="thu-voucher-grid">
                            @foreach($wallet['used']->concat($wallet['expired']) as $uv)
                                @php $v = $uv->voucher; @endphp
                                <div class="thu-vticket is-muted">
                                    <div class="thu-vticket-stub">
                                        <div class="thu-vticket-val">{{ $v ? $v->discountBadgeText($isEnV) : $uv->code }}</div>
                                        <span class="thu-vticket-tag">{{ $uv->status === 'used' ? ($isEnV ? 'Used' : 'Đã dùng') : ($isEnV ? 'Expired' : 'Hết hạn') }}</span>
                                    </div>
                                    <div class="thu-vticket-body">
                                        <div>
                                            <h4 class="thu-vticket-title">{{ $v ? $v->name : $uv->code }}</h4>
                                            <div class="thu-vticket-meta">
                                                @if($uv->status === 'used' && $uv->used_at)
                                                    {{ $isEnV ? 'Used on' : 'Đã dùng ngày' }} {{ $uv->used_at->format('d/m/Y H:i') }}
                                                    @if($uv->order_id) · #{{ $uv->order_id }} @endif
                                                @else
                                                    {{ $isEnV ? 'No longer active' : 'Mã đã hết hạn hoặc tạm dừng' }}
                                                @endif
                                            </div>
                                        </div>
                                        <div class="thu-vticket-foot">
                                            <span class="thu-vcode-pill" style="color:#64748b;background:#f1f5f9;border-color:#cbd5e1;">{{ strtoupper($uv->code) }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</main>
<script>
document.addEventListener('click', function(e) {
    var btn = e.target.closest('.js-copy-vcode');
    if (!btn) return;
    var code = btn.getAttribute('data-code') || '';
    if (navigator.clipboard && code) {
        navigator.clipboard.writeText(code).then(function() {
            var old = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check"></i> {{ $isEnV ? "Copied" : "Đã chép" }}';
            setTimeout(function() { btn.innerHTML = old; }, 1600);
        });
    }
});
</script>
@stop
