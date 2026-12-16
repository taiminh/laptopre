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
                                <h5 class="m-b-10">Quản lý chi nhánh</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.branch.index') }}">Quản lý chi nhánh / Cập nhật chi nhánh</a></li>
                                <li class="breadcrumb-item">Cập nhật chi nhánh</li>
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
                            <form action="{{ route('admin.branch.update', $branch->id) }}" method="post"
                                enctype="multipart/form-data">
                                @csrf
                                @method('PUT')
                                <div class="form-row">
                                    <div class="form-group col-md-12 fill">
                                        <label for="name">Tên chi nhánh(*):</label>
                                        <input type="text" class="form-control" id="name" placeholder="Tên chi nhánh"
                                            name="name" value="{{ $branch->name }}">
                                        @if ($errors->has('name'))
                                            <span class="text-danger">{{ $errors->first('name') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="form-row d-none">
                                    <div class="form-group col-md-12 fill">
                                        <label for="icon">Icon</label>
                                        <input type="text" class="form-control" id="icon" placeholder="Icon" name="icon"
                                            value="{{ $branch->icon }}">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div clas="form-group col-md-12 fill" style="width:100%">
                                        <label for="content">Nội dung(*):</label>
                                        <textarea class="form-control" id="editor0" rows="3"
                                            name="content">{!! $branch->content !!}</textarea>
                                        @if ($errors->has('content'))
                                            <span class="text-danger">{{ $errors->first('content') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-12 fill">
                                        <label for="map">Bản đồ</label>
                                        <input type="text" class="form-control" id="map" placeholder="Bản đồ chi nhánh"
                                            name="map" value="{{ $branch->map }}">
                                        @if ($errors->has('map'))
                                            <span class="text-danger">{{ $errors->first('map') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-12 fill">
                                        <label for="address">Địa chỉ</label>
                                        <input type="text" class="form-control" id="address" placeholder="Địa chỉ chi nhánh"
                                            name="address" value="{{ $branch->address }}">
                                        @if ($errors->has('address'))
                                            <span class="text-danger">{{ $errors->first('address') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-12 fill">
                                        <label for="activity">Giờ hoạt động</label>
                                        <input type="text" class="form-control" id="activity"
                                            placeholder="Vd: 7 giờ 30 phút - 20 giờ 30 phút (kể cả CN và ngày lễ)"
                                            name="activity" value="{{ $branch->activity }}">
                                        @if ($errors->has('activity'))
                                            <span class="text-danger">{{ $errors->first('activity') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-12 fill">
                                        <label for="telesale">Điện thoại tư vấn</label>
                                        <input type="text" class="form-control" id="telesale"
                                            placeholder="Vd: (0236) 3663.888 - 096 888 6363" name="telesale"
                                            value="{{ $branch->telesale }}">
                                        @if ($errors->has('telesale'))
                                            <span class="text-danger">{{ $errors->first('telesale') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-12 fill">
                                        <label for="image">Hình đại diện</label>
                                        <input type="file" accept="image/*" class="form-control" id="image" name="image"
                                            data-std-w="800" data-std-h="500" data-std-label="Ảnh cửa hàng / chi nhánh">
                                        <img src="/upload/{{ $branch->image }}" alt="" width="100">
                                        @if ($errors->has('image'))
                                            <span class="text-danger">{{ $errors->first('image') }}</span>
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
    <script src="/templates/admin/ckeditor/ckeditor.js"></script>
    <script type="text/javascript">
    CKEDITOR.replace( 'editor0',
    {
        filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
        filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token=',
        filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
        filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token='
    });
    </script>
@endsection
