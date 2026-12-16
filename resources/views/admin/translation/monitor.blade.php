@extends('templates.admin.master')
@section('content')
<div class="pcoded-main-container">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <div class="page-header-title">
                            <h5 class="m-b-10">Giám sát Hệ thống Cron Job Dịch Cơ Sở Dữ Liệu</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <a href="{{ route('admin.translation.ui', ['locale' => $targetLocale]) }}" class="btn btn-outline-primary btn-sm mr-1">Câu chữ Blade (UI)</a>
            <a href="{{ route('admin.translation.content', ['locale' => $targetLocale]) }}" class="btn btn-outline-primary btn-sm mr-1">Dịch Dữ liệu DB</a>
            <a href="{{ route('admin.translation.monitor', ['locale' => $targetLocale]) }}" class="btn btn-primary btn-sm mr-1">Cron Job & Tiến độ DB</a>
            <a href="{{ route('admin.translation.languages') }}" class="btn btn-outline-primary btn-sm mr-1">Quản lý Ngôn ngữ</a>
            <a href="{{ route('admin.translation.glossary', ['locale' => $targetLocale]) }}" class="btn btn-outline-primary btn-sm">Từ điển thuật ngữ AI</a>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="card">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
                <form method="GET" class="form-inline">
                    <label class="mr-2 font-weight-bold">Ngôn ngữ:</label>
                    <select name="locale" class="form-control form-control-sm" onchange="this.form.submit()">
                        @foreach($languages as $lang)
                            @if($lang->code !== $defaultLocale)
                                <option value="{{ $lang->code }}" {{ $targetLocale === $lang->code ? 'selected' : '' }}>
                                    {{ strtoupper($lang->code) }} — {{ $lang->native_name }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </form>

                <div class="d-flex flex-wrap" style="gap: 8px;">
                    <form method="POST" action="{{ route('admin.translation.monitor.enqueue') }}">
                        @csrf
                        <input type="hidden" name="locale" value="{{ $targetLocale }}">
                        <button type="submit" class="btn btn-primary btn-sm">1. Quét & Đưa dữ liệu mới vào hàng đợi</button>
                    </form>
                    <form method="POST" action="{{ route('admin.translation.monitor.run') }}">
                        @csrf
                        <input type="hidden" name="locale" value="{{ $targetLocale }}">
                        <input type="hidden" name="limit" value="5">
                        <button type="submit" class="btn btn-success btn-sm">2. Chạy thử 5 job ngay</button>
                    </form>
                    <form method="POST" action="{{ route('admin.translation.monitor.retry') }}">
                        @csrf
                        <input type="hidden" name="locale" value="{{ $targetLocale }}">
                        <button type="submit" class="btn btn-warning btn-sm">Thử lại job lỗi ({{ $jobStats['failed'] }})</button>
                    </form>
                    <form method="POST" action="{{ route('admin.translation.monitor.migrate_policies') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-info btn-sm">Đồng bộ Policies EN cũ</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Thống kê hàng đợi --}}
        <div class="row">
            <div class="col-md-2 col-6"><div class="card"><div class="card-body py-3"><div class="small text-muted">Đang chờ (Pending)</div><h4 class="text-warning mb-0">{{ number_format($jobStats['pending']) }}</h4></div></div></div>
            <div class="col-md-2 col-6"><div class="card"><div class="card-body py-3"><div class="small text-muted">Đang chạy</div><h4 class="text-info mb-0">{{ number_format($jobStats['processing']) }}</h4></div></div></div>
            <div class="col-md-3 col-6"><div class="card"><div class="card-body py-3"><div class="small text-muted">Hoàn thành (Done)</div><h4 class="text-success mb-0">{{ number_format($jobStats['done']) }}</h4></div></div></div>
            <div class="col-md-2 col-6"><div class="card"><div class="card-body py-3"><div class="small text-muted">Lỗi (Failed)</div><h4 class="text-danger mb-0">{{ number_format($jobStats['failed']) }}</h4></div></div></div>
            <div class="col-md-3 col-12"><div class="card"><div class="card-body py-3"><div class="small text-muted">Tổng Token AI đã dùng</div><h4 class="mb-0">{{ number_format($jobStats['tokens']) }}</h4></div></div></div>
        </div>

        {{-- Chẩn đoán cấu hình & Cron Scheduler --}}
        @if(!empty($diagnostics))
            @if(!$diagnostics['has_api_key'])
                <div class="alert alert-danger">
                    <strong>Chưa nhận được GEMINI_API_KEY!</strong> Kiểm tra biến <code>GEMINI_API_KEY</code> trong <code>.env</code> và chạy lại
                    <code>php artisan config:clear &amp;&amp; php artisan config:cache</code> trên server.
                </div>
            @elseif(empty($diagnostics['heartbeat']) || empty($diagnostics['heartbeat']['is_alive']))
                <div class="alert alert-warning">
                    <strong>Chưa ghi nhận <code>php artisan schedule:run</code> chạy tự động trong 5 phút qua!</strong>
                    Hãy kiểm tra Crontab trên hosting (khai báo 1 dòng):
                    <code>* * * * * cd {{ base_path() }} &amp;&amp; php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</code>
                    (hoặc bấm nút <strong>"2. Chạy thử 5 job ngay"</strong> ở trên để test dịch &amp; ghi log).
                </div>
            @elseif(!$diagnostics['auto_translate'])
                <div class="alert alert-warning">
                    Ngôn ngữ <strong>{{ strtoupper($targetLocale) }}</strong> hiện đang tắt <code>auto_translate</code> nên cron sẽ bỏ qua.
                </div>
            @endif

            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                    <h6 class="mb-0">Chẩn đoán Cron Job &amp; Nhật ký chạy thực tế</h6>
                    <div class="d-flex align-items-center" style="gap: 6px;">
                        <a href="{{ route('admin.translation.monitor', ['locale' => $targetLocale]) }}" class="btn btn-outline-secondary btn-sm">Làm mới log</a>
                        <form method="POST" action="{{ route('admin.translation.monitor.clear_logs') }}" class="d-inline" onsubmit="return confirm('Xóa nội dung 2 file log cron hiện tại?');">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">Xóa log cron</button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-3 col-6 mb-2">
                            <div class="small text-muted">GEMINI_API_KEY</div>
                            @if($diagnostics['has_api_key'])
                                <span class="badge badge-success">Đã cấu hình</span>
                            @else
                                <span class="badge badge-danger">Thiếu / Rỗng</span>
                            @endif
                        </div>
                        <div class="col-md-3 col-6 mb-2">
                            <div class="small text-muted">Model Gemini</div>
                            <code>{{ $diagnostics['model'] }}</code>
                            @if($diagnostics['config_cached'])
                                <span class="badge badge-info ml-1">config:cache</span>
                            @endif
                        </div>
                        <div class="col-md-6 col-12 mb-2">
                            <div class="small text-muted">Nhịp Cron Scheduler (cron-heartbeat.json)</div>
                            @if(!empty($diagnostics['heartbeat']))
                                <span class="badge {{ $diagnostics['heartbeat']['is_alive'] ? 'badge-success' : 'badge-warning' }}">
                                    {{ $diagnostics['heartbeat']['is_alive'] ? 'Đang hoạt động' : 'Tạm ngưng (' . $diagnostics['heartbeat']['age_minutes'] . ' phút trước)' }}
                                </span>
                                <span class="small text-muted ml-1">
                                    Lần cuối: {{ $diagnostics['heartbeat']['last_tick_at'] }}
                                    (PHP {{ $diagnostics['heartbeat']['php_version'] ?? '?' }})
                                </span>
                            @else
                                <span class="badge badge-secondary">Chưa từng chạy schedule:run</span>
                            @endif
                        </div>
                    </div>

                    <ul class="nav nav-tabs" id="cronLogTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="tab-i18n-log" data-toggle="tab" href="#pane-i18n-log" role="tab">
                                i18n-cron.log ({{ $diagnostics['i18n_log']['size_kb'] }} KB)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-sched-log" data-toggle="tab" href="#pane-sched-log" role="tab">
                                cron-scheduler.log ({{ $diagnostics['scheduler_log']['size_kb'] }} KB)
                            </a>
                        </li>
                    </ul>
                    <div class="tab-content pt-2">
                        <div class="tab-pane fade show active" id="pane-i18n-log" role="tabpanel">
                            <div class="small text-muted mb-1">
                                File: <code>storage/logs/i18n-cron.log</code>
                                @if(!empty($diagnostics['i18n_log']['updated_at'])) — Cập nhật: {{ $diagnostics['i18n_log']['updated_at'] }} @endif
                            </div>
                            <pre style="background:#0f172a;color:#e2e8f0;max-height:320px;overflow:auto;font-size:12px;padding:12px;border-radius:6px;white-space:pre-wrap;margin:0;">{{ $diagnostics['i18n_log']['content'] !== '' ? $diagnostics['i18n_log']['content'] : 'Chưa có log dịch nào trong storage/logs/i18n-cron.log.' }}</pre>
                        </div>
                        <div class="tab-pane fade" id="pane-sched-log" role="tabpanel">
                            <div class="small text-muted mb-1">
                                File: <code>storage/logs/cron-scheduler.log</code>
                                @if(!empty($diagnostics['scheduler_log']['updated_at'])) — Cập nhật: {{ $diagnostics['scheduler_log']['updated_at'] }} @endif
                            </div>
                            <pre style="background:#0f172a;color:#e2e8f0;max-height:320px;overflow:auto;font-size:12px;padding:12px;border-radius:6px;white-space:pre-wrap;margin:0;">{{ $diagnostics['scheduler_log']['content'] !== '' ? $diagnostics['scheduler_log']['content'] : 'Chưa có output CLI nào trong storage/logs/cron-scheduler.log.' }}</pre>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Tiến độ dịch theo từng bảng DB --}}
        <div class="card">
            <div class="card-header"><h6 class="mb-0">Tiến độ đồng bộ dữ liệu theo từng bảng ({{ strtoupper($targetLocale) }})</h6></div>
            <div class="card-body table-responsive p-0">
                <table class="table table-bordered mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Bảng dữ liệu</th>
                            <th style="width: 15%;" class="text-right">Đã dịch / Tổng</th>
                            <th style="width: 35%;">Tiến độ</th>
                            <th style="width: 15%;" class="text-center">Quét riêng bảng này</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($coverage as $c)
                            @php
                                $pct = $c['total'] > 0 ? min(100, round(($c['done'] / $c['total']) * 100, 1)) : 100;
                            @endphp
                            <tr>
                                <td class="align-middle font-weight-bold">{{ $c['label'] }}</td>
                                <td class="align-middle text-right">{{ number_format($c['done']) }} / {{ number_format($c['total']) }}</td>
                                <td class="align-middle">
                                    <div class="progress" style="height: 18px;">
                                        <div class="progress-bar {{ $pct >= 100 ? 'bg-success' : 'bg-primary' }}" style="width: {{ $pct }}%;">{{ $pct }}%</div>
                                    </div>
                                </td>
                                <td class="align-middle text-center">
                                    <form method="POST" action="{{ route('admin.translation.monitor.enqueue') }}">
                                        @csrf
                                        <input type="hidden" name="locale" value="{{ $targetLocale }}">
                                        <input type="hidden" name="entity" value="{{ $c['entity'] }}">
                                        <button type="submit" class="btn btn-xs btn-outline-primary btn-sm">Quét ngay</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if($failedJobs->isNotEmpty())
        <div class="card">
            <div class="card-header bg-danger text-white"><h6 class="mb-0 text-white">Danh sách Job bị lỗi gần nhất (30 bản ghi)</h6></div>
            <div class="card-body table-responsive p-0">
                <table class="table table-sm table-bordered mb-0">
                    <thead><tr><th>ID</th><th>Bảng</th><th>Entity ID</th><th>Tier</th><th>Số lần thử</th><th>Chi tiết lỗi</th></tr></thead>
                    <tbody>
                        @foreach($failedJobs as $fj)
                        <tr>
                            <td>{{ $fj->id }}</td>
                            <td>{{ $fj->entity_type }}</td>
                            <td>{{ $fj->entity_id }}</td>
                            <td>Tier {{ $fj->tier }}</td>
                            <td>{{ $fj->attempts }}/{{ $fj->max_attempts }}</td>
                            <td class="text-danger small">{{ $fj->last_error }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
