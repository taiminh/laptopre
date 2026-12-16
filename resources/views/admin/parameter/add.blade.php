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
                                <h5 class="m-b-10">Quản lý bộ lọc</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i
                                            class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.parameter.index') }}">Quản lý bộ lọc</a></li>
                                <li class="breadcrumb-item">Thêm mới bộ lọc</li>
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
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            @include('errors.msg')
                            <form action="{{ route('admin.parameter.add') }}" method="post" enctype="multipart/form-data">
                                @csrf
                                <div class="form-row">
                                    <div class="form-group col-md-6 fill">
                                        <label for="inputEmail4">Tên thông số(*):</label>
                                        <input type="text" class="form-control" id="inputEmail4" placeholder="Tên thông số"
                                            name="name" value="{{ old('name') }}">
                                        @if ($errors->has('name'))
                                            <span class="text-danger">{{ $errors->first('name') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-6 fill">
                                        <label for="inputEmail4">Giá trị:</label>
                                        <input type="text" class="form-control" id="inputEmail4" placeholder="Tên thông số"
                                            name="value" value="{{ old('value') }}">
                                        @if ($errors->has('value'))
                                            <span class="text-danger">{{ $errors->first('value') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-6 fill">
                                        <label for="inputGroupFile04">Chọn icon:</label>
                                        <input type="text" class="form-control" id="inputGroupFile04" name="icon"
                                            value="{{ old('icon') }}" placeholder="Chọn icon">
                                        <p class="form-text text-muted">Icon được lấy tại <a
                                                href="https://fontawesome.com/icons?d=gallery" target="_blank">trang web
                                                này</a> với định dạng
                                            <code>{{ '<i class="fas fa-phone-laptop"></i>' }}</code>
                                        </p>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="inputGroupFile04">Chọn loại máy:</label>
                                        <select onchange="return showParameter(this)" class="form-control" name="type">
                                            <option value="laptop">Laptop</option>
                                            <option value="dien-thoai">Điện thoại</option>
                                            <option value="may-tinh-bang">Máy tính bảng</option>
                                            <option value="may-ban">Máy bàn</option>
                                            <option value="man-hinh-may-tinh">Màn hình máy tính</option>
                                            <option value="phu-kien">Phụ kiện</option>
                                            <option value="thiet-bi-van-phong">Thiết bị văn phòng</option>
                                            <option value="thiet-bi-luu-tru">Thiết bị lưu trữ</option>
                                            <option value="thiet-bi-mang">Thiết bị mạng</option>
                                            <option value="linh-kien-laptop">Linh kiện laptop</option>
                                            <option value="linh-kien-pc">Linh kiện PC</option>
                                            <option value="phan-mem">Phần mềm</option>
                                            <option value="dong-ho-thong-minh">Đồng hồ thông minh</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="inputGroupFile04">Chọn danh mục cha:</label>
                                        <select onchange="return getCategory(this)" class="form-control" name="parent_id"
                                            id="result-type">
                                            <option value="0">Không</option>
                                            @foreach (App\Model\Parameter::where('parent_id', 0)->where('type', 'like', 'laptop')->get()
        as $parameter)
                                                <option value="{{ $parameter->id }}">{{ $parameter->name }}</option>
                                                @if ($parameter->child->count())
                                                    @foreach ($parameter->child as $item)
                                                        @if ($item->slug_name == 'hang-san-xuat')
                                                            <option value="{{ $item->id }}">-- {{ $item->value }}
                                                            </option>
                                                            @if ($item->child->count())
                                                                @foreach ($item->child as $itemChild)
                                                                    <option value="{{ $itemChild->id }}">---
                                                                        {{ $itemChild->value }}
                                                                    </option>

                                                                @endforeach
                                                            @endif
                                                        @endif
                                                    @endforeach
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="inputGroupFile04">Hiển thị trong bộ lọc ngoài:</label>
                                        <select class="form-control" name="display">
                                            <option value="1">Có</option>
                                            <option value="0">Không</option>
                                        </select>
                                    </div>
                                    <div class="form-group col-md-6" id="d_inline">
                                        <label for="inputGroupFile04">Có thể chọn nhiều:</label>
                                        <select class="form-control" name="more">
                                            <option value="1">Có</option>
                                            <option value="0">Không</option>
                                        </select>
                                    </div>
                                    <div class="form-group col-md-6 fill">
                                        <label for="position">Vị trí:</label>
                                        <input type="text" class="form-control" id="position" name="position"
                                            value="{{ old('position') }}" placeholder="Vd: 1,2,3,4">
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
    <script type="text/javascript">
        function getCategory(sel) {
            var cat = sel.value;
            console.log(cat)
            if (cat == 0) {
                $('#d_inline').removeClass('d-none');
                $('#d_inline').addClass('d-block');
            } else {
                $('#d_inline').addClass('d-none');
                $('#d_inline').removeClass('d-block');
            }
        }

        function showParameter(sel) {
            var type = sel.value;
            console.log(sel.value)

            $.ajax({
                url: '{{ route('admin.parameter.showParameter') }}',
                type: 'GET',
                cache: false,
                data: {
                    type: type,
                },
                success: function(data) {
                    console.log('success')
                    $('#result-type').html(data);
                    $('#d_inline').addClass('data');
                },
                error: function() {
                    alert("Có lỗi");
                }
            });
            return false;
        }

    </script>
@endsection
