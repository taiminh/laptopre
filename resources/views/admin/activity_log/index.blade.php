@extends('templates.admin.master')
@section('content')
<style>
    .al-page { font-size: 14px; color: #1e293b; }
    .al-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin-bottom: 16px; }
    .al-kpi {
        background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 13px 16px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
    }
    .al-kpi-lbl { font-size: 13px; color: #64748b; font-weight: 600; margin-bottom: 4px; }
    .al-kpi-val { font-size: 22px; font-weight: 800; color: #0f172a; line-height: 1.2; }
    .al-kpi.is-ok .al-kpi-val { color: #059669; }
    .al-kpi.is-fail .al-kpi-val { color: #dc2626; }
    .al-kpi.is-deny .al-kpi-val { color: #d97706; }

    .al-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04); }
    .al-head {
        padding: 15px 20px; border-bottom: 1px solid #e2e8f0;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
    }
    .al-filter-bar {
        display: flex; flex-wrap: wrap; align-items: center; gap: 8px;
        background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 9px; padding: 10px 12px; margin-bottom: 14px;
    }
    .al-ctrl {
        height: 36px; padding: 0 10px; font-size: 13.5px; color: #0f172a;
        background: #fff; border: 1px solid #cbd5e1; border-radius: 7px; outline: none;
    }
    .al-ctrl:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12); }

    .al-table-wrap { border: 1px solid #cbd5e1; border-radius: 9px; overflow-x: auto; }
    table.al-table { width: 100%; border-collapse: collapse; margin: 0; font-size: 13.5px; }
    table.al-table thead th {
        background: #f1f5f9; color: #334155; font-size: 12.5px; font-weight: 700; text-transform: uppercase;
        padding: 10px 10px; border-bottom: 2px solid #cbd5e1; text-align: left; white-space: nowrap;
    }
    table.al-table tbody td {
        padding: 9px 10px; border-top: 1px solid #e2e8f0; vertical-align: top; color: #1e293b;
    }
    table.al-table tbody tr:hover { background: #f8fafc; }
    table.al-table tbody tr.row-failed { background: #fef2f2; }
    table.al-table tbody tr.row-denied { background: #fffbeb; }

    .al-badge {
        display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px;
        border-radius: 6px; font-size: 12px; font-weight: 700; white-space: nowrap;
    }
    .al-st-success { background: #dcfce7; color: #166534; }
    .al-st-failed { background: #fee2e2; color: #b91c1c; }
    .al-st-denied { background: #fef3c7; color: #b45309; }
    .al-mod { background: #eff6ff; color: #1d4ed8; font-weight: 600; }
    .al-code-box {
        background: #0f172a; color: #e2e8f0; border-radius: 8px; padding: 12px;
        font-family: Consolas, monospace; font-size: 12.5px; max-height: 320px; overflow: auto; white-space: pre-wrap; word-break: break-word;
    }
</style>

<div class="pcoded-main-container al-page">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <ul class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                            <li class="breadcrumb-item">Hệ thống</li>
                            <li class="breadcrumb-item">Nhật ký đăng nhập &amp; thao tác (14 ngày)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        @include('errors.msg')

        <!-- KPI Summary -->
        <div class="al-kpis">
            <div class="al-kpi">
                <div class="al-kpi-lbl">Tổng thao tác (14 ngày)</div>
                <div class="al-kpi-val">{{ number_format($stats['total']) }}</div>
            </div>
            <div class="al-kpi is-ok">
                <div class="al-kpi-lbl">Thao tác đúng / Thành công</div>
                <div class="al-kpi-val">{{ number_format($stats['success']) }}</div>
            </div>
            <div class="al-kpi is-fail">
                <div class="al-kpi-lbl">Thao tác sai / Lỗi</div>
                <div class="al-kpi-val">{{ number_format($stats['failed']) }}</div>
            </div>
            <div class="al-kpi is-deny">
                <div class="al-kpi-lbl">Bị chặn do không đủ quyền</div>
                <div class="al-kpi-val">{{ number_format($stats['denied']) }}</div>
            </div>
            <div class="al-kpi is-ok">
                <div class="al-kpi-lbl">Đăng nhập thành công</div>
                <div class="al-kpi-val">{{ number_format($stats['login_success']) }}</div>
            </div>
            <div class="al-kpi is-fail">
                <div class="al-kpi-lbl">Đăng nhập sai mật khẩu</div>
                <div class="al-kpi-val">{{ number_format($stats['login_failed']) }}</div>
            </div>
        </div>

        <div class="al-card">
            <div class="al-head">
                <div>
                    <h4 class="mb-1 font-weight-bold text-dark">Nhật ký đăng nhập &amp; thao tác quản trị</h4>
                    <div class="text-muted" style="font-size: 13px;">
                        Tự động lưu trữ trong <strong>14 ngày gần nhất</strong> và tự động dọn dữ liệu cũ hơn để giữ CSDL nhẹ.
                        @if ($olderCount > 0)
                            <span class="text-warning font-weight-bold ml-1">(Đang có {{ number_format($olderCount) }} bản ghi &gt; 14 ngày chờ dọn)</span>
                        @endif
                    </div>
                </div>
                <form action="{{ route('admin.activity_log.prune') }}" method="post" onsubmit="return confirm('Xóa toàn bộ nhật ký cũ hơn 14 ngày?');">
                    @csrf
                    <input type="hidden" name="days" value="14">
                    <button type="submit" class="btn btn-outline-danger btn-sm font-weight-bold" style="font-size: 13.5px; padding: 6px 13px;">
                        <i class="fas fa-broom mr-1"></i> Dọn log cũ hơn 14 ngày
                    </button>
                </form>
            </div>

            <div class="card-body" style="padding: 16px 20px;">
                <form action="{{ route('admin.activity_log.index') }}" method="get" class="al-filter-bar">
                    <input type="text" class="al-ctrl" name="keyword" style="flex: 1 1 200px;"
                           placeholder="Tìm mô tả, tài khoản, IP, route..." value="{{ request('keyword') }}">

                    <select class="al-ctrl" name="user_id" style="flex: 0 1 180px;">
                        <option value="">Tài khoản: Tất cả</option>
                        <option value="guest" {{ request('user_id') === 'guest' ? 'selected' : '' }}>Khách (chưa đăng nhập)</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" {{ (string) request('user_id') === (string) $u->id ? 'selected' : '' }}>
                                {{ $u->name }} ({{ $u->email }})
                            </option>
                        @endforeach
                    </select>

                    <select class="al-ctrl" name="status" style="flex: 0 1 155px;">
                        <option value="">Kết quả: Tất cả</option>
                        <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>✓ Đúng / Thành công</option>
                        <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>✕ Sai / Thất bại</option>
                        <option value="denied" {{ request('status') === 'denied' ? 'selected' : '' }}>⛔ Bị chặn quyền</option>
                    </select>

                    <select class="al-ctrl" name="module" style="flex: 0 1 140px;">
                        <option value="">Module: Tất cả</option>
                        @foreach ($modules as $mod)
                            <option value="{{ $mod }}" {{ request('module') === $mod ? 'selected' : '' }}>{{ strtoupper($mod) }}</option>
                        @endforeach
                    </select>

                    <input type="date" class="al-ctrl" name="date_from" value="{{ request('date_from') }}" title="Từ ngày">
                    <input type="date" class="al-ctrl" name="date_to" value="{{ request('date_to') }}" title="Đến ngày">

                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold" style="height: 36px; padding: 0 14px;">
                        <i class="fas fa-search mr-1"></i> Lọc
                    </button>
                    @if (request()->except('page'))
                        <a href="{{ route('admin.activity_log.index') }}" class="btn btn-outline-secondary btn-sm" style="height: 36px; line-height: 26px;">Xóa lọc</a>
                    @endif
                </form>

                <div class="al-table-wrap">
                    <table class="al-table">
                        <thead>
                            <tr>
                                <th style="width: 135px;">Thời gian</th>
                                <th style="width: 195px;">Tài khoản &amp; Vai trò</th>
                                <th style="width: 120px;">Kết quả</th>
                                <th style="width: 95px;">Module</th>
                                <th>Mô tả thao tác</th>
                                <th style="width: 115px;">IP</th>
                                <th style="width: 85px;">Chi tiết</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($logs as $log)
                                @php
                                    $rowCls = $log->status === 'failed' ? 'row-failed' : ($log->status === 'denied' ? 'row-denied' : '');
                                @endphp
                                <tr class="{{ $rowCls }}">
                                    <td style="white-space: nowrap; font-variant-numeric: tabular-nums;">
                                        <strong>{{ $log->created_at ? $log->created_at->format('d/m/Y') : '' }}</strong><br>
                                        <span class="text-muted">{{ $log->created_at ? $log->created_at->format('H:i:s') : '' }}</span>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $log->user_name ?: 'Khách' }}</div>
                                        @if ($log->user_email)
                                            <div class="text-muted" style="font-size: 12.5px;">{{ $log->user_email }}</div>
                                        @endif
                                        <span class="badge badge-light border mt-1" style="font-size: 11.5px;">{{ $log->user_role_label }}</span>
                                    </td>
                                    <td>
                                        @if ($log->status === 'success')
                                            <span class="al-badge al-st-success"><i class="fas fa-check-circle"></i> Đúng</span>
                                        @elseif ($log->status === 'denied')
                                            <span class="al-badge al-st-denied"><i class="fas fa-ban"></i> Chặn quyền</span>
                                        @else
                                            <span class="al-badge al-st-failed"><i class="fas fa-times-circle"></i> Sai / Lỗi</span>
                                        @endif
                                        <div class="text-muted mt-1" style="font-size: 11.5px;">{{ $log->method }} · {{ $log->status_code }}</div>
                                    </td>
                                    <td>
                                        <span class="al-badge al-mod">{{ strtoupper($log->module) }}</span>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $log->description ?: $log->action }}</div>
                                        @if ($log->route_name)
                                            <div class="text-muted" style="font-size: 12px;"><code>{{ $log->route_name }}</code></div>
                                        @endif
                                    </td>
                                    <td style="font-family: Consolas, monospace; font-size: 12.5px;">{{ $log->ip_address }}</td>
                                    <td>
                                        <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2 js-log-detail"
                                                data-user="{{ e($log->user_name . ' (' . $log->user_email . ')') }}"
                                                data-role="{{ e($log->user_role_label) }}"
                                                data-time="{{ $log->created_at ? $log->created_at->format('d/m/Y H:i:s') : '' }}"
                                                data-desc="{{ e($log->description) }}"
                                                data-url="{{ e($log->method . ' ' . $log->url) }}"
                                                data-ip="{{ e($log->ip_address) }}"
                                                data-ua="{{ e($log->user_agent) }}"
                                                data-payload="{{ e($log->payload ?: '(Không có dữ liệu gửi kèm)') }}">
                                            Xem
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        Chưa có nhật ký thao tác nào phù hợp bộ lọc.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between mt-3" style="gap: 10px;">
                    <div class="text-muted" style="font-size: 13.5px;">
                        Hiển thị <strong>{{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }}</strong> / <strong>{{ number_format($logs->total()) }}</strong> dòng nhật ký
                    </div>
                    <div>{{ $logs->appends(request()->input())->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal fade" id="alDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document" style="max-width: 720px;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold">Chi tiết nhật ký thao tác</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" style="font-size: 14px;">
                <p class="mb-2"><strong>Tài khoản:</strong> <span id="mLogUser"></span> — <span class="badge badge-info" id="mLogRole"></span></p>
                <p class="mb-2"><strong>Thời gian:</strong> <span id="mLogTime"></span> · <strong>IP:</strong> <code id="mLogIp"></code></p>
                <p class="mb-2"><strong>Hành động:</strong> <span id="mLogDesc"></span></p>
                <p class="mb-2"><strong>URL:</strong> <code id="mLogUrl" style="word-break: break-all;"></code></p>
                <p class="mb-2"><strong>Trình duyệt:</strong> <span id="mLogUa" class="text-muted" style="font-size: 12.5px;"></span></p>
                <div class="mt-3">
                    <strong>Dữ liệu gửi lên (đã ẩn mật khẩu &amp; token):</strong>
                    <div class="al-code-box mt-2" id="mLogPayload"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(function() {
    $(document).on('click', '.js-log-detail', function() {
        var $b = $(this);
        $('#mLogUser').text($b.data('user'));
        $('#mLogRole').text($b.data('role'));
        $('#mLogTime').text($b.data('time'));
        $('#mLogDesc').text($b.data('desc'));
        $('#mLogUrl').text($b.data('url'));
        $('#mLogIp').text($b.data('ip'));
        $('#mLogUa').text($b.data('ua'));
        var raw = $b.data('payload');
        try {
            raw = JSON.stringify(JSON.parse(raw), null, 2);
        } catch (e) {}
        $('#mLogPayload').text(raw);
        $('#alDetailModal').modal('show');
    });
});
</script>
@endsection
