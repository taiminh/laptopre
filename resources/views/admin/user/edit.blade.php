@extends('templates.admin.master')
@section('content')
<style>
    .ue-page { font-size: 14.5px; color: #1e293b; }
    .ue-page .form-control {
        border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; font-size: 14.5px; min-height: 40px; padding: 8px 12px;
    }
    .ue-page .form-control:focus { border-color: #2563eb; background: #fff; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12); }
    .ue-page label { font-weight: 600; font-size: 14px; color: #1e293b; }
</style>

<div class="pcoded-main-container ue-page">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <ul class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.user.index') }}">Quản lý tài khoản</a></li>
                            <li class="breadcrumb-item">Sửa tài khoản #{{ $user->id }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                <div class="card" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                    <div class="card-header d-flex align-items-center justify-content-between" style="background: #fff; border-bottom: 1px solid #e2e8f0;">
                        <h4 class="mb-0 font-weight-bold text-dark">Chỉnh sửa tài khoản &amp; Phân quyền: {{ $user->name }}</h4>
                        <a href="{{ route('admin.user.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Quay lại
                        </a>
                    </div>
                    <div class="card-body">
                        @include('errors.msg')
                        <form action="{{ route('admin.user.edit', $user->id) }}" method="post">
                            @csrf
                            <input type="hidden" name="brand_sync" value="1">
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label>Họ tên (*):</label>
                                    <input type="text" class="form-control" name="name" value="{{ $user->name }}" placeholder="Tên hiển thị">
                                    @if ($errors->has('name'))
                                        <span class="text-danger">{{ $errors->first('name') }}</span>
                                    @endif
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Tên đăng nhập / Email:</label>
                                    <input type="text" class="form-control" value="{{ $user->email }}" disabled>
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Đổi mật khẩu mới (để trống nếu giữ nguyên):</label>
                                    <input type="password" class="form-control" name="password" placeholder="Nhập mật khẩu mới nếu cần đổi">
                                    @if ($errors->has('password'))
                                        <span class="text-danger">{{ $errors->first('password') }}</span>
                                    @endif
                                </div>
                                <div class="form-group col-md-3">
                                    <label>Vai trò (*):</label>
                                    <select class="form-control" id="ueRole" name="role" {{ (int) $user->id === (int) auth()->id() ? 'disabled' : '' }}>
                                        <option value="0" {{ (int) $user->role === 0 ? 'selected' : '' }}>Super Admin (Toàn quyền + Kỹ thuật)</option>
                                        <option value="3" {{ (int) $user->role === 3 ? 'selected' : '' }}>Admin (Vận hành / Non-Code)</option>
                                        <option value="1" {{ (int) $user->role === 1 ? 'selected' : '' }}>Bán hàng / Xem đơn</option>
                                        <option value="2" {{ (int) $user->role === 2 ? 'selected' : '' }}>Đăng bài / Sửa giá</option>
                                    </select>
                                    @if ((int) $user->id === (int) auth()->id())
                                        <input type="hidden" name="role" value="{{ $user->role }}">
                                        <small class="text-muted">Không thể tự đổi vai trò của chính mình.</small>
                                    @endif
                                </div>
                                <div class="form-group col-md-3" id="ueActiveWrap" style="{{ (int) $user->role === 2 ? '' : 'display:none;' }}">
                                    <label>Cấp quyền chi tiết (Role 2):</label>
                                    <select class="form-control" id="ueActive" name="active">
                                        <option value="0" {{ (int) $user->active === 0 ? 'selected' : '' }}>Nhân viên Sửa giá</option>
                                        <option value="1" {{ (int) $user->active === 1 ? 'selected' : '' }}>Biên tập / Sửa nội dung</option>
                                    </select>
                                </div>

                                <div class="form-group col-md-12 mt-2" id="ueBrandWrap" style="{{ (int) $user->role === 2 ? '' : 'display:none;' }}">
                                    <label class="d-block mb-2">Phạm vi Hãng / Danh mục được phép thao tác:</label>
                                    <div class="row p-3 bg-light border rounded mx-0">
                                        @php $userBrandIds = $user->brand->pluck('id')->all(); @endphp
                                        @foreach ($brands as $brand)
                                            @php $checked = in_array($brand->id, $userBrandIds); @endphp
                                            <div class="col-md-4 mb-2">
                                                <div class="custom-control custom-checkbox">
                                                    <input type="checkbox" class="custom-control-input"
                                                           name="brand_id[]" value="{{ $brand->id }}"
                                                           id="brand-{{ $brand->id }}" {{ $checked ? 'checked' : '' }}>
                                                    <label class="custom-control-label" for="brand-{{ $brand->id }}">
                                                        {{ $brand->name }}
                                                        @if ($brand->user && $brand->user->id !== $user->id)
                                                            <small class="text-danger">({{ $brand->user->name }} đang giữ)</small>
                                                        @endif
                                                    </label>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3 pt-3 border-top text-right">
                                <button type="submit" class="btn btn-success font-weight-bold" style="padding: 9px 24px;">
                                    <i class="fas fa-save mr-1"></i> Lưu thay đổi phân quyền
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(function() {
    $('#ueRole').on('change', function() {
        var isRole2 = $(this).val() === '2';
        $('#ueActiveWrap, #ueBrandWrap').toggle(isRole2);
    });
});
</script>
@endsection
