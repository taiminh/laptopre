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
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.parameter.index') }}">Quản lý bộ lọc</a></li>
                                <li class="breadcrumb-item">Sửa bộ lọc</li>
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
                            <form action="{{ route('admin.parameter.edit', $parameter->id) }}" method="post"
                                enctype="multipart/form-data">
                                @csrf
                                <div class="form-row">
                                    <div class="form-group col-md-6 fill">
                                        <label for="inputEmail4">Tên thông số(*):</label>
                                        <input type="text" class="form-control" id="inputEmail4" placeholder="Tên thông số"
                                            name="name" value="{{ $parameter->name }}">
                                        @if ($errors->has('name'))
                                            <span class="text-danger">{{ $errors->first('name') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-6 fill">
                                        <label for="inputEmail4">Giá trị(*):</label>
                                        <input type="text" class="form-control" id="inputEmail4" placeholder="Tên thông số"
                                            name="value" value="{{ $parameter->value }}">
                                        @if ($errors->has('value'))
                                            <span class="text-danger">{{ $errors->first('value') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-6 fill">
                                        <label for="inputGroupFile04">Chọn icon:</label>
                                        <input type="text" class="form-control" id="inputGroupFile04" name="icon"
                                            value="{{ $parameter->icon }}" placeholder="Chọn icon">
                                        <p class="form-text text-muted">Icon được lấy tại <a
                                                href="https://fontawesome.com/icons?d=gallery" target="_blank">trang web
                                                này</a> với định dạng
                                            <code>{{ '<i class="fas fa-phone-laptop"></i>' }}</code>
                                        </p>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="inputGroupFile04">Chọn loại máy:</label>
                                        <select onchange="return showParameter(this)" class="form-control" name="type">
                                            <option {{ $parameter->type == 'laptop' ? 'selected' : '' }} value="laptop">Laptop
                                            </option>
                                            <option {{ $parameter->type == 'man-hinh-may-tinh' ? 'selected' : '' }} value="man-hinh-may-tinh">
                                                Màn hình máy tính</option>
                                            <option {{ $parameter->type == 'may-tinh-bang' ? 'selected' : '' }} value="may-tinh-bang">Máy tính bảng</option>
                                            <option {{ $parameter->type == 'may-ban' ? 'selected' : '' }} value="may-ban">Máy bàn</option>
                                            <option {{ $parameter->type == 'phu-kien' ? 'selected' : '' }} value="phu-kien">Phụ kiện</option>
                                            <option {{ $parameter->type == 'thiet-bi-van-phong' ? 'selected' : '' }} value="thiet-bi-van-phong">Thiết bị văn phòng</option>
                                            <option {{ $parameter->type == 'thiet-bi-luu-tru' ? 'selected' : '' }} value="thiet-bi-luu-tru">Thiết bị lưu trữ</option>
                                            <option {{ $parameter->type == 'thiet-bi-mang' ? 'selected' : '' }} value="thiet-bi-mang">Thiết bị mạng</option>
                                            <option {{ $parameter->type == 'linh-kien-laptop' ? 'selected' : '' }} value="linh-kien-laptop">Linh kiện laptop</option>
                                            <option {{ $parameter->type == 'linh-kien-pc' ? 'selected' : '' }} value="linh-kien-pc">Linh kiện PC</option>
                                            <option {{ $parameter->type == 'phan-mem' ? 'selected' : '' }} value="phan-mem">Phần mềm</option>
                                            <option {{ $parameter->type == 'dong-ho-thong-minh' ? 'selected' : '' }} value="dong-ho-thong-minh">Đồng hồ thông minh</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="inputGroupFile04">Chọn loại máy:</label>
                                        <select class="form-control" name="parent_id" id="result-type">
                                            <option value="0">Không</option>
                                            @if ($parameter->parent_id != 0)
                                                @foreach (App\Model\Parameter::where('parent_id', 0)->where('type', 'like', $parameter->type)->get()
        as $para)
                                                    @if ($parameter->parent_id == $para->id)
                                                        <option selected value="{{ $para->id }}">{{ $para->name }}
                                                        </option>
                                                    @else
                                                        <option value="{{ $para->id }}">{{ $para->name }}</option>
                                                    @endif
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                    <div class="form-group col-md-6 fill">
                                    <label for="position">Vị trí:</label>
                                    <input type="text" class="form-control" id="position" placeholder="position"
                                        name="position" value="{{ $parameter->position }}">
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
        function showParameter(sel) {
            var type = sel.value;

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
                },
                error: function() {
                    alert("Có lỗi");
                }
            });
            return false;
        }

    </script>
@endsection
