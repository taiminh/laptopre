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
                                <h5 class="m-b-10">Quản lý sản phẩm</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.product.laptop') }}">Quản lý sản phẩm</a></li>
                                <li class="breadcrumb-item">Thêm mới sản phẩm</li>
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
                            <form active="{{ route('admin.product.add') }}" method="post" enctype="multipart/form-data">
                                @csrf
                                <div class="form-row">
                                    <div class="form-group col-md-12 fill">
                                        <label for="inputEmail3">Tên sản phẩm(*):</label>
                                        <input type="text" class="form-control" id="inputEmail3"
                                            placeholder="Nhập tên sản phẩm" name="name">
                                        @if ($errors->has('name'))
                                            <span class="text-danger">{{ $errors->first('name') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12 fill mt-3">
                                        <label for="inputEmail4">Loại sản phẩm(*):</label>
                                        <select class="js-example-basic-multiple" onchange="showBrand(this);"
                                            style="width:100%" name="type">
                                            <option selected value="laptop">Laptop</option>
                                            <option value="phu-kien">Phụ kiện</option>
                                            <option value="may-tinh-bang">Máy tính bảng</option>
                                            <option value="may-ban">Máy bàn</option>
                                            <option value="man-hinh-may-tinh">Màn hình</option>
                                            <option value="thiet-bi-van-phong">Thiết bị văn phòng</option>
                                            <option value="thiet-bi-luu-tru">Thiết bị lưu trữ</option>
                                            <option value="thiet-bi-mang">Thiết bị mạng</option>
                                            <option value="linh-kien-pc">Linh kiện PC</option>
                                            <option value="linh-kien-laptop">Linh kiện laptop</option>
                                            <option value="dong-ho-thong-minh">Đồng hồ thông minh</option>
                                            <option value="phan-mem">Phần mềm</option>
                                            {{-- <option value="laptop-cu">Laptop Cũ</option> --}}
                                        </select>
                                    </div>
                                    {{-- <div class="form-group col-md-12 fill mt-3" id="brand">
                                        <label for="inputEmail5">Thương hiệu(*):</label>
                                        <select class="js-example-basic-multiple"
                                            style="width:100%" name="category_id" id="category_id">
                                                <option selected value="">Chọn thương hiệu</option>
                                                @foreach (App\Model\Category::where('parent_id', 35)->get() as $category) 
                                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                                                @endforeach
                                        </select>
                                    </div> --}}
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
        function showBrand(rel) {
            var value = rel.value;

            $.ajax({
                url: '{{ route('admin.product.showBrand') }}',
                type: 'GET',
                cache: false,
                data: {
                    value: value,
                },
                success: function(data) {
                    console.log('success')
                    $('#brand').html(data);
                },
                error: function() {
                    alert("Có lỗi");
                }
            });
            return false;
        }

        $(document).ready(function() {
            $('.js-example-basic-multiple').select2();
        });
        
</script>
    </script>

    <!-- Required Js -->
@endsection
