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
                                <h5 class="m-b-10">Quản lý trang sản phẩm</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item text-white">Quản lý trang sản phẩm</li>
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

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="">
                                        <div class="card-body background-box">
                                            <div class="add_danhmuc">
                                                <p>Trang sản phẩm cho cửa hàng của bạn được quản lý ở đây.</p>
                                            </div>
                                            <div class="form-wrap">
                                                <h6>Thêm trang mới</h6>
                                                <form action="{{ route('admin.category.addPage') }}" method="post"
                                                    enctype="multipart/form-data">
                                                    @csrf
                                                    <div class="form-group fill">
                                                        <label class="mb-0">Tên trang(*):</label>
                                                        <input class="form-control py-0" type="text" name="name" />
                                                        @if ($errors->has('name'))
                                                            <span class="text-danger">{{ $errors->first('name') }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="form-group fill">
                                                        <label>Chọn danh mục sản phẩm:</label>
                                                        <select class="form-control" name="type" onchange="return getUrl(this)">
                                                            <option value="laptop">Máy tính</option>
                                                            <option value="may-tinh-bang">Máy tính bảng</option>
                                                            <option value="may-ban">PC</option>
                                                            <option value="man-hinh-may-tinh">Màn hình máy tính</option>
                                                            <option value="phu-kien">Phụ kiện</option>
                                                            <option value="thiet-bi-van-phong">Thiết bị văn phòng</option>
                                                            <option value="thiet-bi-luu-tru">Thiết bị lưu trữ</option>
                                                            <option value="thiet-bi-mang">Thiết bị mạng</option>
                                                            <option value="linh-kien-pc">Linh kiện PC</option>
                                                            <option value="linh-kien-laptop">Linh kiện laptop</option>
                                                            <option value="phan-mem">Phần mềm</option>
                                                        </select>
                                                    </div>
                                                    <div class="form-group fill">
                                                        <input class="form-control" type="text" name="slug"
                                                            placeholder="Nhập đường dẫn trang...">
                                                        <p class="form-text text-muted">Chuỗi cho đường dẫn tĩnh là
                                                            phiên bản của tên hợp chuẩn với Đường dẫn (URL). Chuỗi này
                                                            bao gồm chữ cái thường, số và dấu gạch ngang (VD:danh-muc).
                                                        </p>
                                                        @if ($errors->has('slug'))
                                                            <span class="text-danger">{{ $errors->first('slug') }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="form-group fill">
                                                        <label>Đường dẫn tĩnh: <span>{{ env('APP_URL') }}<span id="url">laptop</span>-<span
                                                                    style="color: #2252b9">đường dẫn
                                                                    trang</span> </span></label>
                                                    </div>

                                                    <button type="submit" class="btn  btn-primary">Lưu</button>

                                                    <p class="form-text text-muted">Các trường có dấu (*) là các trường bắt
                                                        buộc phải nhập
                                                    </p>
                                                </form>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="container d-none">
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapseS"
                                                            aria-expanded="false" aria-controls="collapseS"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý menu trên header
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapseS" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">

                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="container">
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapseLaptop"
                                                            aria-expanded="false" aria-controls="collapseLaptop"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý trang laptop
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapseLaptop" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="l_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>STT</th>
                                                                            <th>Tên trang</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($page_laptops as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a onclick="return confirm('Bạn muốn xoá thật không?')" href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapseAccessory"
                                                            aria-expanded="false" aria-controls="collapseAccessory"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý trang phụ kiện
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapseAccessory" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="a_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>STT</th>
                                                                            <th>Tên trang</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($page_accessories as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a onclick="return confirm('Bạn muốn xoá thật không?')" href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapsePC"
                                                            aria-expanded="false" aria-controls="collapsePC"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý trang máy bàn
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapsePC" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="p_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>STT</th>
                                                                            <th>Tên trang</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($page_pcs as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a onclick="return confirm('Bạn muốn xoá thật không?')" href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapseSR"
                                                            aria-expanded="false" aria-controls="collapseSR"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý trang màn hình máy tính
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapseSR" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="sr_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>STT</th>
                                                                            <th>Tên trang</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($page_srs as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a onclick="return confirm('Bạn muốn xoá thật không?')" href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapseTablet"
                                                            aria-expanded="false" aria-controls="collapseTablet"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý trang máy tính bảng
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapseTablet" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="t_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>STT</th>
                                                                            <th>Tên trang</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($page_tablets as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a onclick="return confirm('Bạn muốn xoá thật không?')" href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapseDevice"
                                                            aria-expanded="false" aria-controls="collapseDevice"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý trang thiết bị văn phòng
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapseDevice" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="d_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>STT</th>
                                                                            <th>Tên trang</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($page_devices as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a onclick="return confirm('Bạn muốn xoá thật không?')" href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapseStorage"
                                                            aria-expanded="false" aria-controls="collapseStorage"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý trang thiết bị lưu trữ
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapseStorage" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="s_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>STT</th>
                                                                            <th>Tên trang</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($page_storages as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a onclick="return confirm('Bạn muốn xoá thật không?')" href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapseNetwork"
                                                            aria-expanded="false" aria-controls="collapseNetwork"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý trang thiết bị mạng
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapseNetwork" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="n_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>STT</th>
                                                                            <th>Tên trang</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($page_networks as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a onclick="return confirm('Bạn muốn xoá thật không?')" href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapseLLaptop"
                                                            aria-expanded="false" aria-controls="collapseLLaptop"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý trang linh kiện laptop
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapseLLaptop" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="ll_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>STT</th>
                                                                            <th>Tên trang</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($page_llaptops as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a onclick="return confirm('Bạn muốn xoá thật không?')" href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapseLPC"
                                                            aria-expanded="false" aria-controls="collapseLPC"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý trang linh kiện PC
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapseLPC" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="lp_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>STT</th>
                                                                            <th>Tên trang</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($page_lpcs as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a onclick="return confirm('Bạn muốn xoá thật không?')" href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapseSoft"
                                                            aria-expanded="false" aria-controls="collapseSoft"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý trang phần mềm
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapseSoft" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="soft_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>STT</th>
                                                                            <th>Tên trang</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($page_softs as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a onclick="return confirm('Bạn muốn xoá thật không?')" href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapseIndex"
                                                            aria-expanded="false" aria-controls="collapseIndex"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý trang chủ từng trang
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapseIndex" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="lp_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>STT</th>
                                                                            <th>Tên trang</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($page_indexs as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a onclick="return confirm('Bạn muốn xoá thật không?')" href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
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
        $(document).ready(function() {
            $('#l_example').DataTable({
                order: [
                    [0, "asc"]
                ],
                pageLength: 25,
            });
            $('#m_example').DataTable({
                order: [
                    [0, "asc"]
                ],
                pageLength: 25,
            });
            $('#a_example').DataTable({
                pageLength: 25,
            });
            $('#sr_example').DataTable({
                pageLength: 25,
            });
            $('#p_example').DataTable({
                order: [
                    [0, "asc"]
                ],
                pageLength: 25,
            });
            $('#t_example').DataTable({
                order: [
                    [0, "asc"]
                ],
                pageLength: 25,
            });
            $('#d_example').DataTable({
                order: [
                    [0, "asc"]
                ],
                pageLength: 25,
            });
            $('#s_example').DataTable({
                order: [
                    [0, "asc"]
                ],
                pageLength: 25,
            });
            $('#n_example').DataTable({
                order: [
                    [0, "asc"]
                ],
                pageLength: 25,
            });
            $('#ll_example').DataTable({
                order: [
                    [0, "asc"]
                ],
                pageLength: 25,
            });
            $('#lp_example').DataTable({
                order: [
                    [0, "asc"]
                ],
                pageLength: 25,
            });
            $('#soft_example').DataTable({
                order: [
                    [0, "asc"]
                ],
                pageLength: 25,
            });
        });

        function getUrl(rel) {
            var value = rel.value;
            $('#url').html(value);
        }
        function showCategory() {
            var type = $('input[name="type"]:checked').val();
            console.log(type)

            $.ajax({
                url: '{{ route('admin.category.showCategory') }}',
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
    <script>
        $(document).ready(function() {
            $('.js-example-basic-multiple').select2();
        });

    </script>

@endsection
