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
                                <h5 class="m-b-10">Quản lý tin tức</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.product.edit', $color->product->id) }}">Quay lại sản phẩm</a></li>
                                <li class="breadcrumb-item">Thêm cấu hình</li>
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
                            <form action="{{ route('admin.config.add', $color->id) }}" method="post" enctype="multipart/form-data">
                                @csrf
                                <div class="form-row">
                                    <div class="form-group col-md-12">
                                        <label for="inputEmail4">Tên cấu hình(*):</label>
                                        <input type="text" class="form-control" id="inputEmail4"
                                            placeholder="Tiêu đề" name="name" value="{{ old('name') }}">
                                        @if ($errors->has('name'))
                                            <span class="text-danger">{{ $errors->first('name') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label for="inputEmail5">Giá gốc:</label>
                                        <input type="number" class="form-control" id="inputEmail5"
                                            placeholder="Giá gốc" name="price" value="{{ old('price') }}">
                                        @if ($errors->has('price'))
                                            <span class="text-danger">{{ $errors->first('price') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label for="inputEmail6">Giá khuyến mãi:</label>
                                        <input type="number" class="form-control" id="inputEmail6"
                                            placeholder="Giá khuyến mãi" name="price_promotion" value="{{ old('price_promotion') }}">
                                        @if ($errors->has('price_promotion'))
                                            <span class="text-danger">{{ $errors->first('price_promotion') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label for="inputEmail6">Giá mua online:</label>
                                        <input type="number" class="form-control" id="inputEmail6"
                                            placeholder="Giá khuyến mãi" name="price_online" value="{{ old('price_online') }}">
                                        @if ($errors->has('price_online'))
                                            <span class="text-danger">{{ $errors->first('price_online') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label for="masanpham">Mã sản phẩm:</label>
                                        <input type="text" class="form-control" id="masanpham"
                                            placeholder="Mã sản phẩm" name="masanpham" value="{{ old('masanpham') }}">
                                        @if ($errors->has('masanpham'))
                                            <span class="text-danger">{{ $errors->first('masanpham') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label for="inputHeader">Mô tả chi tiết:</label>
                                        <textarea class="form-control" id="editor2" placeholder="Nhập mô tả" name="description">{{ old('description') }}</textarea>
                                        @if ($errors->has('description'))
                                            <span class="text-danger">{{ $errors->first('description') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label for="inputHeader">Chọn màu:</label>
                                        @foreach($color->product->color as $colors)
                                            @if($colors->id == $color->id)
                                            <div class="form-group">
                                                <input type="checkbox" name="color[]" checked value="{{$colors->id}}">
                                                <div style="width:20px;height:20px;background:{{$colors->code}}" class="d-inline-block"></div>
                                            </div>
                                            @else
                                            <div class="form-group">
                                                <input type="checkbox" name="color[]" value="{{$colors->id}}">
                                                <div style="width:20px;height:20px;background:{{$colors->code}}" class="d-inline-block"></div>
                                            </div>
                                            @endif
                                        @endforeach
                                        @if ($errors->has('color'))
                                            <span class="text-danger">{{ $errors->first('color') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-success">Thêm</button>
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
CKEDITOR.replace('editor2', {
    filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
    filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token=',
    filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
    filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token='
});
</script>
@endsection