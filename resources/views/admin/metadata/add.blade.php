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
                                <h5 class="m-b-10">Quản lý giá trị</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.metadata.index') }}">Quản lý giá trị</a></li>
                                <li class="breadcrumb-item">Thêm mới giá trị</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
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
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            @include('errors.msg')
                            <form action="{{ route('admin.metadata.store') }}" method="post" enctype="multipart/form-data">
                                @csrf
                                <div class="form-row">
                                    <div class="form-group col-md-12 fill">
                                        <label for="key">Đường dẫn(*):</label>
                                        <input type="text" class="form-control" id="key" placeholder="Đường dẫn cơ bản"
                                            name="key" value="{{ old('key') }}">
                                        @if ($errors->has('key'))
                                            <span class="text-danger">{{ $errors->first('key') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div clas="form-group col-md-12 fill" style="width:100%">
                                        <label for="value">Nội dung(*):</label>
                                        <textarea class="form-control" id="value" rows="7"
                                            name="value">{!! old('value') !!}</textarea>
                                        @if ($errors->has('value'))
                                            <span class="text-danger">{{ $errors->first('value') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <button type="submit" class="px-4 btn mt-3 btn-primary">Đăng</button>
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
