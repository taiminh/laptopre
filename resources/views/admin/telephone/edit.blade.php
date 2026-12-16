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
                                <h5 class="m-b-10">Quản lý số điện thoại</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.telephone.index') }}">Quản lý số điện thoại</a></li>
                                <li class="breadcrumb-item">Sửa số điện thoại</li>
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
                            <form action="{{ route('admin.telephone.update', $telephone->id) }}" method="post" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')
                                <div class="form-row">
                                    <div class="form-group col-md-6 fill">
                                        <label for="inputEmail4">Số điện thoại(*):</label>
                                        <input type="text" class="form-control" id="inputEmail4"
                                            placeholder="Tên số điện thoại" name="phone" value="{{ $telephone->phone }}">
                                        @if ($errors->has('phone'))
                                            <span class="text-danger">{{ $errors->first('phone') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-6 fill">
                                        <label for="inputEmail4">Tên người sử dụng nếu có:</label>
                                        <input type="text" class="form-control" id="inputEmail4"
                                            placeholder="Tên người sử dụng" name="name" value="{{ $telephone->name }}">
                                    </div>
                                    <div class="form-group col-md-6 fill">
                                        <label for="inputEmail4">Số điện thoại zalo nếu có:</label>
                                        <input type="text" class="form-control" id="inputEmail4"
                                            placeholder="Nhập zalo" name="zalo" value="{{ $telephone->zalo }}">
                                    </div>
                                    <div class="form-group col-md-6 fill">
                                        <label for="inputEmail4">Link facebook nếu có:</label>
                                        <input type="text" class="form-control" id="inputEmail4"
                                            placeholder="Nhập link facebook" name="facebook" value="{{ $telephone->facebook }}">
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
@endsection