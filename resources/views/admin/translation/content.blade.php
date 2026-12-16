@extends('templates.admin.master')
@section('content')
<div class="pcoded-main-container">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <div class="page-header-title">
                            <h5 class="m-b-10">Biên tập Bản dịch Dữ liệu Database (Sản phẩm / Danh mục / Tin tức / Cấu hình)</h5>
                        </div>
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.translation.ui') }}">Đa ngôn ngữ (i18n)</a></li>
                            <li class="breadcrumb-item">Dịch dữ liệu DB</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        {{-- Thanh điều hướng nhanh 5 mục i18n --}}
        <div class="mb-3">
            <a href="{{ route('admin.translation.ui', ['locale' => $targetLocale]) }}" class="btn btn-outline-primary btn-sm mr-1">
                <i class="feather icon-type"></i> Câu chữ Blade (UI)
            </a>
            <a href="{{ route('admin.translation.content', ['locale' => $targetLocale]) }}" class="btn btn-primary btn-sm mr-1">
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

        {{-- Bộ lọc --}}
        <div class="card mb-3">
            <div class="card-body py-3">
                <form method="GET" action="{{ route('admin.translation.content') }}" class="form-row align-items-end">
                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">Ngôn ngữ đích</label>
                        <select name="locale" class="form-control form-control-sm" onchange="this.form.submit()">
                            @foreach($languages as $lang)
                                @if(!$lang->is_default)
                                    <option value="{{ $lang->code }}" {{ $targetLocale === $lang->code ? 'selected' : '' }}>
                                        {{ $lang->name }} ({{ strtoupper($lang->code) }})
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="small font-weight-bold mb-1">Bảng dữ liệu</label>
                        <select name="entity" class="form-control form-control-sm" onchange="this.form.submit()">
                            @foreach($entities as $ek => $ecfg)
                                <option value="{{ $ek }}" {{ $entity === $ek ? 'selected' : '' }}>{{ $ecfg['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">Trạng thái dịch</label>
                        <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Tất cả</option>
                            <option value="untranslated" {{ $status === 'untranslated' ? 'selected' : '' }}>Chưa dịch</option>
                            <option value="translated" {{ $status === 'translated' ? 'selected' : '' }}>Đã dịch</option>
                            <option value="locked" {{ $status === 'locked' ? 'selected' : '' }}>Admin đã khóa</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="small font-weight-bold mb-1">Tìm theo ID, Tên hoặc Slug</label>
                        <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Nhập ID hoặc từ khóa...">
                    </div>
                    <div class="col-md-2 mb-2">
                        <button type="submit" class="btn btn-primary btn-sm btn-block"><i class="feather icon-search"></i> Tìm kiếm</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Danh sách bản ghi chỉnh sửa trực tiếp --}}
        <div class="card">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0">{{ $cfg['label'] }} — Ngôn ngữ đích: <span class="badge badge-primary">{{ strtoupper($targetLocale) }}</span></h6>
                <small class="text-muted">Bản ghi khi bấm <b>Lưu</b> sẽ tự đánh dấu <b>Khóa (is_locked=1)</b> để Cron Job AI không ghi đè chỉnh sửa tay của bạn.</small>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 70px;">ID</th>
                                <th style="width: 38%;">Nội dung gốc (VI)</th>
                                <th style="width: 42%;">Bản dịch ({{ strtoupper($targetLocale) }})</th>
                                <th style="width: 150px;" class="text-center">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $row)
                            <tr data-entity-id="{{ $row->src_id }}">
                                <td class="align-middle text-center">
                                    <strong>#{{ $row->src_id }}</strong><br>
                                    @if($row->is_locked)
                                        <span class="badge badge-info mt-1" title="Cron Job sẽ không ghi đè"><i class="feather icon-lock"></i> Khóa</span>
                                    @elseif($row->tr_id)
                                        <span class="badge badge-success mt-1">Đã dịch</span>
                                    @else
                                        <span class="badge badge-secondary mt-1">Chưa dịch</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    @foreach($cfg['fields'] as $fk => $flabel)
                                        <div class="mb-2">
                                            <div class="small font-weight-bold text-muted">{{ $flabel }}:</div>
                                            <div class="small text-dark" style="word-break: break-word;">{{ $row->{'src_' . $fk} ?: '—' }}</div>
                                        </div>
                                    @endforeach
                                </td>
                                <td class="align-middle">
                                    @foreach($cfg['fields'] as $fk => $flabel)
                                        <div class="mb-2">
                                            <label class="small font-weight-bold text-primary mb-1">{{ $flabel }} ({{ strtoupper($targetLocale) }})</label>
                                            <textarea class="form-control form-control-sm tr-field" data-field="{{ $fk }}" rows="2" placeholder="Nhập bản dịch {{ strtoupper($targetLocale) }}...">{{ $row->{'tr_' . $fk} }}</textarea>
                                        </div>
                                    @endforeach
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input tr-lock" id="lock-{{ $row->src_id }}" {{ ($row->is_locked || !$row->tr_id) ? 'checked' : '' }}>
                                        <label class="custom-control-label small text-muted" for="lock-{{ $row->src_id }}">Khóa bản dịch (không cho AI ghi đè)</label>
                                    </div>
                                </td>
                                <td class="align-middle text-center">
                                    <button type="button" class="btn btn-success btn-sm btn-block mb-2 btn-save-content">
                                        <i class="feather icon-save"></i> Lưu ngay
                                    </button>
                                    <button type="button" class="btn btn-outline-info btn-sm btn-block btn-ai-content">
                                        <i class="feather icon-cpu"></i> Gợi ý AI
                                    </button>
                                    <div class="save-status small mt-1"></div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">Không tìm thấy bản ghi nào phù hợp.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($rows->hasPages())
            <div class="card-footer">
                {{ $rows->links() }}
            </div>
            @endif
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrf = '{{ csrf_token() }}';
    const entity = @json($entity);
    const locale = @json($targetLocale);

    document.querySelectorAll('.btn-save-content').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const tr = this.closest('tr');
            const entityId = tr.getAttribute('data-entity-id');
            const statusEl = tr.querySelector('.save-status');
            const fields = {};
            tr.querySelectorAll('.tr-field').forEach(function(inp) {
                fields[inp.getAttribute('data-field')] = inp.value;
            });
            const isLocked = tr.querySelector('.tr-lock').checked ? 1 : 0;

            btn.disabled = true;
            statusEl.innerHTML = '<span class="text-muted">Đang lưu...</span>';

            fetch('{{ route("admin.translation.content.save") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ entity, locale, entity_id: entityId, fields, is_locked: isLocked })
            })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false;
                if (data.ok) {
                    statusEl.innerHTML = '<span class="text-success font-weight-bold"><i class="feather icon-check"></i> Đã lưu</span>';
                } else {
                    statusEl.innerHTML = '<span class="text-danger">' + (data.message || 'Lỗi') + '</span>';
                }
            })
            .catch(() => {
                btn.disabled = false;
                statusEl.innerHTML = '<span class="text-danger">Lỗi kết nối</span>';
            });
        });
    });

    document.querySelectorAll('.btn-ai-content').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const tr = this.closest('tr');
            const entityId = tr.getAttribute('data-entity-id');
            const statusEl = tr.querySelector('.save-status');

            btn.disabled = true;
            statusEl.innerHTML = '<span class="text-info">Đang gọi AI...</span>';

            fetch('{{ route("admin.translation.content.ai") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ entity, locale, entity_id: entityId })
            })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false;
                if (data.ok && data.fields) {
                    Object.keys(data.fields).forEach(function(fk) {
                        const inp = tr.querySelector('.tr-field[data-field="' + fk + '"]');
                        if (inp) inp.value = data.fields[fk];
                    });
                    statusEl.innerHTML = '<span class="text-primary">AI đã điền, bấm Lưu để chốt!</span>';
                } else {
                    statusEl.innerHTML = '<span class="text-danger">' + (data.message || 'Chưa cấu hình AI API Key') + '</span>';
                }
            })
            .catch(() => {
                btn.disabled = false;
                statusEl.innerHTML = '<span class="text-danger">Lỗi gọi AI</span>';
            });
        });
    });
});
</script>
@stop
