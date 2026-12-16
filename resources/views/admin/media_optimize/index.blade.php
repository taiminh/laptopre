@extends('templates.admin.master')
@section('content')
<div class="pcoded-main-container">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <div class="page-header-title">
                            <h5 class="m-b-10">Giám sát Cron Job Nén &amp; Tối ưu Ảnh</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-info mb-3" style="font-size: 13.5px; line-height: 1.55;">
            <strong>Cơ chế hoạt động của Cron nén ảnh (chế độ bảo toàn độ nét):</strong>
            Mỗi <strong>5 phút</strong> hệ thống chỉ tối ưu các ảnh nặng (&gt; <strong>100 KB</strong>) về ngưỡng giữ nét (<code>avatar &le; 180KB + thumb 700px</code>, <code>slide &le; 200KB</code>, <code>banner &amp; ảnh danh mục &le; 250KB (tối đa 1920px)</code>, <code>logo &le; 150KB (tối đa 1200px)</code>, tối đa <code>{{ $diag['max_kb'] }} KB</code>), tự động giữ nguyên ảnh đã &le; 100KB và sao lưu bản gốc vào <code>storage/app/media-backups/</code> trước khi ghi đè;
            toàn bộ <strong>avatar sản phẩm</strong>, <strong>banner</strong>, <strong>logo hãng</strong>, <strong>slide gallery</strong> &amp; ảnh bài viết được chuyển sang <strong>WebP</strong> nhẹ hơn 50–85% mà vẫn giữ nền trong suốt;
            chỉ giữ nguyên file <code>SVG</code> &amp; <code>GIF động</code>.
            Khi đổi đuôi tệp sang <code>.webp</code>, đường dẫn trong toàn bộ các bảng DB (gồm cả <code>resize_picture</code>) được cập nhật tự động và tệp cũ sẽ được xóa an toàn.
            Tác vụ tự động dời thư mục (<code>media:shard-folders</code>) hiện <strong>tắt mặc định</strong> (chỉ ảnh upload mới tự động chia thư mục) để không làm gãy các đường dẫn tĩnh hoặc cache cũ; nút <strong>Khôi phục ảnh lỗi</strong> bên dưới sẽ tự động quét và đồng bộ mọi ảnh đã đổi đuôi/dời thư mục về lại DB &amp; xóa cache.
            Ảnh bị lỗi khi xử lý được <strong>tạm bỏ qua trong 7 ngày</strong>; ảnh <code>stable</code> (không nén nhỏ hơn được nữa) được <strong>bỏ qua 30 ngày</strong> để không lặp lại vô ích; ảnh tĩnh giao diện (<code>templates</code> &gt; 250KB) được nén định kỳ lúc <strong>04:20 sáng</strong> mỗi ngày.
        </div>

        @if(session('success'))
            <div class="alert alert-success" style="white-space: pre-wrap;">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger" style="white-space: pre-wrap;">{{ session('error') }}</div>
        @endif

        {{-- Cảnh báo chẩn đoán --}}
        @if(!$tableReady)
            <div class="alert alert-danger">
                <strong>Chưa có bảng lưu lịch sử nén ảnh!</strong> Chạy <code>php artisan migrate</code> trên server để kích hoạt tính năng ghi log chi tiết từng ảnh.
            </div>
        @endif

        @if(!$diag['gd_jpg'])
            <div class="alert alert-danger">
                <strong>PHP GD extension chưa sẵn sàng!</strong> Máy chủ chưa hỗ trợ xử lý ảnh JPG/WebP nên không thể thực hiện nén ảnh.
            </div>
        @endif

        @if(!$diag['cron_enabled'])
            <div class="alert alert-warning">
                <strong>Cron tự động nén ảnh hiện đang TẮT</strong> (<code>MEDIA_CRON_ENABLED=false</code>).
                Để bật tự động chạy mỗi 5 phút, thêm/sửa <code>MEDIA_CRON_ENABLED=true</code> trong tệp <code>.env</code> trên server rồi chạy
                <code>php artisan config:clear &amp;&amp; php artisan config:cache</code>.
            </div>
        @endif

        @if(empty($diag['heartbeat']) || empty($diag['heartbeat']['is_alive']))
            <div class="alert alert-warning">
                <strong>Chưa ghi nhận <code>php artisan schedule:run</code> chạy tự động trong 5 phút qua!</strong>
                Hãy kiểm tra Crontab trên hosting (khai báo 1 dòng):
                <code>* * * * * cd {{ base_path() }} &amp;&amp; php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</code>
            </div>
        @endif

        {{-- Thanh điều khiển chạy tay --}}
        <div class="card">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
                <form method="POST" action="{{ route('admin.media_optimize.run') }}" class="form-inline flex-wrap" style="gap: 8px;">
                    @csrf
                    <label class="font-weight-bold mb-0">Phạm vi:</label>
                    <select name="scope" class="form-control form-control-sm">
                        <option value="avatars">Ảnh đại diện SP (avatars → WebP + thumb 700px)</option>
                        <option value="slides">Gallery slide SP (slides → WebP)</option>
                        <option value="banners">Banner &amp; Danh mục &amp; Chiến dịch (banners → WebP)</option>
                        <option value="others">Logo hãng, Icon, Tin tức, Đánh giá (others → WebP)</option>
                        <option value="templates">Ảnh tĩnh template (&gt; 250KB)</option>
                        <option value="all">Tất cả phạm vi DB (all → WebP)</option>
                    </select>
                    <label class="font-weight-bold mb-0 ml-1">Số ảnh:</label>
                    <input type="number" name="limit" value="20" min="1" max="300" class="form-control form-control-sm" style="width: 82px;">
                    <div class="form-check ml-1">
                        <input type="checkbox" class="form-check-input" id="moDryRun" name="dry_run" value="1" checked>
                        <label class="form-check-label" for="moDryRun">Mô phỏng (dry-run)</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Chạy ngay</button>
                </form>

                <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <form method="POST" action="{{ route('admin.media_optimize.recover') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm">
                            Khôi phục ảnh lỗi (Đồng bộ DB &amp; Cache)
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.media_optimize.retry') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-warning btn-sm" {{ $stats['failed_7d'] === 0 ? 'disabled' : '' }}>
                            Thử lại ảnh lỗi ({{ number_format($stats['failed_7d']) }})
                        </button>
                    </form>
                    <a href="{{ route('admin.site_audit.tools') }}" class="btn btn-outline-secondary btn-sm">Công cụ SEO &amp; Ảnh</a>
                </div>
            </div>
        </div>

        {{-- Thẻ thống kê --}}
        <div class="row">
            <div class="col-md-3 col-6">
                <div class="card">
                    <div class="card-body py-3">
                        <div class="small text-muted">Đã nén</div>
                        <h4 class="text-success mb-0">{{ number_format($stats['total_optimized']) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card">
                    <div class="card-body py-3">
                        <div class="small text-muted">Dung lượng tiết kiệm</div>
                        <h4 class="text-primary mb-0">{{ number_format($stats['saved_bytes'] / 1048576, 2) }} MB</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card">
                    <div class="card-body py-3">
                        <div class="small text-muted">Còn &gt; ngưỡng (lượt gần nhất)</div>
                        <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                            <h4 class="mb-0 {{ $stats['backlog'] === 0 ? 'text-success' : 'text-warning' }}">
                                {{ $stats['backlog'] !== null ? number_format($stats['backlog']) : '—' }}
                            </h4>
                            @if($stats['backlog'] === 0)
                                <span class="badge badge-success">Đã ổn định</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card">
                    <div class="card-body py-3">
                        <div class="small text-muted">Ảnh lớn nhất còn lại</div>
                        <h4 class="text-dark mb-0">
                            {{ $stats['largest_kb'] !== null ? number_format($stats['largest_kb'], 1) . ' KB' : '—' }}
                        </h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card">
                    <div class="card-body py-3">
                        <div class="small text-muted">Lỗi 7 ngày</div>
                        <h4 class="text-danger mb-0">{{ number_format($stats['failed_7d']) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card">
                    <div class="card-body py-3">
                        <div class="small text-muted">Thiếu file 7 ngày</div>
                        <h4 class="text-secondary mb-0">{{ number_format($stats['missing_7d']) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card">
                    <div class="card-body py-3">
                        <div class="small text-muted">Chờ nén (mô phỏng)</div>
                        <h4 class="text-info mb-0">{{ number_format($stats['dry_pending']) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card">
                    <div class="card-body py-3">
                        <div class="small text-muted">Lần chạy cron gần nhất</div>
                        @if($stats['last_cron_run'])
                            <div class="font-weight-bold" style="font-size: 13px;">{{ $stats['last_cron_run']->created_at }}</div>
                            <div class="small text-muted">
                                {{ $stats['last_cron_age'] !== null ? $stats['last_cron_age'] . ' phút trước' : '' }}
                            </div>
                        @else
                            <div class="font-weight-bold text-muted" style="font-size: 13px;">Chưa có</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Lịch sử lượt chạy --}}
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                <h6 class="mb-0">Lịch sử các lượt chạy gần đây (20 lượt)</h6>
                <div class="small text-muted">
                    Ngưỡng: <code>{{ $diag['max_kb'] }} KB</code> |
                    GD JPG: <span class="badge {{ $diag['gd_jpg'] ? 'badge-success' : 'badge-danger' }}">{{ $diag['gd_jpg'] ? 'OK' : 'Thiếu' }}</span> |
                    WebP: <span class="badge {{ $diag['gd_webp'] ? 'badge-success' : 'badge-warning' }}">{{ $diag['gd_webp'] ? 'OK' : 'Không' }}</span> |
                    MEDIA_CRON_ENABLED: <span class="badge {{ $diag['cron_enabled'] ? 'badge-success' : 'badge-secondary' }}">{{ $diag['cron_enabled'] ? 'BẬT' : 'TẮT' }}</span>
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Thời gian</th>
                            <th>Nguồn</th>
                            <th>Phạm vi</th>
                            <th>Chế độ</th>
                            <th class="text-right">Còn &gt; ngưỡng</th>
                            <th class="text-right">Lớn nhất (KB)</th>
                            <th class="text-right">Đã nén</th>
                            <th class="text-right">Chuẩn</th>
                            <th class="text-right">Thiếu</th>
                            <th class="text-right">Lỗi</th>
                            <th class="text-right">Bỏ qua cũ</th>
                            <th class="text-right">Trước → Sau</th>
                            <th class="text-right">Tiết kiệm</th>
                            <th class="text-right">Thời lượng</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($runs as $r)
                            @php
                                $savedRun = max(0, (int) $r->bytes_before - (int) $r->bytes_after);
                                $pctRun   = $r->bytes_before > 0 ? round(($savedRun / $r->bytes_before) * 100, 1) : 0;
                                $srcBadge = $r->source === 'cron' ? 'badge-primary' : ($r->source === 'admin' ? 'badge-info' : 'badge-secondary');
                            @endphp
                            <tr>
                                <td class="small">{{ $r->created_at }}</td>
                                <td><span class="badge {{ $srcBadge }}">{{ strtoupper($r->source) }}</span></td>
                                <td><code>{{ $r->scope }}</code></td>
                                <td>
                                    @if($r->dry_run)
                                        <span class="badge badge-info">DRY-RUN</span>
                                    @else
                                        <span class="badge badge-success">THỰC THI</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ isset($r->candidates) ? number_format($r->candidates) : '—' }}</td>
                                <td class="text-right small">{{ isset($r->largest_bytes) ? number_format($r->largest_bytes / 1024, 1) : '—' }}</td>
                                <td class="text-right font-weight-bold text-success">{{ number_format($r->optimized) }}</td>
                                <td class="text-right text-muted">{{ number_format($r->already_ok) }}</td>
                                <td class="text-right text-secondary">{{ number_format($r->missing) }}</td>
                                <td class="text-right {{ $r->failed > 0 ? 'text-danger font-weight-bold' : 'text-muted' }}">{{ number_format($r->failed) }}</td>
                                <td class="text-right text-muted">{{ number_format($r->skipped) }}</td>
                                <td class="text-right small">
                                    {{ number_format($r->bytes_before / 1048576, 2) }} → {{ number_format($r->bytes_after / 1048576, 2) }} MB
                                </td>
                                <td class="text-right small font-weight-bold text-primary">{{ $pctRun }}%</td>
                                <td class="text-right small text-muted">{{ number_format($r->duration_ms / 1000, 2) }}s</td>
                            </tr>
                        @empty
                            <tr><td colspan="14" class="text-center text-muted py-3">Chưa có lịch sử lượt chạy nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Bảng chi tiết từng ảnh --}}
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
                <h6 class="mb-0">Chi tiết từng ảnh đã xử lý / chờ nén / lỗi</h6>
                <form method="GET" class="form-inline flex-wrap" style="gap: 6px;">
                    <select name="status" class="form-control form-control-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="optimized" {{ $filters['status'] === 'optimized' ? 'selected' : '' }}>Đã nén (optimized)</option>
                        <option value="dry" {{ $filters['status'] === 'dry' ? 'selected' : '' }}>Chờ nén (dry-run)</option>
                        <option value="stable" {{ $filters['status'] === 'stable' ? 'selected' : '' }}>Ổn định / không nén thêm được (stable)</option>
                        <option value="failed" {{ $filters['status'] === 'failed' ? 'selected' : '' }}>Lỗi (failed)</option>
                        <option value="missing" {{ $filters['status'] === 'missing' ? 'selected' : '' }}>Thiếu file (missing)</option>
                    </select>
                    <select name="table" class="form-control form-control-sm">
                        <option value="">-- Tất cả bảng --</option>
                        @foreach($tables as $tb)
                            <option value="{{ $tb }}" {{ $filters['table'] === $tb ? 'selected' : '' }}>{{ $tb }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Tìm đường dẫn ảnh..." class="form-control form-control-sm" style="width: 210px;">
                    <button type="submit" class="btn btn-primary btn-sm">Lọc</button>
                    @if($filters['status'] !== '' || $filters['table'] !== '' || $filters['q'] !== '')
                        <a href="{{ route('admin.media_optimize.index') }}" class="btn btn-outline-secondary btn-sm">Xóa lọc</a>
                    @endif
                </form>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th style="width: 60px;" class="text-center">Ảnh</th>
                            <th style="width: 95px;">Trạng thái</th>
                            <th style="width: 170px;">Bảng / Cột / Profile</th>
                            <th>Đường dẫn cũ → mới</th>
                            <th style="width: 155px;" class="text-right">Dung lượng (KB)</th>
                            <th style="width: 170px;">Lý do / Ghi chú</th>
                            <th style="width: 135px;">Thời gian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($tableReady && count($logs) > 0)
                            @foreach($logs as $row)
                                @php
                                    $displayPath = $row->new_path ?: $row->old_path;
                                    $imgSrc = ($row->table_name === 'templates')
                                        ? asset(ltrim($displayPath, '/'))
                                        : asset('upload/' . ltrim($displayPath, '/'));
                                    $stClass = $row->status === 'optimized'
                                        ? 'badge-success'
                                        : ($row->status === 'failed' ? 'badge-danger' : ($row->status === 'dry' ? 'badge-info' : ($row->status === 'stable' ? 'badge-warning' : 'badge-secondary')));
                                    $oldKb = round($row->old_size / 1024, 1);
                                    $newKb = round($row->new_size / 1024, 1);
                                    $pctSave = $row->old_size > 0 && $row->new_size > 0 && $row->old_size > $row->new_size
                                        ? round((($row->old_size - $row->new_size) / $row->old_size) * 100, 1)
                                        : 0;
                                @endphp
                                <tr>
                                    <td class="text-center align-middle">
                                        @if($row->status !== 'missing')
                                            <img src="{{ $imgSrc }}" width="48" height="48" loading="lazy" alt="" style="object-fit: cover; border-radius: 6px; background: #f1f5f9;">
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    <td class="align-middle">
                                        <span class="badge {{ $stClass }}">{{ strtoupper($row->status) }}</span>
                                        <div class="small text-muted mt-1">{{ strtoupper($row->source) }}</div>
                                    </td>
                                    <td class="align-middle small">
                                        <div><strong>{{ $row->table_name }}</strong>{{ $row->record_id ? '#' . $row->record_id : '' }}</div>
                                        @if($row->column_name)
                                            <div class="text-muted">{{ $row->column_name }}</div>
                                        @endif
                                        @if($row->profile)
                                            <span class="badge badge-light border">{{ $row->profile }}</span>
                                        @endif
                                    </td>
                                    <td class="align-middle small" style="word-break: break-all;">
                                        <div class="text-muted">{{ $row->old_path }}</div>
                                        @if($row->new_path && $row->new_path !== $row->old_path)
                                            <div class="text-success font-weight-bold">→ {{ $row->new_path }}</div>
                                        @endif
                                    </td>
                                    <td class="align-middle text-right small">
                                        @if($row->old_size > 0)
                                            <div>{{ number_format($oldKb, 1) }} KB → <strong>{{ number_format($newKb, 1) }} KB</strong></div>
                                            @if($pctSave > 0)
                                                <div class="text-success font-weight-bold">-{{ $pctSave }}%</div>
                                            @endif
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="align-middle small {{ $row->status === 'failed' ? 'text-danger' : 'text-muted' }}" style="word-break: break-word;">
                                        {{ $row->reason }}
                                    </td>
                                    <td class="align-middle small text-muted">{{ $row->created_at }}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr><td colspan="7" class="text-center text-muted py-3">Chưa có dữ liệu log ảnh nào phù hợp.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
            @if($tableReady && method_exists($logs, 'links'))
                <div class="card-footer d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                    <div class="small text-muted">
                        Tổng: {{ number_format($logs->total()) }} bản ghi
                    </div>
                    <div>{{ $logs->links() }}</div>
                </div>
            @endif
        </div>

        {{-- Log CLI media-cron.log --}}
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                <div>
                    <h6 class="mb-0">Nhật ký file CLI (<code>storage/logs/media-cron.log</code>)</h6>
                    <div class="small text-muted">
                        Dung lượng: {{ $diag['media_log']['size_kb'] }} KB
                        @if(!empty($diag['media_log']['updated_at'])) — Cập nhật: {{ $diag['media_log']['updated_at'] }} @endif
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap: 6px;">
                    <a href="{{ route('admin.media_optimize.index') }}" class="btn btn-outline-secondary btn-sm">Làm mới</a>
                    <form method="POST" action="{{ route('admin.media_optimize.clear_log') }}" class="d-inline" onsubmit="return confirm('Xóa nội dung file storage/logs/media-cron.log?');">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm">Xóa log</button>
                    </form>
                </div>
            </div>
            <div class="card-body">
                <pre style="background:#0f172a;color:#e2e8f0;max-height:360px;overflow:auto;font-size:12px;padding:12px;border-radius:6px;white-space:pre-wrap;margin:0;">{{ $diag['media_log']['content'] !== '' ? $diag['media_log']['content'] : 'Chưa có output CLI nào trong storage/logs/media-cron.log.' }}</pre>
            </div>
        </div>
    </div>
</div>
@endsection
