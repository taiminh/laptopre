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
                                <h5 class="m-b-10">Quản lý danh mục sản phẩm</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item">Quản lý danh mục sản phẩm</li>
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
                                                <p>Danh mục sản phẩm cho cửa hàng của bạn được quản lý ở đây.</p>
                                            </div>
                                            <div class="form-wrap">
                                                <h6>Thêm danh mục mới</h6>
                                                <form action="{{ route('admin.category.add') }}" method="post"
                                                    enctype="multipart/form-data">
                                                    @csrf
                                                    <div class="form-group fill">
                                                        <label>Tên danh mục(*):</label>
                                                        <input class="form-control" type="text" name="name" />
                                                        <p class="form-text text-muted">Tên danh mục sẽ hiển thị của bạn.
                                                        </p>
                                                        @if ($errors->has('name'))
                                                            <span class="text-danger">{{ $errors->first('name') }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="form-group fill">
                                                        <label>Đường dẫn:</label>
                                                        <input class="form-control" type="text" name="slug">
                                                        <p class="form-text text-muted">Chuỗi cho đường dẫn tĩnh là
                                                            phiên bản của tên hợp chuẩn với Đường dẫn (URL). Chuỗi này
                                                            bao gồm chữ cái thường, số và dấu gạch ngang (VD:danh-muc).

                                                        </p>
                                                        @if ($errors->has('slug'))
                                                            <span class="text-danger">{{ $errors->first('slug') }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="custom-control custom-switch form-group fill">
                                                        <input type="checkbox" class="custom-control-input"
                                                            id="customswitch6" name="is_hot">
                                                        <label class="custom-control-label" for="customswitch6">Hot</label>
                                                    </div>
                                                    <div class="form-group fill">
                                                        <label>Icon danh mục:</label>
                                                        <input class="form-control" type="text" name="icon">
                                                        <p class="form-text text-muted">Icon được lấy tại <a
                                                                href="https://fontawesome.com/icons?d=gallery"
                                                                target="_blank">trang web này</a> với định dạng
                                                            <code>{{ '<i class="fas fa-phone-laptop"></i>' }}</code>
                                                        </p>
                                                    </div>

                                                    <div class="form-row">
                                                        <div class="form-group col-md-12 fill">
                                                            <label class="font-weight-bold" for="inputEmail4">Banner
                                                                danh mục</label>
                                                            <input type="file" accept="image/*" class="form-control" name="image"
                                                                data-std-w="1351" data-std-h="356" data-std-label="Banner đầu trang danh mục"
                                                                placeholder="Chọn hình ảnh">
                                                        </div>
                                                    </div>

                                                    <div class="form-group fill">
                                                        <div class="form-control">
                                                            <input onchange="return showCategory()" type="radio"
                                                                id="customswitch1" name="type" value="header">
                                                            <label for="customswitch1">Hiển thị trên header</label>
                                                        </div>
                                                        <div class="form-control">
                                                            <input onchange="return showCategory()" type="radio"
                                                                id="customswitch3" name="type" value="sidebar">
                                                            <label for="customswitch3">Hiển thị trên sidebar</label>
                                                        </div>
                                                        <div class="form-control">
                                                            <input onchange="return showCategory()" type="radio"
                                                                id="customswitch4" name="type" value="cat">
                                                            <label for="customswitch4">Hiển thị trong trang laptop</label>
                                                        </div>
                                                        <div class="form-control">
                                                            <input onchange="return showCategory()" type="radio"
                                                                id="customswitch5" name="type" value="mobile">
                                                            <label for="customswitch5">Hiển thị trong trang điện
                                                                thoại</label>
                                                        </div>
                                                        <div class="form-control">
                                                            <input onchange="return showCategory()" type="radio" id="customswitch11" name="type" value="phu-kien">
                                                            <label for="customswitch11">Menu phụ kiện</label>
                                                        </div>
                                                    </div>
                                                    <div class="form-group fill" id="result-type">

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
                                                            data-toggle="collapse" data-target="#collapseSEO"
                                                            aria-expanded="false" aria-controls="collapseSEO"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý menu trên header
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapseSEO" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="h_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>ID</th>
                                                                            <th>Tên danh mục</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Danh mục cha</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($h_categories as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>{{ $cat->parent_id ? $cat->parent->name : 'Không' }}
                                                                                </td>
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

                                                                            @if ($cat->child->count())
                                                                                @foreach ($cat->child as $keys => $child)
                                                                                    <tr>
                                                                                        <td style="background: #fff">
                                                                                            {{ $key + 1 }}.{{ $keys + 1 }}
                                                                                        </td>
                                                                                        <td>{{ $child->name }}</td>
                                                                                        <td>{{ $child->slug }}</td>
                                                                                        <td>{{ $child->parent_id ? $child->parent->name : 'Không' }}
                                                                                        </td>
                                                                                        <td>
                                                                                            <a href="{{ route('admin.category.edit', $child->id) }}"
                                                                                                class="btn btn-info btn-sm"><i
                                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                                            </a>
                                                                                            <a href="{{ route('admin.category.delete', $child->id) }}"
                                                                                                class="btn btn-danger btn-sm"><i
                                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                            </a>

                                                                                        </td>
                                                                                    </tr>
                                                                                    @if ($child->child->count())
                                                                                        @foreach ($child->child as $keyss => $children)
                                                                                            <tr>
                                                                                                <td
                                                                                                    style="background: #fff">
                                                                                                    {{ $key + 1 }}.{{ $keys + 1 }}{{ $keyss + 1 }}
                                                                                                </td>
                                                                                                <td>{{ $children->name }}
                                                                                                </td>
                                                                                                <td>{{ $children->slug }}
                                                                                                </td>
                                                                                                <td>{{ $children->parent_id ? $children->parent->name : 'Không' }}
                                                                                                </td>
                                                                                                <td>
                                                                                                    <a href="{{ route('admin.category.edit', $children->id) }}"
                                                                                                        class="btn btn-info btn-sm"><i
                                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                                    </a>
                                                                                                    <a onclick="return confirm('Bạn muốn xoá thật không?')" href="{{ route('admin.category.delete', $children->id) }}"
                                                                                                        class="btn btn-danger btn-sm"><i
                                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                                    </a>

                                                                                                </td>
                                                                                            </tr>
                                                                                        @endforeach
                                                                                    @endif
                                                                                @endforeach
                                                                            @endif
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
                                    <div class="container">
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapseside"
                                                            aria-expanded="false" aria-controls="collapseside"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý menu trên sidebar
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapseside" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="s_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>ID</th>
                                                                            <th>Tên danh mục</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Danh mục cha</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($s_categories as $key => $cat)
                                                                            <tr>
                                                                                <td style="background: #fff">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>{{ $cat->parent_id ? $cat->parent->name : 'Không' }}
                                                                                </td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                            @if ($cat->child->count())
                                                                                @foreach ($cat->child as $keys => $child)
                                                                                    <tr style="background:#ececec">
                                                                                        <td style="background: #ececec">
                                                                                            {{ $key + 1 }}.{{ $keys + 1 }}
                                                                                        </td>
                                                                                        <td>{{ $child->name }}</td>
                                                                                        <td>{{ $child->slug }}</td>
                                                                                        <td>{{ $child->parent_id ? $child->parent->name : 'Không' }}
                                                                                        </td>
                                                                                        <td>
                                                                                            <a href="{{ route('admin.category.edit', $child->id) }}"
                                                                                                class="btn btn-info btn-sm"><i
                                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                                            </a>
                                                                                            <a href="{{ route('admin.category.delete', $child->id) }}"
                                                                                                class="btn btn-danger btn-sm"><i
                                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                            </a>

                                                                                        </td>
                                                                                    </tr>
                                                                                    @if ($child->child->count())
                                                                                        @foreach ($child->child as $keyss => $children)
                                                                                            <tr>
                                                                                                <td
                                                                                                    style="background: #fff">
                                                                                                    {{ $key + 1 }}.{{ $keys + 1 }}{{ $keyss + 1 }}
                                                                                                </td>
                                                                                                <td>{{ $children->name }}
                                                                                                </td>
                                                                                                <td>{{ $children->slug }}
                                                                                                </td>
                                                                                                <td>{{ $children->parent_id ? $children->parent->name : 'Không' }}
                                                                                                </td>
                                                                                                <td>
                                                                                                    <a href="{{ route('admin.category.edit', $children->id) }}"
                                                                                                        class="btn btn-info btn-sm"><i
                                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                                    </a>
                                                                                                    <a href="{{ route('admin.category.delete', $children->id) }}"
                                                                                                        class="btn btn-danger btn-sm"><i
                                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                                    </a>

                                                                                                </td>
                                                                                            </tr>
                                                                                            @if ($children->child->count())
                                                                                                @foreach ($children->child as $keysss => $childs)
                                                                                                    <tr>
                                                                                                        <td
                                                                                                            style="background: #fff">
                                                                                                            {{ $key + 1 }}.{{ $keys + 1 }}{{ $keyss + 1 }}{{ $keysss + 1 }}
                                                                                                        </td>
                                                                                                        <td>{{ $childs->name }}
                                                                                                        </td>
                                                                                                        <td>{{ $childs->slug }}
                                                                                                        </td>
                                                                                                        <td>{{ $childs->parent_id ? $childs->parent->name : 'Không' }}
                                                                                                        </td>
                                                                                                        <td>
                                                                                                            <a href="{{ route('admin.category.edit', $childs->id) }}"
                                                                                                                class="btn btn-info btn-sm"><i
                                                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                                                            </a>
                                                                                                            <a href="{{ route('admin.category.delete', $childs->id) }}"
                                                                                                                class="btn btn-danger btn-sm"><i
                                                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                                            </a>

                                                                                                        </td>
                                                                                                    </tr>
                                                                                                @endforeach
                                                                                                @if ($children->child->count())
                                                                                                    @foreach ($children->child as $keyssss => $child)
                                                                                                        <tr>
                                                                                                            <td
                                                                                                                style="background: #fff">
                                                                                                                {{ $key + 1 }}.{{ $keys + 1 }}{{ $keyss + 1 }}{{ $keysss + 1 }}{{ $keyssss + 1 }}
                                                                                                            </td>
                                                                                                            <td>{{ $child->name }}
                                                                                                            </td>
                                                                                                            <td>{{ $child->slug }}
                                                                                                            </td>
                                                                                                            <td>{{ $child->parent_id ? $child->parent->name : 'Không' }}
                                                                                                            </td>
                                                                                                            <td>
                                                                                                                <a href="{{ route('admin.category.edit', $child->id) }}"
                                                                                                                    class="btn btn-info btn-sm"><i
                                                                                                                        class="feather icon-edit"></i>&nbsp;Sửa
                                                                                                                </a>
                                                                                                                <a href="{{ route('admin.category.delete', $child->id) }}"
                                                                                                                    class="btn btn-danger btn-sm"><i
                                                                                                                        class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                                                </a>

                                                                                                            </td>
                                                                                                        </tr>
                                                                                                    @endforeach
                                                                                                @endif
                                                                                            @endif
                                                                                        @endforeach
                                                                                    @endif
                                                                                @endforeach
                                                                            @endif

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
                                    <div class="container">
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapsecat"
                                                            aria-expanded="false" aria-controls="collapsecat"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý menu trên trang laptop
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapsecat" class="collapse" aria-labelledby="headingSEO"
                                                    data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="m_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>ID</th>
                                                                            <th>Tên danh mục</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Danh mục cha</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($c_categories as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>{{ $cat->parent_id ? $cat->parent->name : 'Không' }}
                                                                                </td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                            @if ($cat->child->count())
                                                                                @foreach ($cat->child as $keys => $child)
                                                                                    <tr>
                                                                                        <td style="background: #fff">
                                                                                            {{ $key + 1 }}.{{ $keys + 1 }}
                                                                                        </td>
                                                                                        <td>{{ $child->name }}</td>
                                                                                        <td>{{ $child->slug }}</td>
                                                                                        <td>{{ $child->parent_id ? $child->parent->name : 'Không' }}
                                                                                        </td>
                                                                                        <td>
                                                                                            <a href="{{ route('admin.category.edit', $child->id) }}"
                                                                                                class="btn btn-info btn-sm"><i
                                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                                            </a>
                                                                                            <a href="{{ route('admin.category.delete', $child->id) }}"
                                                                                                class="btn btn-danger btn-sm"><i
                                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                            </a>

                                                                                        </td>
                                                                                    </tr>
                                                                                @endforeach
                                                                            @endif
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
                                    <div class="container">
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="collapseaccessory">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapse-accessory"
                                                            aria-expanded="false" aria-controls="collapse-accessory"> <i
                                                                class="fa fa-map" aria-hidden="false"></i>
                                                            Quản lý menu trên trang phụ kiện
                                                        </button>
                                                    </h5>
                                                </div>
                                                <div id="collapse-accessory"
                                                    class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                                    aria-labelledby="headingSEO" data-parent="#accordion">
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <div class="table-wrapper-danhmuc">
                                                                <table
                                                                    class="table table-striped table-bordered dt-responsive nowrap"
                                                                    id="a_example" style="width: 100%">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>ID</th>
                                                                            <th>Tên danh mục</th>
                                                                            <th>Đường dẫn</th>
                                                                            <th>Danh mục cha</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($accessory as $key => $cat)
                                                                            <tr style="background:#ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}</td>
                                                                                <td>{{ $cat->name }}</td>
                                                                                <td>{{ $cat->slug }}</td>
                                                                                <td>{{ $cat->parent_id ? $cat->parent->name : 'Không' }}
                                                                                </td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.category.edit', $cat->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a href="{{ route('admin.category.delete', $cat->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>

                                                                                </td>
                                                                            </tr>
                                                                            @if ($cat->child->count())
                                                                                @foreach ($cat->child as $keys => $child)
                                                                                    <tr>
                                                                                        <td style="background: #fff">
                                                                                            {{ $key + 1 }}.{{ $keys + 1 }}
                                                                                        </td>
                                                                                        <td>{{ $child->name }}</td>
                                                                                        <td>{{ $child->slug }}</td>
                                                                                        <td>{{ $child->parent_id ? $child->parent->name : 'Không' }}
                                                                                        </td>
                                                                                        <td>
                                                                                            <a href="{{ route('admin.category.edit', $child->id) }}"
                                                                                                class="btn btn-info btn-sm"><i
                                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                                            </a>
                                                                                            <a href="{{ route('admin.category.delete', $child->id) }}"
                                                                                                class="btn btn-danger btn-sm"><i
                                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                            </a>

                                                                                        </td>
                                                                                    </tr>
                                                                                @endforeach
                                                                            @endif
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
            $('#h_example').DataTable({
                order: [
                    [0, "asc"]
                ],
                pageLength: 25,
            });
            $('#f_example').DataTable({
                order: [
                    [0, "asc"]
                ],
                pageLength: 25,
            });
            $('#s_example').DataTable({
                pageLength: 25,
            });
            $('#c_example').DataTable({
                order: [
                    [0, "asc"]
                ],
                pageLength: 25,
            });
            $('#a_example').DataTable({
                order: [
                    [0, "asc"]
                ],
                pageLength: 25,
            });
        });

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
