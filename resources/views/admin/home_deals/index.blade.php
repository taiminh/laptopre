@extends('templates.admin.master')
@section('content')
<style>
    .hd-page { background: #f8fafc; min-height: 100vh; padding-bottom: 64px; }
    .hd-card {
        background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;
        padding: 18px 20px; margin-bottom: 18px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .hd-section-title {
        font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 4px;
        display: flex; align-items: center; gap: 8px;
    }
    .hd-label { font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px; display: block; }
    .hd-input {
        width: 100%; height: 36px; padding: 0 10px; font-size: 13.5px;
        border: 1px solid #cbd5e1; border-radius: 7px; background: #fff; color: #0f172a;
    }
    .hd-input:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.14); }
    .hd-banner-preview {
        width: 100%; max-height: 110px; object-fit: contain;
        border-radius: 10px; border: 1px solid #cbd5e1; background: #eff6ff; padding: 4px;
    }
    .hd-picker-box {
        border: 1px solid #bfdbfe; background: #f8fbff; border-radius: 10px; padding: 12px 14px;
    }
    .hd-picker-results {
        margin-top: 8px; max-height: 250px; overflow-y: auto;
        display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 8px;
    }
    .hd-res-item {
        display: flex; align-items: center; gap: 10px; padding: 8px;
        background: #fff; border: 1px solid #e2e8f0; border-radius: 8px;
    }
    .hd-res-item img { width: 42px; height: 42px; object-fit: contain; border-radius: 6px; border: 1px solid #f1f5f9; flex-shrink: 0; }
    .hd-res-meta { flex: 1; min-width: 0; }
    .hd-res-name { font-size: 12.5px; font-weight: 600; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .hd-res-price { font-size: 11.5px; color: #dc2626; font-weight: 700; }
    .hd-picked-list {
        display: flex; flex-direction: column; gap: 6px; margin-top: 8px;
    }
    .hd-picked-row {
        display: flex; align-items: center; gap: 10px; padding: 7px 10px;
        background: #fff; border: 1px solid #e2e8f0; border-radius: 8px;
    }
    .hd-picked-row img { width: 38px; height: 38px; object-fit: contain; border-radius: 6px; border: 1px solid #f1f5f9; flex-shrink: 0; }
    .hd-duo-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .hd-spot-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .hd-subcard {
        border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; background: #fcfdff;
    }
    .hd-save-bar {
        position: sticky; bottom: 14px; z-index: 30;
        background: rgba(255, 255, 255, 0.96); backdrop-filter: blur(8px);
        border: 1px solid #cbd5e1; border-radius: 12px; padding: 12px 18px;
        display: flex; align-items: center; justify-content: space-between; gap: 12px;
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.1);
    }
    .nav-pills .nav-link.hd-tab-pill { border: 1px solid #cbd5e1; color: #334155; font-weight: 600; font-size: 13px; margin-right: 6px; margin-bottom: 6px; }
    .nav-pills .nav-link.hd-tab-pill.active { background: #1d4ed8; border-color: #1d4ed8; color: #fff; }
    @media (max-width: 991px) {
        .hd-duo-grid, .hd-spot-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="pcoded-main-container hd-page">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <ul class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                            <li class="breadcrumb-item">Khuyến mãi &amp; Marketing</li>
                            <li class="breadcrumb-item">Deal Hot &amp; Banner Trang chủ</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        @include('errors.msg')

        <div class="hd-card d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div>
                <h4 class="mb-1 font-weight-bold text-dark">Deal Hot (Flash Sale), Banner Đôi, Mua Online &amp; Poster Chiến Dịch</h4>
                <div class="text-muted" style="font-size: 13.5px;">
                    Chọn trực tiếp từng sản phẩm bỏ vào các tab <strong>Deal Đẹp Có Hạn</strong> và <strong>Poster Khuyến Mãi Trái + 4 SP Cuộn</strong> theo chuẩn TGDĐ, đồng thời thay đổi toàn bộ banner đồng bộ.
                </div>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <a href="{{ url('/') }}" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-external-link-alt mr-1"></i> Xem Trang chủ
                </a>
                <form action="{{ route('admin.home_deals.reset') }}" method="post" onsubmit="return confirm('Khôi phục toàn bộ banner & cấu hình Deal Hot về mặc định ban đầu?');" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-undo mr-1"></i> Khôi phục mặc định
                    </button>
                </form>
            </div>
        </div>

        <form action="{{ route('admin.home_deals.save') }}" method="post" enctype="multipart/form-data">
            @csrf

            {{-- 1. KHỐI DEAL ĐẸP CÓ HẠN (TGDĐ HERO STAGE) --}}
            @php $ds = $config['deal_stage']; $defDs = $defaults['deal_stage']; @endphp
            <div class="hd-card">
                <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 10px;">
                    <div>
                        <div class="hd-section-title"><i class="fas fa-bolt text-primary"></i> 1. Khối Deal Stage (Deal Đẹp Có Hạn / Flash Sale)</div>
                        <small class="text-muted">Khung xanh đồng bộ thương hiệu Thanh Hương với banner đầu khối, 7 tab ngành hàng &amp; lưới 6 sản phẩm/hàng Desktop.</small>
                    </div>
                    <label class="mb-0 d-inline-flex align-items-center font-weight-bold" style="gap: 6px; cursor: pointer;">
                        <input type="checkbox" name="deal_stage[active]" value="1" {{ !empty($ds['active']) ? 'checked' : '' }}>
                        <span>Hiển thị khối Deal Stage</span>
                    </label>
                </div>

                <div class="row mb-3">
                    <div class="col-md-5 mb-2">
                        <label class="hd-label">Xem trước Banner đầu khối (1200×124 px)</label>
                        <img src="{{ $ds['header_banner'] }}" alt="Deal Banner" class="hd-banner-preview" id="dsBannerPreview">
                        <div class="d-flex align-items-center justify-content-between mt-2" style="gap: 8px;">
                            <input type="file" name="deal_stage_banner_file" accept=".svg,.png,.jpg,.jpeg,.webp,.gif,image/*" style="font-size: 12px;" data-preview-target="#dsBannerPreview">
                            <button type="button" class="btn btn-light btn-sm border hd-reset-img" data-url="{{ $defDs['header_banner'] }}" data-input="#dsBannerUrlInput" data-preview="#dsBannerPreview" style="font-size: 11.5px;">Dùng banner mặc định</button>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <div class="row">
                            <div class="col-md-12 mb-2">
                                <label class="hd-label">URL Banner đầu khối (upload hoặc dán link ảnh ngoài https://...)</label>
                                <input type="text" id="dsBannerUrlInput" name="deal_stage[header_banner]" value="{{ $ds['header_banner'] }}" class="hd-input">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="hd-label">Tiêu đề fallback (VI / EN)</label>
                                <input type="text" name="deal_stage[title_vi]" value="{{ $ds['title_vi'] }}" class="hd-input mb-1" placeholder="DEAL ĐẸP CÓ HẠN">
                                <input type="text" name="deal_stage[title_en]" value="{{ $ds['title_en'] }}" class="hd-input" placeholder="LIMITED HOT DEALS">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="hd-label">Dòng phụ (VI / EN) &amp; Số SP tối đa/tab</label>
                                <input type="text" name="deal_stage[subtitle_vi]" value="{{ $ds['subtitle_vi'] }}" class="hd-input mb-1">
                                <div class="d-flex align-items-center" style="gap: 8px;">
                                    <input type="text" name="deal_stage[subtitle_en]" value="{{ $ds['subtitle_en'] }}" class="hd-input">
                                    <input type="number" min="6" max="24" name="deal_stage[per_tab_limit]" value="{{ (int) $ds['per_tab_limit'] }}" class="hd-input text-center" style="width: 76px;" title="Số SP mỗi tab">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Công cụ Pick Sản phẩm Trực Tiếp vào từng Tab --}}
                <div class="hd-picker-box mb-3">
                    <div class="d-flex align-items-center justify-content-between flex-wrap mb-2" style="gap: 8px;">
                        <strong class="text-primary" style="font-size: 13.5px;"><i class="fas fa-search-plus mr-1"></i> Pick nhanh sản phẩm từ CSDL vào tab đang mở</strong>
                        <span class="badge badge-info" id="hdActiveTargetBadge">Đang chọn đích: Tab #1 (Nổi bật)</span>
                    </div>
                    <div class="d-flex flex-wrap" style="gap: 8px;">
                        <input type="text" id="hdPickerSearch" class="hd-input" style="flex: 1; min-width: 220px;" placeholder="Gõ tên sản phẩm hoặc ID (vd: XPS, ThinkPad, 6925)...">
                        <select id="hdPickerType" class="hd-input" style="width: 170px;">
                            <option value="all">Tất cả ngành hàng</option>
                            <option value="laptop">Laptop</option>
                            <option value="may-ban">PC - Máy bàn</option>
                            <option value="man-hinh-may-tinh">Màn hình</option>
                            <option value="phu-kien">Phụ kiện</option>
                            <option value="linh-kien-pc">Linh kiện PC</option>
                            <option value="linh-kien-laptop">Linh kiện Laptop</option>
                            <option value="thiet-bi-van-phong">Thiết bị VP</option>
                        </select>
                        <button type="button" id="hdPickerSearchBtn" class="btn btn-primary btn-sm px-3"><i class="fas fa-search mr-1"></i> Tìm SP</button>
                    </div>
                    <div class="hd-picker-results" id="hdPickerResults"></div>
                </div>

                <ul class="nav nav-pills mb-3" role="tablist">
                    @foreach($ds['tabs'] as $tIdx => $tab)
                    <li class="nav-item">
                        <a class="nav-link hd-tab-pill {{ $tIdx === 0 ? 'active' : '' }}"
                           data-toggle="pill"
                           href="#dsTabPane{{ $tIdx }}"
                           role="tab"
                           data-picker-target="tab-{{ $tIdx }}"
                           data-picker-label="Tab #{{ $tIdx + 1 }} ({{ $tab['label_vi'] }})">
                            {{ $tab['label_vi'] }} <span class="badge badge-light ml-1" data-count-for="tab-{{ $tIdx }}">{{ count($tab['product_ids'] ?? []) }}</span>
                        </a>
                    </li>
                    @endforeach
                </ul>

                <div class="tab-content">
                    @foreach($ds['tabs'] as $tIdx => $tab)
                    @php $idStr = implode(',', $tab['product_ids'] ?? []); @endphp
                    <div class="tab-pane fade {{ $tIdx === 0 ? 'show active' : '' }}" id="dsTabPane{{ $tIdx }}" role="tabpanel">
                        <input type="hidden" name="deal_stage[tabs][{{ $tIdx }}][key]" value="{{ $tab['key'] }}">
                        <div class="row mb-2">
                            <div class="col-md-3 mb-2">
                                <label class="hd-label">Tên Tab (VI)</label>
                                <input type="text" name="deal_stage[tabs][{{ $tIdx }}][label_vi]" value="{{ $tab['label_vi'] }}" class="hd-input">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="hd-label">Tên Tab (EN)</label>
                                <input type="text" name="deal_stage[tabs][{{ $tIdx }}][label_en]" value="{{ $tab['label_en'] }}" class="hd-input">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="hd-label">Link Xem tất cả</label>
                                <input type="text" name="deal_stage[tabs][{{ $tIdx }}][url]" value="{{ $tab['url'] }}" class="hd-input">
                            </div>
                            <div class="col-md-2 mb-2 d-flex align-items-end">
                                <label class="mb-2 d-inline-flex align-items-center" style="gap: 5px; font-size: 12.5px; cursor: pointer;">
                                    <input type="checkbox" name="deal_stage[tabs][{{ $tIdx }}][auto_fill]" value="1" {{ !empty($tab['auto_fill']) ? 'checked' : '' }}>
                                    <span>Tự bù đủ SP</span>
                                </label>
                            </div>
                        </div>

                        <label class="hd-label">Danh sách Product ID đã pick (kéo bằng nút lên/xuống hoặc nhập ID phân cách bởi dấu phẩy):</label>
                        <input type="text" class="hd-input hd-ids-input mb-2" name="deal_stage[tabs][{{ $tIdx }}][product_ids]" id="idsInput-tab-{{ $tIdx }}" data-zone="tab-{{ $tIdx }}" value="{{ $idStr }}" placeholder="Chưa pick thủ công (đang tự động lấy sản phẩm Flash Sale / ngành hàng)...">
                        <div class="hd-picked-list" id="pickedList-tab-{{ $tIdx }}">
                            @foreach(($tab['product_ids'] ?? []) as $pid)
                                @php $pObj = $pickedProductsMap[(int) $pid] ?? null; @endphp
                                @if($pObj)
                                <div class="hd-picked-row" data-pid="{{ $pObj['id'] }}">
                                    <img src="{{ $pObj['img'] }}" alt="{{ $pObj['name'] }}">
                                    <div class="hd-res-meta">
                                        <div class="hd-res-name">#{{ $pObj['id'] }} · {{ $pObj['name'] }}</div>
                                        <div class="hd-res-price">{{ number_format($pObj['pro_price'], 0, ',', '.') }}đ</div>
                                    </div>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-light border hd-mv-up" data-zone="tab-{{ $tIdx }}" data-pid="{{ $pObj['id'] }}" title="Lên">▲</button>
                                        <button type="button" class="btn btn-light border hd-mv-dn" data-zone="tab-{{ $tIdx }}" data-pid="{{ $pObj['id'] }}" title="Xuống">▼</button>
                                        <button type="button" class="btn btn-outline-danger hd-rm-pid" data-zone="tab-{{ $tIdx }}" data-pid="{{ $pObj['id'] }}" title="Xóa">✕</button>
                                    </div>
                                </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- 2. KHỐI POSTER TRÁI + 4 SP LƯỚT NGANG (TGDĐ SCREENSHOT 3) --}}
            @php $cs = $config['campaign_strip']; $defCs = $defaults['campaign_strip']; $csIdStr = implode(',', $cs['product_ids'] ?? []); @endphp
            <div class="hd-card">
                <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 10px;">
                    <div>
                        <div class="hd-section-title"><i class="fas fa-images text-primary"></i> 2. Khối Poster Trái + Slider 4 Sản phẩm</div>
                        <small class="text-muted">Hiển thị poster chiến dịch dọc bên trái + dải sản phẩm lướt ngang bên phải (chuẩn TGDĐ).</small>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <button type="button" class="btn btn-outline-info btn-sm" id="btnTargetCampaignStrip" data-picker-target="campaign-strip" data-picker-label="Poster Chiến dịch + Slider SP">
                            <i class="fas fa-crosshairs mr-1"></i> Chọn đích Pick SP vào khối này
                        </button>
                        <label class="mb-0 d-inline-flex align-items-center font-weight-bold" style="gap: 6px; cursor: pointer;">
                            <input type="checkbox" name="campaign_strip[active]" value="1" {{ !empty($cs['active']) ? 'checked' : '' }}>
                            <span>Hiển thị</span>
                        </label>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 mb-2 text-center">
                        <label class="hd-label text-left">Ảnh Poster Dọc (300×430 px)</label>
                        <img src="{{ $cs['poster_image'] }}" alt="Poster" id="csPosterPreview" style="max-height: 185px; width: auto; max-width: 100%; border-radius: 10px; border: 1px solid #cbd5e1;">
                        <input type="file" name="campaign_poster_file" accept=".svg,.png,.jpg,.jpeg,.webp,.gif,image/*" class="mt-2 w-100" style="font-size: 12px;" data-preview-target="#csPosterPreview">
                        <button type="button" class="btn btn-light btn-sm border mt-1 hd-reset-img" data-url="{{ $defCs['poster_image'] }}" data-input="#csPosterUrlInput" data-preview="#csPosterPreview" style="font-size: 11px;">Dùng poster mặc định</button>
                    </div>
                    <div class="col-md-9">
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="hd-label">Tiêu đề khối (VI)</label>
                                <input type="text" name="campaign_strip[heading_vi]" value="{{ $cs['heading_vi'] }}" class="hd-input">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="hd-label">Tiêu đề khối (EN)</label>
                                <input type="text" name="campaign_strip[heading_en]" value="{{ $cs['heading_en'] }}" class="hd-input">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="hd-label">URL Ảnh Poster (nội bộ hoặc https://...)</label>
                                <input type="text" id="csPosterUrlInput" name="campaign_strip[poster_image]" value="{{ $cs['poster_image'] }}" class="hd-input">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="hd-label">Đường dẫn khi bấm Poster / Xem thêm</label>
                                <input type="text" name="campaign_strip[poster_url]" value="{{ $cs['poster_url'] }}" class="hd-input">
                                <input type="hidden" name="campaign_strip[more_url]" value="{{ $cs['more_url'] }}">
                            </div>
                            <div class="col-md-12">
                                <label class="hd-label">ID Sản phẩm trong slider này <span class="badge badge-secondary" data-count-for="campaign-strip">{{ count($cs['product_ids'] ?? []) }}</span></label>
                                <input type="text" class="hd-input hd-ids-input mb-2" name="campaign_strip[product_ids]" id="idsInput-campaign-strip" data-zone="campaign-strip" value="{{ $csIdStr }}" placeholder="Bỏ trống để tự động lấy top Laptop Mới Nhập Khẩu & HSSV giảm sâu...">
                                <div class="hd-picked-list" id="pickedList-campaign-strip">
                                    @foreach(($cs['product_ids'] ?? []) as $pid)
                                        @php $pObj = $pickedProductsMap[(int) $pid] ?? null; @endphp
                                        @if($pObj)
                                        <div class="hd-picked-row" data-pid="{{ $pObj['id'] }}">
                                            <img src="{{ $pObj['img'] }}" alt="{{ $pObj['name'] }}">
                                            <div class="hd-res-meta">
                                                <div class="hd-res-name">#{{ $pObj['id'] }} · {{ $pObj['name'] }}</div>
                                                <div class="hd-res-price">{{ number_format($pObj['pro_price'], 0, ',', '.') }}đ</div>
                                            </div>
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-light border hd-mv-up" data-zone="campaign-strip" data-pid="{{ $pObj['id'] }}">▲</button>
                                                <button type="button" class="btn btn-light border hd-mv-dn" data-zone="campaign-strip" data-pid="{{ $pObj['id'] }}">▼</button>
                                                <button type="button" class="btn btn-outline-danger hd-rm-pid" data-zone="campaign-strip" data-pid="{{ $pObj['id'] }}">✕</button>
                                            </div>
                                        </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. DẢI 2 BANNER ĐÔI ĐỒNG BỘ (TGDĐ SCREENSHOT 2 TOP) --}}
            @php $duo = $config['duo_banners']; $defDuo = $defaults['duo_banners']['items']; @endphp
            <div class="hd-card">
                <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 10px;">
                    <div>
                        <div class="hd-section-title"><i class="fas fa-columns text-primary"></i> 3. Dải Banner Đôi Khuyến Mãi (2 Banner / hàng · 620×168 px)</div>
                        <small class="text-muted">Nằm ngay dưới Deal Stage, có nút mũi tên lướt ngang khi bật từ 3 banner trở lên.</small>
                    </div>
                    <label class="mb-0 d-inline-flex align-items-center font-weight-bold" style="gap: 6px; cursor: pointer;">
                        <input type="checkbox" name="duo_banners[active]" value="1" {{ !empty($duo['active']) ? 'checked' : '' }}>
                        <span>Hiển thị Banner Đôi</span>
                    </label>
                </div>

                <div class="hd-duo-grid">
                    @foreach($duo['items'] as $dIdx => $dItem)
                    <div class="hd-subcard">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <strong>Banner #{{ $dIdx + 1 }}</strong>
                            <label class="mb-0 d-inline-flex align-items-center" style="gap: 5px; font-size: 12.5px; cursor: pointer;">
                                <input type="checkbox" name="duo_banners[items][{{ $dIdx }}][active]" value="1" {{ !empty($dItem['active']) ? 'checked' : '' }}>
                                <span>Bật</span>
                            </label>
                        </div>
                        <input type="hidden" name="duo_banners[items][{{ $dIdx }}][key]" value="{{ $dItem['key'] }}">
                        <img src="{{ $dItem['image'] }}" alt="" class="hd-banner-preview mb-2" id="duoPrev{{ $dIdx }}">
                        <label class="hd-label">URL Ảnh Banner</label>
                        <input type="text" name="duo_banners[items][{{ $dIdx }}][image]" id="duoUrl{{ $dIdx }}" value="{{ $dItem['image'] }}" class="hd-input mb-2">
                        <div class="d-flex align-items-center justify-content-between mb-2" style="gap: 8px;">
                            <input type="file" name="duo_files[{{ $dIdx }}]" accept=".svg,.png,.jpg,.jpeg,.webp,.gif,image/*" style="font-size: 12px;" data-preview-target="#duoPrev{{ $dIdx }}">
                            <button type="button" class="btn btn-light btn-sm border hd-reset-img" data-url="{{ $defDuo[$dIdx]['image'] ?? $defDuo[0]['image'] }}" data-input="#duoUrl{{ $dIdx }}" data-preview="#duoPrev{{ $dIdx }}" style="font-size: 11px;">Mặc định</button>
                        </div>
                        <label class="hd-label">Link đích</label>
                        <input type="text" name="duo_banners[items][{{ $dIdx }}][url]" value="{{ $dItem['url'] }}" class="hd-input mb-2">
                        <div class="row">
                            <div class="col-6">
                                <input type="text" name="duo_banners[items][{{ $dIdx }}][title_vi]" value="{{ $dItem['title_vi'] }}" class="hd-input" placeholder="Alt VI">
                            </div>
                            <div class="col-6">
                                <input type="text" name="duo_banners[items][{{ $dIdx }}][title_en]" value="{{ $dItem['title_en'] }}" class="hd-input" placeholder="Alt EN">
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- 4. MUA ONLINE - HÀNG CHUẨN GIÁ MÊ (8 Ô SPOTLIGHT) --}}
            @php $spot = $config['online_spotlight']; $defSpot = $defaults['online_spotlight']['items']; @endphp
            <div class="hd-card">
                <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 10px;">
                    <div>
                        <div class="hd-section-title"><i class="fas fa-shopping-bag text-primary"></i> 4. Mua Online - Hàng Chuẩn, Giá Mê (8 ô đồng bộ)</div>
                        <small class="text-muted">8 ô banner vuông/chữ nhật bo góc đồng bộ TGDĐ nằm ngay trên phần Gợi ý sản phẩm.</small>
                    </div>
                    <label class="mb-0 d-inline-flex align-items-center font-weight-bold" style="gap: 6px; cursor: pointer;">
                        <input type="checkbox" name="online_spotlight[active]" value="1" {{ !empty($spot['active']) ? 'checked' : '' }}>
                        <span>Hiển thị khối này</span>
                    </label>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6 mb-2">
                        <label class="hd-label">Tiêu đề (VI)</label>
                        <input type="text" name="online_spotlight[heading_vi]" value="{{ $spot['heading_vi'] }}" class="hd-input">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="hd-label">Tiêu đề (EN)</label>
                        <input type="text" name="online_spotlight[heading_en]" value="{{ $spot['heading_en'] }}" class="hd-input">
                    </div>
                </div>

                <div class="hd-spot-grid">
                    @foreach($spot['items'] as $sIdx => $sItem)
                    <div class="hd-subcard d-flex align-items-start" style="gap: 12px;">
                        <img src="{{ $sItem['image'] }}" alt="" id="spotPrev{{ $sIdx }}" style="width: 84px; height: 64px; object-fit: contain; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; flex-shrink: 0;">
                        <div style="flex: 1; min-width: 0;">
                            <input type="hidden" name="online_spotlight[items][{{ $sIdx }}][key]" value="{{ $sItem['key'] }}">
                            <div class="row">
                                <div class="col-6 mb-1">
                                    <input type="text" name="online_spotlight[items][{{ $sIdx }}][title_vi]" value="{{ $sItem['title_vi'] }}" class="hd-input" placeholder="Tên VI">
                                </div>
                                <div class="col-6 mb-1">
                                    <input type="text" name="online_spotlight[items][{{ $sIdx }}][title_en]" value="{{ $sItem['title_en'] }}" class="hd-input" placeholder="Tên EN">
                                </div>
                            </div>
                            <input type="text" name="online_spotlight[items][{{ $sIdx }}][url]" value="{{ $sItem['url'] }}" class="hd-input mb-1" placeholder="URL đích">
                            <input type="text" name="online_spotlight[items][{{ $sIdx }}][image]" id="spotUrl{{ $sIdx }}" value="{{ $sItem['image'] }}" class="hd-input mb-1" placeholder="URL ảnh">
                            <div class="d-flex align-items-center justify-content-between" style="gap: 6px;">
                                <input type="file" name="spot_files[{{ $sIdx }}]" accept=".svg,.png,.jpg,.jpeg,.webp,.gif,image/*" style="font-size: 11px;" data-preview-target="#spotPrev{{ $sIdx }}">
                                <button type="button" class="btn btn-light btn-sm border hd-reset-img" data-url="{{ $defSpot[$sIdx]['image'] ?? $defSpot[0]['image'] }}" data-input="#spotUrl{{ $sIdx }}" data-preview="#spotPrev{{ $sIdx }}" style="font-size: 11px;">Mặc định</button>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="hd-save-bar">
                <label class="mb-0 d-inline-flex align-items-center" style="gap: 7px; font-size: 13px; cursor: pointer;">
                    <input type="checkbox" name="sync_flash_sale" value="1" checked>
                    <span>Tự động đánh dấu <code>flash_sale = 1</code> cho các sản phẩm được pick trong Deal Stage</span>
                </label>
                <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                    <i class="fas fa-save mr-1"></i> Lưu Toàn Bộ Cấu Hình Trang Chủ
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var activeZone = 'tab-0';
    var searchUrl = '{{ route("admin.home_deals.search_products") }}';
    var badgeEl = document.getElementById('hdActiveTargetBadge');
    var resultsEl = document.getElementById('hdPickerResults');
    var searchInp = document.getElementById('hdPickerSearch');
    var typeSel = document.getElementById('hdPickerType');
    var prodCache = @json($pickedProductsMap);

    function setZone(zone, label) {
        activeZone = zone;
        if (badgeEl) badgeEl.textContent = 'Đang chọn đích: ' + label;
    }

    document.querySelectorAll('[data-picker-target]').forEach(function (el) {
        el.addEventListener('click', function () {
            setZone(this.getAttribute('data-picker-target'), this.getAttribute('data-picker-label'));
        });
    });

    function parseIds(val) {
        return String(val || '').split(/[\s,;]+/).map(function (x) { return parseInt(x, 10); }).filter(function (n) { return n > 0; });
    }

    function renderZoneList(zone) {
        var inp = document.getElementById('idsInput-' + zone);
        var listEl = document.getElementById('pickedList-' + zone);
        if (!inp || !listEl) return;
        var ids = parseIds(inp.value);
        document.querySelectorAll('[data-count-for="' + zone + '"]').forEach(function (b) { b.textContent = ids.length; });
        listEl.innerHTML = '';
        ids.forEach(function (pid) {
            var p = prodCache[pid] || { id: pid, name: 'Sản phẩm #' + pid, pro_price: 0, img: '/templates/laptopre/assets/images/default-laptop.jpg' };
            var row = document.createElement('div');
            row.className = 'hd-picked-row';
            row.setAttribute('data-pid', pid);
            row.innerHTML = '<img src="' + p.img + '" alt="">'
                + '<div class="hd-res-meta"><div class="hd-res-name">#' + p.id + ' · ' + escapeHtml(p.name) + '</div>'
                + '<div class="hd-res-price">' + Number(p.pro_price || 0).toLocaleString('vi-VN') + 'đ</div></div>'
                + '<div class="btn-group btn-group-sm">'
                + '<button type="button" class="btn btn-light border hd-mv-up" data-zone="' + zone + '" data-pid="' + p.id + '">▲</button>'
                + '<button type="button" class="btn btn-light border hd-mv-dn" data-zone="' + zone + '" data-pid="' + p.id + '">▼</button>'
                + '<button type="button" class="btn btn-outline-danger hd-rm-pid" data-zone="' + zone + '" data-pid="' + p.id + '">✕</button>'
                + '</div>';
            listEl.appendChild(row);
        });
    }

    function updateIds(zone, ids) {
        var inp = document.getElementById('idsInput-' + zone);
        if (!inp) return;
        inp.value = ids.join(',');
        renderZoneList(zone);
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('button');
        if (!btn) return;
        if (btn.classList.contains('hd-add-pid')) {
            var pid = parseInt(btn.getAttribute('data-pid'), 10);
            var inp = document.getElementById('idsInput-' + activeZone);
            if (!inp || !pid) return;
            var ids = parseIds(inp.value);
            if (ids.indexOf(pid) === -1) {
                ids.unshift(pid);
                updateIds(activeZone, ids);
            }
        } else if (btn.classList.contains('hd-rm-pid')) {
            var zone = btn.getAttribute('data-zone');
            var pid = parseInt(btn.getAttribute('data-pid'), 10);
            var inp = document.getElementById('idsInput-' + zone);
            if (!inp) return;
            updateIds(zone, parseIds(inp.value).filter(function (x) { return x !== pid; }));
        } else if (btn.classList.contains('hd-mv-up') || btn.classList.contains('hd-mv-dn')) {
            var zone = btn.getAttribute('data-zone');
            var pid = parseInt(btn.getAttribute('data-pid'), 10);
            var inp = document.getElementById('idsInput-' + zone);
            if (!inp) return;
            var ids = parseIds(inp.value);
            var idx = ids.indexOf(pid);
            if (idx === -1) return;
            var swapIdx = btn.classList.contains('hd-mv-up') ? idx - 1 : idx + 1;
            if (swapIdx < 0 || swapIdx >= ids.length) return;
            var tmp = ids[swapIdx];
            ids[swapIdx] = ids[idx];
            ids[idx] = tmp;
            updateIds(zone, ids);
        } else if (btn.classList.contains('hd-reset-img')) {
            var u = btn.getAttribute('data-url');
            var tInp = document.querySelector(btn.getAttribute('data-input'));
            var tPrev = document.querySelector(btn.getAttribute('data-preview'));
            if (tInp) tInp.value = u;
            if (tPrev) tPrev.src = u;
        }
    });

    function escapeHtml(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function runSearch() {
        var q = searchInp ? searchInp.value.trim() : '';
        var type = typeSel ? typeSel.value : 'all';
        resultsEl.innerHTML = '<div class="text-muted small py-2">Đang tìm sản phẩm...</div>';
        fetch(searchUrl + '?q=' + encodeURIComponent(q) + '&type=' + encodeURIComponent(type), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) { return r.json(); }).then(function (data) {
            var items = (data && data.items) ? data.items : [];
            if (!items.length) {
                resultsEl.innerHTML = '<div class="text-muted small py-2">Không tìm thấy sản phẩm phù hợp.</div>';
                return;
            }
            resultsEl.innerHTML = '';
            items.forEach(function (it) {
                prodCache[it.id] = it;
                var card = document.createElement('div');
                card.className = 'hd-res-item';
                card.innerHTML = '<img src="' + it.img + '" alt="">'
                    + '<div class="hd-res-meta">'
                    + '<div class="hd-res-name" title="' + escapeHtml(it.name) + '">#' + it.id + ' · ' + escapeHtml(it.name) + '</div>'
                    + '<div class="hd-res-price">' + Number(it.pro_price || 0).toLocaleString('vi-VN') + 'đ' + (it.flash_sale ? ' <span class="badge badge-warning">Flash Sale</span>' : '') + '</div>'
                    + '</div>'
                    + '<button type="button" class="btn btn-primary btn-sm hd-add-pid" data-pid="' + it.id + '" title="Thêm vào đích đang chọn">+ Pick</button>';
                resultsEl.appendChild(card);
            });
        }).catch(function () {
            resultsEl.innerHTML = '<div class="text-danger small py-2">Lỗi tải danh sách sản phẩm.</div>';
        });
    }

    var searchBtn = document.getElementById('hdPickerSearchBtn');
    if (searchBtn) searchBtn.addEventListener('click', runSearch);
    if (searchInp) {
        var deb = null;
        searchInp.addEventListener('input', function () {
            clearTimeout(deb);
            deb = setTimeout(runSearch, 280);
        });
    }
    if (typeSel) typeSel.addEventListener('change', runSearch);

    document.querySelectorAll('input[type="file"][data-preview-target]').forEach(function (fi) {
        fi.addEventListener('change', function () {
            var img = document.querySelector(this.getAttribute('data-preview-target'));
            if (this.files && this.files[0] && img) {
                var reader = new FileReader();
                reader.onload = function (ev) { img.src = ev.target.result; };
                reader.readAsDataURL(this.files[0]);
            }
        });
    });

    runSearch();
});
</script>
@endsection
