@extends('templates.admin.master')
@section('content')
<div class="pcoded-main-container">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <div class="page-header-title">
                            <h5 class="m-b-10">Quản lý Đa Ngôn Ngữ — Câu chữ Giao diện (View Blade)</h5>
                        </div>
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.translation.ui') }}">Đa ngôn ngữ (i18n)</a></li>
                            <li class="breadcrumb-item">Câu chữ ngoài Blade</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        {{-- Thanh điều hướng nhanh giữa 4 mục i18n --}}
        <div class="mb-3">
            <a href="{{ route('admin.translation.ui', ['locale' => $targetLocale]) }}" class="btn btn-primary btn-sm mr-1">
                <i class="feather icon-type"></i> Câu chữ Blade (UI)
            </a>
            <a href="{{ route('admin.translation.content', ['locale' => $targetLocale]) }}" class="btn btn-outline-primary btn-sm mr-1">
                <i class="feather icon-server"></i> Dịch Dữ liệu DB
            </a>
            <a href="{{ route('admin.translation.monitor', ['locale' => $targetLocale]) }}" class="btn btn-outline-primary btn-sm mr-1">
                <i class="feather icon-activity"></i> Cron Job & Tiến độ DB
            </a>
            <a href="{{ route('admin.translation.languages') }}" class="btn btn-outline-primary btn-sm mr-1">
                <i class="feather icon-globe"></i> Quản lý Ngôn ngữ
            </a>
            <a href="{{ route('admin.translation.glossary', ['locale' => $targetLocale]) }}" class="btn btn-outline-primary btn-sm">
                <i class="feather icon-book"></i> Từ điển thuật ngữ AI
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="close" data-dismiss="alert">&times;</button></div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="close" data-dismiss="alert">&times;</button></div>
        @endif

        {{-- Thống kê nhanh --}}
        <div class="row">
            <div class="col-md-3 col-6">
                <div class="card"><div class="card-body py-3">
                    <div class="text-muted small">Tổng khóa câu chữ</div>
                    <h4 class="mb-0">{{ $stats['total'] }}</h4>
                </div></div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card"><div class="card-body py-3">
                    <div class="text-muted small">Đã dịch ({{ strtoupper($targetLocale) }})</div>
                    <h4 class="mb-0 text-success">{{ $stats['translated'] }}</h4>
                </div></div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card"><div class="card-body py-3">
                    <div class="text-muted small">Chưa dịch</div>
                    <h4 class="mb-0 text-danger">{{ $stats['missing'] }}</h4>
                </div></div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card"><div class="card-body py-3">
                    <div class="text-muted small">Đã duyệt tay (Khóa)</div>
                    <h4 class="mb-0 text-info">{{ $stats['locked'] }}</h4>
                </div></div>
            </div>
        </div>

        {{-- Bộ công cụ & Lọc --}}
        <div class="card">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.translation.ui') }}" class="form-row align-items-end">
                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold">Ngôn ngữ đích</label>
                        <select name="locale" class="form-control form-control-sm" onchange="this.form.submit()">
                            @foreach($languages as $lang)
                                @if($lang->code !== $defaultLocale)
                                    <option value="{{ $lang->code }}" {{ $targetLocale === $lang->code ? 'selected' : '' }}>
                                        {{ strtoupper($lang->code) }} — {{ $lang->native_name }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold">Nhóm trang (File)</label>
                        <select name="group" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">-- Tất cả nhóm --</option>
                            @foreach($groups as $g)
                                <option value="{{ $g }}" {{ $groupFilter === $g ? 'selected' : '' }}>{{ $g }}.php</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold">Trạng thái</label>
                        <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">Tất cả</option>
                            <option value="missing" {{ $statusFilter === 'missing' ? 'selected' : '' }}>Chưa dịch</option>
                            <option value="translated" {{ $statusFilter === 'translated' ? 'selected' : '' }}>Đã dịch</option>
                            <option value="ai" {{ $statusFilter === 'ai' ? 'selected' : '' }}>AI dịch</option>
                            <option value="locked" {{ $statusFilter === 'locked' ? 'selected' : '' }}>Đã sửa tay</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="small font-weight-bold">Tìm theo câu chữ (VI / {{ strtoupper($targetLocale) }} / Key)</label>
                        <input type="text" name="keyword" value="{{ $keyword }}" class="form-control form-control-sm" placeholder="Nhập từ khóa đang thấy trên web...">
                    </div>
                    <div class="col-md-2 mb-2">
                        <button type="submit" class="btn btn-primary btn-sm btn-block"><i class="feather icon-search"></i> Lọc</button>
                    </div>
                </form>

                <hr class="my-3">

                <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <button type="button" class="btn btn-success btn-sm" id="btn-ai-translate-ui">
                        <i class="feather icon-cpu"></i> AI Dịch câu chưa dịch ({{ strtoupper($targetLocale) }})
                    </button>
                    <form method="POST" action="{{ route('admin.translation.ui.scan') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-info btn-sm"><i class="feather icon-refresh-cw"></i> Quét key mới từ Blade</button>
                    </form>
                    <form method="POST" action="{{ route('admin.translation.ui.compile') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-warning btn-sm"><i class="feather icon-zap"></i> Xuất bản ra file PHP (OPcache)</button>
                    </form>
                    <a href="{{ route('admin.translation.ui.export', ['locale' => $targetLocale]) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="feather icon-download"></i> Xuất Excel
                    </a>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle="modal" data-target="#importExcelModal">
                        <i class="feather icon-upload"></i> Nhập Excel
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm ml-auto" data-toggle="modal" data-target="#addKeyModal">
                        <i class="feather icon-plus"></i> Thêm câu chữ mới
                    </button>
                </div>
            </div>
        </div>

        {{-- Bảng chỉnh sửa Inline --}}
        <div class="card">
            <div class="card-body table-responsive p-0">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th style="width: 18%;">Nhóm / Key</th>
                            <th style="width: 34%;">Tiếng Việt (Gốc)</th>
                            <th style="width: 36%;">Bản dịch ({{ strtoupper($targetLocale) }}) — Sửa trực tiếp</th>
                            <th style="width: 12%;" class="text-center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                        <tr class="ui-trans-row" data-group="{{ $item->group }}" data-key="{{ $item->key }}">
                            <td class="align-middle">
                                <span class="badge badge-secondary">{{ $item->group }}</span>
                                <div class="small text-monospace mt-1">{{ $item->key }}</div>
                                @if($item->is_locked)
                                    <span class="badge badge-info mt-1">Đã duyệt tay</span>
                                @elseif($item->is_ai_generated)
                                    <span class="badge badge-warning mt-1">AI dịch</span>
                                @elseif(!$item->is_translated)
                                    <span class="badge badge-danger mt-1">Chưa dịch</span>
                                @endif
                            </td>
                            <td class="align-middle">
                                <input type="text" class="form-control form-control-sm vi-input" value="{{ $item->vi_value }}">
                            </td>
                            <td class="align-middle">
                                <input type="text" class="form-control form-control-sm target-input {{ !$item->is_translated ? 'border-danger' : '' }}" value="{{ $item->target_value }}" placeholder="Nhập bản dịch {{ strtoupper($targetLocale) }}...">
                            </td>
                            <td class="align-middle text-center">
                                <button type="button" class="btn btn-sm btn-primary btn-save-row">
                                    <i class="feather icon-save"></i> Lưu
                                </button>
                                <div class="save-status small mt-1"></div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">Không có dữ liệu phù hợp bộ lọc.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal Thêm Key Mới --}}
<div class="modal fade" id="addKeyModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.translation.ui.store') }}" class="modal-content">
            @csrf
            <input type="hidden" name="target_locale" value="{{ $targetLocale }}">
            <div class="modal-header">
                <h5 class="modal-title">Thêm khóa câu chữ mới</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Nhóm (tên file lang, VD: common, header, product, cart)</label>
                    <input type="text" name="group" class="form-control" value="{{ $groupFilter ?: 'common' }}" required>
                </div>
                <div class="form-group">
                    <label>Key (không dấu, gạch dưới, VD: buy_now)</label>
                    <input type="text" name="key" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Nội dung Tiếng Việt</label>
                    <input type="text" name="vi_value" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Bản dịch ({{ strtoupper($targetLocale) }})</label>
                    <input type="text" name="target_value" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
                <button type="submit" class="btn btn-primary">Lưu & Xuất bản</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Nhập Excel --}}
