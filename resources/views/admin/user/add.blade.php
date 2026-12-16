@extends('templates.admin.master')
@section('content')
    <!-- [ Main Content ] start -->
    <div class="pcoded-main-container">
        <div class="pcoded-content">
            <!-- [ breadcrumb ] start -->
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <div class="page-header-title">
                                <h5 class="m-b-10">Quản lý admin</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.user.index') }}">Quản lý admin</a></li>
                                <li class="breadcrumb-item">Thêm mới admin</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <!-- [ breadcrumb ] end -->
            <!-- [ Main Content ] start -->
            <div class="row">
                <!-- [ sample-page ] start -->
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header">

                            <div class="card-header-right">
                                <div class="btn-group card-option">
                                    <button type="button" class="btn dropdown-toggle btn-icon" data-toggle="dropdown"
                                        aria-haspopup="true" aria-expanded="false">
                                        <i class="feather icon-more-horizontal"></i>
                                    </button>
                                    <ul class="list-unstyled card-option dropdown-menu dropdown-menu-right">
                                        <li class="dropdown-item full-card"><a href="#!"><span><i
                                                        class="feather icon-maximize"></i>Full màn hình</span><span
                                                    style="display:none"><i class="feather icon-minimize"></i>
                                                    Thu nhỏ</span></a></li>
                                        <li class="dropdown-item minimize-card"><a href="#!"><span><i
                                                        class="feather icon-minus"></i> Thu gọn</span><span
                                                    style="display:none"><i class="feather icon-plus"></i>
                                                    Mở rộng</span></a></li>
                                        <li class="dropdown-item reload-card"><a href="#!"><i
                                                    class="feather icon-refresh-cw"></i> Tải lại</a></li>
                                        <!-- <li class="dropdown-item close-card"><a href="#!"><i
                                                    class="feather icon-trash"></i> remove</a></li> -->
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            @include('errors.msg')
                            <form action="{{ route('admin.user.add') }}" method="post" enctype="multipart/form-data">
                                @csrf
                                <div class="form-row">
                                    <div class="form-group col-md-12">
                                        <label class="text-primary" for="inputEmail4">Tên admin(*):</label>
                                        <input type="text" class="form-control" id="inputEmail4"
                                            placeholder="Tên admin" name="name" value="{{ old('name') }}">
                                        @if ($errors->has('name'))
                                            <span class="text-danger">{{ $errors->first('name') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label class="text-primary" for="email">Tên đăng nhập(*):</label>
                                        <input type="text" class="form-control" id="email"
                                            placeholder="Tên đăng nhập" name="email" value="{{ old('email') }}">
                                        @if ($errors->has('email'))
                                            <span class="text-danger">{{ $errors->first('email') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label class="text-primary" for="password">Mật khẩu(*):</label>
                                        <input type="password" class="form-control" id="password"
                                            placeholder="Mật khẩu" name="password" value="{{ old('password') }}">
                                        @if ($errors->has('password'))
                                            <span class="text-danger">{{ $errors->first('password') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label class="text-primary" for="password_confirmation">Nhập lại mật khẩu(*):</label>
                                        <input type="password" class="form-control" id="password_confirmation"
                                            placeholder="Nhập lại mật khẩu" name="password_confirmation" value="{{ old('password_confirmation') }}">
                                        @if ($errors->has('password_confirmation'))
                                            <span class="text-danger">{{ $errors->first('password_confirmation') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label class="text-primary" for="role">Vai trò(*):</label>
                                    <select class="form-control" id="role"
                                            style="width:100%" name="role">
                                            <option value="0">Super Admin (Toàn quyền + Kỹ thuật)</option>
                                            <option value="3">Admin (Vận hành / Non-Code)</option>
                                            <option value="1">Xem đơn hàng</option>
                                            <option value="2">Đăng bài / Sửa giá (theo hãng)</option>
                                    </select>
                                        @if ($errors->has('role'))
                                            <span class="text-danger">{{ $errors->first('role') }}</span>
                                        @endif
                                    </div>
                                    <div class="row d-none" id="row_brand">
                                        @foreach($brands as $brand)
                                        <div class="col-md-4">
                                            <div class="form-group ml-3">
                                                 <input type="checkbox" name="brand_id[]" value="{{ $brand->id }}" id="brand-{{ $brand->id }}" class="brand" />
                                            @if($brand->user)
                                             <label class="text-danger">{{ $brand->name }}({{ $brand->user->name }} đang quản lý)</label>
                                            @else
                                             <label>{{ $brand->name }}</label>
                                            @endif
                                            </div>
                                        </div>
                                        @endforeach
                                        <div class="form-group col-md-12">
                                        <label class="text-primary" for="password_confirmation">Loại tài khoản(*):</label>
                                        <select class="form-control" id="active"
                                                style="width:100%" name="active">
                                                <option value="0">Sửa giá    </option>
                                                <option value="1">Sửa nội dung</option>
                                        </select>
                                            @if ($errors->has('active'))
                                                <span class="text-danger">{{ $errors->first('active') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" class="btn  btn-primary">Đăng</button>
                            </form>

                        </div>

                        <!-- Edit Modal HTML -->

                    </div>

                </div>
                <!-- [ sample-page ] end -->
            </div>
            <!-- [ Main Content ] end -->
        </div>
    </div>
<script>
    $('#role').change(function(){ 
        var value = $(this).val();
        console.log(value);
        if(value == 2){
            $('.brand').prop('checked',false);
            $('#row_brand').removeClass('d-none');
        }else{
            $('#row_brand').addClass('d-none');
        }
    });
</script>
@endsection