@extends('templates.admin.master')
@section('content')
<style>
    .th-prof-card {
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    .th-prof-card .form-control {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        min-height: 40px;
        padding: 8px 12px;
        font-size: 14px;
    }
    .th-prof-card .form-control:focus {
        border-color: #0159a0;
        box-shadow: 0 0 0 3px rgba(1, 89, 160, 0.12);
    }
    .th-prof-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12.5px;
        font-weight: 700;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }
</style>

<div class="pcoded-main-container">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <ul class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                            <li class="breadcrumb-item">Hồ sơ cá nhân &amp; Đổi mật khẩu</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-8 col-md-10">
                <div class="card th-prof-card">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="background: #fff; border-bottom: 1px solid #e2e8f0;">
                        <div>
                            <h4 class="mb-1 font-weight-bold text-dark">Thông tin tài khoản &amp; Đổi mật khẩu</h4>
                            <span class="th-prof-badge">{{ \App\Model\AdminActivityLog::roleLabelForUser($user) }}</span>
                        </div>
                        <a href="{{ route('admin.index.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="feather icon-arrow-left mr-1"></i> Về Dashboard
                        </a>
                    </div>

                    <div class="card-body">
                        @include('errors.msg')

                        <form action="{{ route('admin.index.profile.post') }}" method="POST" autocomplete="off">
                            @csrf
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label class="font-weight-bold">Tên đăng nhập:</label>
                                    <input type="text" class="form-control bg-light" value="{{ $user->email }}" disabled>
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="font-weight-bold">Vai trò hiện tại:</label>
                                    <input type="text" class="form-control bg-light" value="{{ \App\Model\AdminActivityLog::roleLabelForUser($user) }}" disabled>
                                </div>
                                <div class="form-group col-md-12">
                                    <label class="font-weight-bold" for="profName">Họ tên hiển thị <span class="text-danger">*</span>:</label>
                                    <input type="text" id="profName" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                                    @if ($errors->has('name'))
                                        <small class="text-danger">{{ $errors->first('name') }}</small>
                                    @endif
                                </div>
                            </div>

                            <hr class="my-3">
                            <h6 class="font-weight-bold text-dark mb-1">Đổi mật khẩu (để trống nếu không muốn đổi)</h6>
                            <p class="text-muted small mb-3">Nhập mật khẩu hiện tại để xác nhận trước khi đặt mật khẩu mới.</p>

                            <div class="form-row">
                                <div class="form-group col-md-12">
                                    <label class="font-weight-bold" for="profCurrentPw">Mật khẩu hiện tại:</label>
                                    <input type="password" id="profCurrentPw" name="current_password" class="form-control" placeholder="Nhập mật khẩu đang dùng" autocomplete="current-password">
                                    @if ($errors->has('current_password'))
                                        <small class="text-danger">{{ $errors->first('current_password') }}</small>
                                    @endif
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="font-weight-bold" for="profNewPw">Mật khẩu mới:</label>
                                    <input type="password" id="profNewPw" name="password" class="form-control" placeholder="Ít nhất 4 ký tự" autocomplete="new-password">
                                    @if ($errors->has('password'))
                                        <small class="text-danger">{{ $errors->first('password') }}</small>
                                    @endif
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="font-weight-bold" for="profConfirmPw">Nhập lại mật khẩu mới:</label>
                                    <input type="password" id="profConfirmPw" name="password_confirmation" class="form-control" placeholder="Nhập lại mật khẩu mới" autocomplete="new-password">
                                </div>
                            </div>

                            <div class="pt-3 border-top text-right">
                                <button type="submit" class="btn btn-primary font-weight-bold px-4">
                                    <i class="feather icon-save mr-1"></i> Lưu thay đổi / Đổi mật khẩu
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
