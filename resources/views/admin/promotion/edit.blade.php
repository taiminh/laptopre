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
                                <h5 class="m-b-10">Quản lý khuyến mãi</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.promotion.index') }}"></a>Quản lý khuyến mãi</a></li>
                                <li class="breadcrumb-item">Sửa khuyến mãi</li>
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
                            <form action="{{ route('admin.promotion.edit', $promotion->id) }}" method="post" enctype="multipart/form-data">
                                @csrf
                                <div class="form-row">
                                    <div class="form-group col-md-6 fill">
                                        <label for="inputEmail4">Tên quà tặng(*):</label>
                                        <input type="text" class="form-control" id="inputEmail4"
                                            placeholder="Tên khuyến mãi" name="name" value="{{ $promotion->name }}">
                                        @if ($errors->has('name'))
                                            <span class="text-danger">{{ $errors->first('name') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-6 fill">
                                        <label for="inputGroupFile04">Chọn icon:</label>
                                        <input type="file" accept="image/*" class="form-control" id="inputGroupFile04" name="icon" value="{{ old('icon') }}"
                                            data-std-w="160" data-std-h="160" data-std-label="Icon khuyến mãi">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-12">
                                        <label for="inputCity">Nhập link:</label>
                                        <input type="text" class="form-control" id="inputCity" name="link" value="{{ $promotion->link }}">
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label for="inputCity">Nhập id sản phẩm(Tất cả thì để trông, áp dụng cho upsale ví dụ: 1,2,3):</label>
                                        <input type="text" class="form-control" id="inputCity" name="product_arr" value="{{ $promotion->product_arr }}">
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label for="editor0">Mô tả(*):</label>
                                        <textarea class="form-control" id="editor0" rows="3" name="description">{{ $promotion->description }}</textarea>
                                        @if ($errors->has('description'))
                                            <span class="text-danger">{{ $errors->first('description') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group ml-6">
                                        <label for="inputCity">Khuyến mãi upsale:</label>
                                        <input {{ $promotion->upsale == 0 ?'checked':'' }}
                                            type="radio" 
                                            name="upsale"
                                            value="0" />
                                        <label>Không</label>
                                    </div>
                                    <div class="form-group ml-6">
                                        <input {{ $promotion->upsale == 1 ?'checked':'' }}
                                            type="radio"
                                            name="upsale"
                                            value="1" />
                                        <label>Có</label>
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