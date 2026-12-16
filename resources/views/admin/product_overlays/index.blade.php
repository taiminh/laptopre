@extends('templates.admin.master')
@section('content')
<style>
    .ppo-thumb-row { display: flex; align-items: center; gap: 10px; }
    .ppo-thumb-box {
        width: 72px; height: 46px; border-radius: 8px; border: 1px solid #e4e7ec;
        background: #f8fafc; display: inline-flex; align-items: center; justify-content: center;
        overflow: hidden; position: relative; flex-shrink: 0;
    }
    .ppo-thumb-box.is-badge { width: 46px; height: 46px; }
    .ppo-thumb-box img { max-width: 100%; max-height: 100%; object-fit: contain; display: block; }
    .ppo-thumb-empty { font-size: 11px; color: #98a2b3; font-weight: 500; }
    .ppo-code-list { display: flex; flex-wrap: wrap; gap: 4px; max-width: 310px; }
    .ppo-code-chip {
        display: inline-block; font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 11.5px; font-weight: 700; color: #0159a0;
        background: #eff6ff; border: 1px solid #bfdbfe; padding: 2px 7px; border-radius: 6px;
    }
    .ppo-code-more {
        display: inline-block; font-size: 11.5px; font-weight: 600;
        color: #475467; background: #f2f4f7; padding: 2px 7px; border-radius: 6px;
    }
</style>

<div class="pcoded-main-container">
    <div class="pcoded-content">
        @if(session('msg'))
            <div class="alert alert-success alert-dismissible fade show mb-3" style="border-radius:10px;border:1px solid #abefc6;background:#ecfdf3;color:#027a48;" role="alert">
                <i class="feather icon-check-circle mr-1"></i> {{ session('msg') }}
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif

        @if(!$tableReady)
            <div class="alert alert-warning mb-3" style="border-radius:10px;border:1px solid #fedf89;background:#fffaeb;color:#b54708;">
                <strong>Chưa khởi tạo bảng CSDL:</strong> Vui lòng chạy file SQL <code>database/sql/product_promo_overlays.sql</code> hoặc lệnh <code>php artisan migrate</code> để kích hoạt tính năng quản lý Frame &amp; Badge sản phẩm.
            </div>
        @endif

        <div class="adm-page-hd">
            <div>
                <h1 class="adm-page-title">Frame &amp; Badge Khuyến mãi Sản phẩm</h1>
                <p class="adm-page-sub">Gắn <strong>Frame</strong> ngoài thẻ sản phẩm (Trang chủ, Danh mục, SP tương tự) và <strong>Badge</strong> góc ảnh trong Trang chi tiết chỉ bằng cách nhập mã SKU và đường dẫn ảnh có sẵn.</p>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <a href="{{ route('admin.product_overlay.create') }}" class="adm-btn is-primary">
                    <i class="feather icon-plus"></i> Thêm chương trình mới
                </a>
            </div>
        </div>

        {{-- 4 KPI TỔNG QUAN --}}
        <div class="adm-kpi-row">
            <div class="adm-kpi-box">
                <div class="adm-kpi-hd">
                    <span class="adm-kpi-lbl">Tổng chương trình</span>
                    <span class="adm-kpi-ico"><i class="feather icon-layers"></i></span>
                </div>
                <div class="adm-kpi-val">{{ number_format($kpi['total']) }}</div>
                <div class="adm-kpi-foot"><span>Nhóm Frame &amp; Badge đã cấu hình</span></div>
            </div>
            <div class="adm-kpi-box">
                <div class="adm-kpi-hd">
                    <span class="adm-kpi-lbl">Đang hiển thị ngoài web</span>
                    <span class="adm-kpi-ico"><i class="feather icon-check-circle"></i></span>
                </div>
                <div class="adm-kpi-val" style="color:#027a48;">{{ number_format($kpi['running']) }}</div>
                <div class="adm-kpi-foot"><span>Đang bật &amp; trong thời gian hiệu lực</span></div>
            </div>
            <div class="adm-kpi-box">
                <div class="adm-kpi-hd">
                    <span class="adm-kpi-lbl">Tổng mã SKU áp dụng</span>
                    <span class="adm-kpi-ico"><i class="feather icon-tag"></i></span>
                </div>
                <div class="adm-kpi-val">{{ number_format($kpi['total_codes']) }}</div>
                <div class="adm-kpi-foot"><span>Mã sản phẩm duy nhất được gắn</span></div>
            </div>
            <div class="adm-kpi-box">
                <div class="adm-kpi-hd">
                    <span class="adm-kpi-lbl">Có khung Đặc quyền</span>
                    <span class="adm-kpi-ico"><i class="fas fa-gift"></i></span>
                </div>
                <div class="adm-kpi-val">{{ number_format($kpi['with_privilege']) }}</div>
                <div class="adm-kpi-foot"><span>Hiển thị thêm hộp quà ở trang chi tiết</span></div>
            </div>
        </div>

        {{-- BỘ LỌC & BẢNG DANH SÁCH --}}
        <div class="adm-card">
            <div class="adm-card-hd">
                <h5><i class="feather icon-layers text-primary"></i> Danh sách Frame &amp; Badge theo mã sản phẩm</h5>
                <form method="GET" action="{{ route('admin.product_overlay.index') }}" class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <input type="text" name="q" value="{{ $q }}" class="adm-input" placeholder="Tìm tên chương trình hoặc mã SKU..." style="width: 250px; height: 34px; font-size: 12.5px;">
                    <select name="status" class="adm-select" style="width: 145px; height: 34px; font-size: 12.5px;">
                        <option value="">Tất cả trạng thái</option>
                        <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Đang bật</option>
                        <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Đang tắt</option>
                    </select>
                    <button type="submit" class="adm-btn is-sm is-primary">Lọc</button>
                    @if($q !== '' || $status !== '')
                        <a href="{{ route('admin.product_overlay.index') }}" class="adm-btn is-sm">Đặt lại</a>
                    @endif
                </form>
            </div>

            <div class="table-responsive">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Chương trình</th>
                            <th>Frame (Trang chủ / Danh mục)</th>
                            <th>Badge (Trang chi tiết)</th>
                            <th>Mã sản phẩm (SKU)</th>
                            <th>Hiệu lực</th>
                            <th>Trạng thái</th>
                            <th class="text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($overlays as $item)
                            @php
                                $codes = $item->parsedCodes();
                                $frameUrl = $item->normalizedFrameUrl();
                                $badgeUrl = $item->normalizedBadgeUrl();
                                $st = $item->statusMeta();
                            @endphp
                            <tr>
                                <td>
                                    <div style="font-weight:700;color:#101828;font-size:13.5px;">{{ $item->name }}</div>
                                    <div class="d-flex flex-wrap align-items-center mt-1" style="gap:6px;font-size:11.5px;color:#667085;">
                                        <span>Ưu tiên: <strong style="color:#344054;">{{ $item->priority }}</strong></span>
                                        @if($item->hasPrivilegeBox())
                                            <span class="adm-pill is-info" style="font-size:11px;padding:1px 7px;"><i class="fas fa-gift mr-1"></i>Có Đặc quyền</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if($frameUrl !== '')
                                        <div class="ppo-thumb-row">
                                            <span class="ppo-thumb-box" title="{{ $frameUrl }}">
                                                <img src="{{ $frameUrl }}" alt="Frame">
                                            </span>
                                            <span style="font-size:11.5px;color:#475467;max-width:165px;word-break:break-all;">{{ basename($frameUrl) }}</span>
                                        </div>
                                    @else
                                        <span class="ppo-thumb-empty">Không gắn</span>
                                    @endif
                                </td>
                                <td>
                                    @if($badgeUrl !== '')
                                        <div class="ppo-thumb-row">
                                            <span class="ppo-thumb-box is-badge" title="{{ $badgeUrl }}">
                                                <img src="{{ $badgeUrl }}" alt="Badge">
                                            </span>
                                            <span style="font-size:11.5px;color:#475467;max-width:140px;word-break:break-all;">{{ basename($badgeUrl) }}</span>
                                        </div>
                                    @else
                                        <span class="ppo-thumb-empty">Không gắn</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="ppo-code-list">
                                        @foreach(array_slice($codes, 0, 5) as $c)
                                            <span class="ppo-code-chip">{{ $c }}</span>
                                        @endforeach
                                        @if(count($codes) > 5)
                                            <span class="ppo-code-more">+{{ count($codes) - 5 }} mã</span>
                                        @endif
                                    </div>
                                    <div style="font-size:11.5px;color:#667085;margin-top:4px;">Tổng {{ count($codes) }} mã</div>
                                </td>
                                <td style="font-size:12px;color:#475467;white-space:nowrap;">
                                    @if($item->start_at || $item->end_at)
                                        <div>{{ $item->start_at ? $item->start_at->format('d/m/Y') : 'Ngay lập tức' }}</div>
                                        <div style="color:#667085;">→ {{ $item->end_at ? $item->end_at->format('d/m/Y') : 'Không giới hạn' }}</div>
                                    @else
                                        <span style="color:#667085;">Luôn hiển thị</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="adm-pill {{ $st['pill'] }}">{{ $st['label'] }}</span>
                                </td>
                                <td class="text-right" style="white-space:nowrap;">
                                    <a href="{{ route('admin.product_overlay.edit', $item->id) }}" class="adm-btn is-sm" title="Chỉnh sửa">
                                        <i class="feather icon-edit-2"></i> Sửa
                                    </a>
                                    <form method="POST" action="{{ route('admin.product_overlay.toggle', $item->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="adm-btn is-sm" title="{{ $item->is_active ? 'Tạm tắt' : 'Bật lại' }}">
                                            <i class="feather icon-power"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.product_overlay.delete', $item->id) }}" class="d-inline" onsubmit="return confirm('Bạn chắc chắn muốn xóa chương trình «{{ addslashes($item->name) }}»?');">
                                        @csrf
                                        <button type="submit" class="adm-btn is-sm is-danger" title="Xóa">
                                            <i class="feather icon-trash-2"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5" style="color:#667085;">
                                    <div style="font-size:14px;font-weight:600;color:#344054;margin-bottom:6px;">Chưa có chương trình Frame &amp; Badge nào</div>
                                    <p class="mb-3" style="font-size:12.5px;">Tạo chương trình mới, dán đường dẫn ảnh <code>frame.png</code> / <code>badge.png</code> và nhập danh sách mã SKU để áp dụng ngay trên toàn site.</p>
                                    <a href="{{ route('admin.product_overlay.create') }}" class="adm-btn is-primary">
                                        <i class="feather icon-plus"></i> Thêm chương trình đầu tiên
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($tableReady && method_exists($overlays, 'links') && $overlays->hasPages())
                <div class="adm-card-bd border-top d-flex justify-content-end">
                    {{ $overlays->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
