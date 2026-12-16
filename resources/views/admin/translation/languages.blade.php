@extends('templates.admin.master')
@section('content')
<div class="pcoded-main-container">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="page-header-title"><h5 class="m-b-10">Quản lý Ngôn ngữ Hệ thống (Mở rộng tương lai)</h5></div>
            </div>
        </div>

        <div class="mb-3">
            <a href="{{ route('admin.translation.ui') }}" class="btn btn-outline-primary btn-sm mr-1">Câu chữ Blade (UI)</a>
            <a href="{{ route('admin.translation.content') }}" class="btn btn-outline-primary btn-sm mr-1">Dịch Dữ liệu DB</a>
            <a href="{{ route('admin.translation.monitor') }}" class="btn btn-outline-primary btn-sm mr-1">Cron Job & Tiến độ DB</a>
            <a href="{{ route('admin.translation.languages') }}" class="btn btn-primary btn-sm mr-1">Quản lý Ngôn ngữ</a>
            <a href="{{ route('admin.translation.glossary') }}" class="btn btn-outline-primary btn-sm">Từ điển thuật ngữ AI</a>
        </div>

        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header"><h6 class="mb-0">Danh sách ngôn ngữ hiện có</h6></div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-bordered mb-0">
                            <thead class="thead-light">
                                <tr><th>Mã</th><th>Tên</th><th>Hiển thị</th><th>hreflang</th><th>Trạng thái</th><th>Thao tác</th></tr>
                            </thead>
                            <tbody>
                                @foreach($languages as $lang)
                                <tr>
                                    <td><strong>{{ $lang->code }}</strong> @if($lang->is_default)<span class="badge badge-info">Mặc định</span>@endif</td>
                                    <td>{{ $lang->name }}</td>
                                    <td>{{ $lang->native_name }}</td>
                                    <td><code>{{ $lang->hreflang }}</code></td>
                                    <td>
                                        @if($lang->is_active)<span class="badge badge-success">Đang bật</span>
                                        @else<span class="badge badge-secondary">Đang tắt (Nháp)</span>@endif
                                    </td>
                                    <td>
                                        @if(!$lang->is_default)
                                            <form method="POST" action="{{ route('admin.translation.languages.toggle', $lang->id) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm {{ $lang->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                                    {{ $lang->is_active ? 'Tắt hiển thị' : 'Bật công khai' }}
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header"><h6 class="mb-0">Thêm ngôn ngữ mới (VD: Nhật, Hàn, Trung)</h6></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.translation.languages.store') }}">
                            @csrf
                            <div class="form-group">
                                <label>Mã ISO (VD: ja, ko, zh, fr)</label>
                                <input type="text" name="code" class="form-control" placeholder="ja" required>
                            </div>
                            <div class="form-group">
                                <label>Tên tiếng Anh</label>
                                <input type="text" name="name" class="form-control" placeholder="Japanese" required>
                            </div>
                            <div class="form-group">
                                <label>Tên bản địa (hiện trên menu chọn cờ)</label>
                                <input type="text" name="native_name" class="form-control" placeholder="日本語" required>
                            </div>
                            <div class="form-group">
                                <label>Thẻ SEO hreflang</label>
                                <input type="text" name="hreflang" class="form-control" placeholder="ja-JP">
                            </div>
                            <div class="form-check mb-2">
                                <input type="checkbox" name="auto_translate" value="1" class="form-check-input" id="autoTrans" checked>
                                <label class="form-check-label" for="autoTrans">Cho phép Cron Job tự dịch DB</label>
                            </div>
                            <div class="form-check mb-3">
                                <input type="checkbox" name="is_active" value="1" class="form-check-input" id="isAct">
                                <label class="form-check-label" for="isAct">Bật hiển thị công khai ngay (nên tắt tới khi dịch xong)</label>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Thêm ngôn ngữ mới</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
