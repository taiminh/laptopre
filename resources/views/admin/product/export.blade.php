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
                                <h5 class="m-b-10">Xuất dữ liệu</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.product.laptop') }}">Quản lý sản phẩm</a></li>
                                <li class="breadcrumb-item">Xuất dữ liệu</li>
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
                            <form action="" enctype="multipart/form-data" id="formSubmit">
                                @csrf
                                <div class="form-row">
                                    <div class="form-group col-md-12">
                                        <label for="inputGroupFile04">Nhập giá:</label>
                                        <select class="form-control" id="laptop">
                                            <option value="null">Tất cả</option>
                                            <option value="laptop-moi">Laptop mới</option>
                                            <option value="laptop-cu-re-hon-toi-70">Laptop cũ</option>
                                        </select>
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label for="inputGroupFile04">Tình trạng:</label>
                                        <select class="form-control" id="status">
                                            <option value="null">Tất cả</option>
                                            <option value="1">-- Còn
                                                hàng --</option>
                                            <option value="2">-- Hàng sắp về --</option>
                                            <option value="3">-- Vui lòng liên hệ --</option>
                                            <option value="0">-- Hết
                                                hàng --</option>
                                        </select>
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label for="inputGroupFile04">Thương hiệu:</label>
                                        <select class="form-control" id="brand">
                                            <option value="null">Tất cả</option>
                                            @foreach(App\Model\Parameter::where('parent_id', 32)->get() as $brand)
                                            <option value="{{ $brand->slug_value }}">{{$brand->value}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <button type="button" id="button" class="btn  btn-primary">Xuất</button>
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
        $('#button').click(function(){
            var laptop = $('#status').val();
            var status = $('#brand').val();
            var brand = $('#laptop').val();
            window.location.href = '/admin/product/export/'+laptop+'/'+status+'/'+brand;
        });
    </script>
@endsection