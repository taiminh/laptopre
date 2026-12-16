@extends('templates.admin.master')
@section('content')
<div class="pcoded-main-container">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="page-header-title"><h5 class="m-b-10">Từ điển Thuật ngữ (AI Glossary) — Chuẩn hóa bản dịch</h5></div>
            </div>
        </div>

        <div class="mb-3">
            <a href="{{ route('admin.translation.ui', ['locale' => $targetLocale]) }}" class="btn btn-outline-primary btn-sm mr-1">Câu chữ Blade (UI)</a>
            <a href="{{ route('admin.translation.content', ['locale' => $targetLocale]) }}" class="btn btn-outline-primary btn-sm mr-1">Dịch Dữ liệu DB</a>
            <a href="{{ route('admin.translation.monitor', ['locale' => $targetLocale]) }}" class="btn btn-outline-primary btn-sm mr-1">Cron Job & Tiến độ DB</a>
            <a href="{{ route('admin.translation.languages') }}" class="btn btn-outline-primary btn-sm mr-1">Quản lý Ngôn ngữ</a>
            <a href="{{ route('admin.translation.glossary', ['locale' => $targetLocale]) }}" class="btn btn-primary btn-sm">Từ điển thuật ngữ AI</a>
        </div>

        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Danh sách thuật ngữ ({{ strtoupper($targetLocale) }})</h6>
                        <form method="GET" class="form-inline">
                            <select name="locale" class="form-control form-control-sm" onchange="this.form.submit()">
                                @foreach($languages as $lang)
                                    @if(!$lang->is_default)
                                        <option value="{{ $lang->code }}" {{ $targetLocale === $lang->code ? 'selected' : '' }}>{{ strtoupper($lang->code) }} — {{ $lang->native_name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </form>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-bordered table-sm mb-0">
                            <thead class="thead-light">
                                <tr><th>Từ gốc (VI)</th><th>Dịch cố định thành</th><th>Loại</th><th></th></tr>
                            </thead>
                            <tbody>
                                @forelse($terms as $t)
                                <tr>
                                    <td><strong>{{ $t->source_term }}</strong></td>
                                    <td>{{ $t->target_term }}</td>
                                    <td>
                                        @if($t->do_not_translate)<span class="badge badge-dark">Giữ nguyên không dịch</span>
                                        @else<span class="badge badge-info">Thuật ngữ chuẩn</span>@endif
                                    </td>
                                    <td class="text-center">
                                        <form method="POST" action="{{ route('admin.translation.glossary.delete', $t->id) }}" onsubmit="return confirm('Xóa thuật ngữ này?');">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-danger btn-sm">Xóa</button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Chưa có thuật ngữ nào.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header"><h6 class="mb-0">Thêm quy tắc cho AI</h6></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.translation.glossary.store') }}">
                            @csrf
                            <input type="hidden" name="locale" value="{{ $targetLocale }}">
                            <div class="form-group">
                                <label>Từ/Cụm từ gốc Tiếng Việt</label>
                                <input type="text" name="source_term" class="form-control" placeholder="VD: Trả góp 0%" required>
                            </div>
                            <div class="form-group">
                                <label>Cụm từ đích ({{ strtoupper($targetLocale) }})</label>
                                <input type="text" name="target_term" class="form-control" placeholder="VD: 0% Installment" required>
                            </div>
                            <div class="form-check mb-3">
                                <input type="checkbox" name="do_not_translate" value="1" class="form-check-input" id="dntCheck">
                                <label class="form-check-label" for="dntCheck">Giữ nguyên không dịch (Tên thương hiệu / Dòng máy)</label>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Lưu quy tắc</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