<div class="modal fade" id="importExcelModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.translation.ui.import') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <input type="hidden" name="locale" value="{{ $targetLocale }}">
            <div class="modal-header">
                <h5 class="modal-title">Nhập bản dịch UI từ Excel ({{ strtoupper($targetLocale) }})</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Hãy tải file mẫu bằng nút <strong>Xuất Excel</strong>, sửa cột D rồi tải lên lại tại đây. Hệ thống sẽ tự lưu và xuất bản ngay.</p>
                <input type="file" name="excel_file" class="form-control-file" accept=".xlsx,.xls,.csv" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
                <button type="submit" class="btn btn-success">Nhập & Xuất bản</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var csrf = '{{ csrf_token() }}';
    var targetLocale = '{{ $targetLocale }}';

    $(document).on('click', '.btn-save-row', function() {
        var $row = $(this).closest('tr');
        var $btn = $(this);
        var $status = $row.find('.save-status');
        $btn.prop('disabled', true);
        $status.html('<span class="text-muted">Đang lưu...</span>');

        $.ajax({
            url: '{{ route("admin.translation.ui.save") }}',
            type: 'POST',
            data: {
                _token: csrf,
                group: $row.data('group'),
                key: $row.data('key'),
                locale: targetLocale,
                vi_value: $row.find('.vi-input').val(),
                value: $row.find('.target-input').val(),
                is_locked: 1
            },
            success: function(res) {
                $row.find('.target-input').removeClass('border-danger').addClass('border-success');
                $status.html('<span class="text-success font-weight-bold">Đã lưu!</span>');
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Lỗi lưu!';
                $status.html('<span class="text-danger">' + msg + '</span>');
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });

    $('#btn-ai-translate-ui').on('click', function() {
        var $btn = $(this);
        var orig = $btn.html();
        $btn.prop('disabled', true).html('Đang gọi AI dịch...');
        $.ajax({
            url: '{{ route("admin.translation.ui.ai") }}',
            type: 'POST',
            data: { _token: csrf, locale: targetLocale, group: '{{ $groupFilter }}' },
            success: function(res) {
                alert(res.message || 'Hoàn tất!');
                window.location.reload();
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Lỗi kết nối AI!');
                $btn.prop('disabled', false).html(orig);
            }
        });
    });
});
</script>
@endsection
