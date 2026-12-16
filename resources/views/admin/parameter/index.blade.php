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
                                <li class="breadcrumb-item">Quản lý bộ lọc</li>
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
                            <h5>Quản lý bộ lọc</h5>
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
                            @include('errors.toast')

                            <div class="container">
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
                                            <div id="collapseS"
                                                class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                                aria-labelledby="headingSEO" data-parent="#accordion">
                                                <div class="card-body">

                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="block-btn-add">
                                    <a href="{{ route('admin.parameter.add') }}" class="btn btn-success"><i
                                            class="fas fa-plus-circle"></i>
                                        <span>Thêm mới</span></a>
                                </div>
                                <div id="accordion">
                                    <div class="card">
                                        <div class="card-header" id="headingSEO">
                                            <h5 class="mb-0">
                                                <button class="btn btn-link btn-collapse font-weight-bold"
                                                    data-toggle="collapse" data-target="#collapseLaptop"
                                                    aria-expanded="false" aria-controls="collapseLaptop"> <i
                                                        class="fa fa-map" aria-hidden="false"></i>
                                                    Quản lý bộ lọc máy tính
                                                </button>
                                            </h5>
                                        </div>
                                        <div id="collapseLaptop"
                                            class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                            aria-labelledby="headingSEO" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="table-wrapper background-parameter p-5">
                                                    <div class="text-center">
                                                        <h3>Quản lý bộ lọc máy tính</h3>
                                                    </div>
                                                    <table class="table table-striped table-bordered dt-responsive nowrap"
                                                        id="l_example" width="100%">
                                                        <thead>
                                                            <tr>
                                                                <th>ID</th>
                                                                <th>Tên thông số</th>
                                                                <th>Giá trị</th>
                                                                <th>Thông số cha</th>
                                                                <th>Vị trí</th>
                                                                <th>Chức năng</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($l_parameters as $key => $parameter)
                                                                <tr>
                                                                    <td>{{ $key + 1 }}</td>
                                                                    <td>{{ $parameter->name }}</td>
                                                                    <td>{{ $parameter->value }}</td>
                                                                    <td>{{ 'Không' }}</td>
                                                                    <td></td>
                                                                    <td>
                                                                        <a href="{{ route('admin.parameter.edit', $parameter->id) }}"
                                                                            class="btn btn-info btn-sm"><i
                                                                                class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                                        <a href="{{ route('admin.parameter.delete', $parameter->id) }}"
                                                                            class="btn btn-danger btn-sm"><i
                                                                                class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                @foreach ($parameter->child as $keys => $child)
                                                                    <tr style="background: #ececec">
                                                                        <td style="background: #ececec">
                                                                            {{ $key + 1 }}.{{ $keys + 1 }}</td>
                                                                        <td>{{ $child->name }}</td>
                                                                        <td>{{ $child->value }}</td>
                                                                        <td>{{ $child->parent ? $child->parent->name : 'Không' }}
                                                                        </td>
                                                                        <td><input type="number" value="{{ $child->position }}"
                                                                                    class="position w-100"
                                                                                    id="position-{{ $child->id }}" />
                                                                                </td>
                                                                        <td>
                                                                            <a href="{{ route('admin.parameter.edit', $child->id) }}"
                                                                                class="btn btn-info btn-sm"><i
                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                            </a>
                                                                            <a href="{{ route('admin.parameter.delete', $child->id) }}"
                                                                                class="btn btn-danger btn-sm"><i
                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                    @if ($child->child->count())
                                                                        @foreach ($child->child as $keyss => $childs)
                                                                            <tr style="background: #ececec">
                                                                                <td style="background: #ececec">
                                                                                    {{ $key + 1 }}.{{ $keys + 1 }}.{{ $keyss + 1 }}
                                                                                </td>
                                                                                <td>{{ $childs->name }}</td>
                                                                                <td>{{ $childs->value }}</td>
                                                                                <td>{{ $childs->parent ? $childs->parent->name : 'Không' }}
                                                                                </td>
                                                                                <td><input type="number" value="{{ $childs->position }}"
                                                                                    class="position w-100"
                                                                                    id="position-{{ $childs->id }}" />
                                                                                </td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.parameter.edit', $childs->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a href="{{ route('admin.parameter.delete', $childs->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>
                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    @endif
                                                                @endforeach
                                                            @endforeach

                                                        </tbody>
                                                    </table>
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
                                                    data-toggle="collapse" data-target="#collapseA" aria-expanded="false"
                                                    aria-controls="collapseA"> <i class="fa fa-map"
                                                        aria-hidden="false"></i>
                                                    Quản lý bộ lọc phụ kiện
                                                </button>
                                            </h5>
                                        </div>
                                        <div id="collapseA" class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                            aria-labelledby="headingSEO" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="table-wrapper p-5 background-parameter table-responsive">
                                                    <div class="text-center">
                                                        <h3>Quản lý bộ lọc phụ kiện</h3>
                                                    </div>

                                                    <table class="table table-striped table-bordered dt-responsive nowrap"
                                                        id="a_example" width="100%">
                                                        <thead>
                                                            <tr>
                                                                <th>ID</th>
                                                                <th>Tên thông số</th>
                                                                <th>Giá trị</th>
                                                                <th>Thông số cha</th>
                                                                <th>Chức năng</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($a_parameters as $key => $parameter)
                                                                <tr>
                                                                    <td>{{ $key + 1 }}</td>
                                                                    <td>{{ $parameter->name }}</td>
                                                                    <td>{{ $parameter->value }}</td>
                                                                    <td>{{ 'Không' }}</td>
                                                                    <td>
                                                                        <a href="{{ route('admin.parameter.edit', $parameter->id) }}"
                                                                            class="btn btn-info btn-sm"><i
                                                                                class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                                        <a href="{{ route('admin.parameter.delete', $parameter->id) }}"
                                                                            class="btn btn-danger btn-sm"><i
                                                                                class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                @foreach ($parameter->child as $keys => $child)
                                                                    <tr style="background: #ececec">
                                                                        <td style="background: #ececec">
                                                                            {{ $key + 1 }}.{{ $keys + 1 }}</td>
                                                                        <td>{{ $child->name }}</td>
                                                                        <td>{{ $child->value }}</td>
                                                                        <td>{{ $child->parent ? $child->parent->name : 'Không' }}
                                                                        </td>
                                                                        <td>
                                                                            <a href="{{ route('admin.parameter.edit', $child->id) }}"
                                                                                class="btn btn-info btn-sm"><i
                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                            </a>
                                                                            <a href="{{ route('admin.parameter.delete', $child->id) }}"
                                                                                class="btn btn-danger btn-sm"><i
                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            @endforeach

                                                        </tbody>
                                                    </table>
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
                                                    data-toggle="collapse" data-target="#collapsePC" aria-expanded="false"
                                                    aria-controls="collapsePC"> <i class="fa fa-map"
                                                        aria-hidden="false"></i>
                                                    Quản lý bộ lọc máy bàn
                                                </button>
                                            </h5>
                                        </div>
                                        <div id="collapsePC" class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                            aria-labelledby="headingSEO" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="table-wrapper p-5 background-parameter table-responsive">
                                                    <div class="text-center">
                                                        <h3>Quản lý bộ lọc máy bàn</h3>
                                                    </div>

                                                    <table class="table table-striped table-bordered dt-responsive nowrap"
                                                        id="p_example" width="100%">
                                                        <thead>
                                                            <tr>
                                                                <th>ID</th>
                                                                <th>Tên thông số</th>
                                                                <th>Giá trị</th>
                                                                <th>Thông số cha</th>
                                                                <th>Chức năng</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($p_parameters as $key => $parameter)
                                                                <tr>
                                                                    <td>{{ $key + 1 }}</td>
                                                                    <td>{{ $parameter->name }}</td>
                                                                    <td>{{ $parameter->value }}</td>
                                                                    <td>{{ 'Không' }}</td>
                                                                    <td>
                                                                        <a href="{{ route('admin.parameter.edit', $parameter->id) }}"
                                                                            class="btn btn-info btn-sm"><i
                                                                                class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                                        <a href="{{ route('admin.parameter.delete', $parameter->id) }}"
                                                                            class="btn btn-danger btn-sm"><i
                                                                                class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                @foreach ($parameter->child as $keys => $child)
                                                                    <tr style="background: #ececec">
                                                                        <td style="background: #ececec">
                                                                            {{ $key + 1 }}.{{ $keys + 1 }}</td>
                                                                        <td>{{ $child->name }}</td>
                                                                        <td>{{ $child->value }}</td>
                                                                        <td>{{ $child->parent ? $child->parent->name : 'Không' }}
                                                                        </td>
                                                                        <td>
                                                                            <a href="{{ route('admin.parameter.edit', $child->id) }}"
                                                                                class="btn btn-info btn-sm"><i
                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                            </a>
                                                                            <a href="{{ route('admin.parameter.delete', $child->id) }}"
                                                                                class="btn btn-danger btn-sm"><i
                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            @endforeach

                                                        </tbody>
                                                    </table>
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
                                                    data-toggle="collapse" data-target="#collapseSR" aria-expanded="false"
                                                    aria-controls="collapseSR"> <i class="fa fa-map"
                                                        aria-hidden="false"></i>
                                                    Quản lý bộ lọc màn hình máy tính
                                                </button>
                                            </h5>
                                        </div>
                                        <div id="collapseSR" class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                            aria-labelledby="headingSEO" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="table-wrapper p-5 background-parameter table-responsive">
                                                    <div class="text-center">
                                                        <h3>Quản lý bộ lọc màn hình máy tính</h3>
                                                    </div>

                                                    <table class="table table-striped table-bordered dt-responsive nowrap"
                                                        id="p_example" width="100%">
                                                        <thead>
                                                            <tr>
                                                                <th>ID</th>
                                                                <th>Tên thông số</th>
                                                                <th>Giá trị</th>
                                                                <th>Thông số cha</th>
                                                                <th>Chức năng</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($sr_parameters as $key => $parameter)
                                                                <tr>
                                                                    <td>{{ $key + 1 }}</td>
                                                                    <td>{{ $parameter->name }}</td>
                                                                    <td>{{ $parameter->value }}</td>
                                                                    <td>{{ 'Không' }}</td>
                                                                    <td>
                                                                        <a href="{{ route('admin.parameter.edit', $parameter->id) }}"
                                                                            class="btn btn-info btn-sm"><i
                                                                                class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                                        <a href="{{ route('admin.parameter.delete', $parameter->id) }}"
                                                                            class="btn btn-danger btn-sm"><i
                                                                                class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                @foreach ($parameter->child as $keys => $child)
                                                                    <tr style="background: #ececec">
                                                                        <td style="background: #ececec">
                                                                            {{ $key + 1 }}.{{ $keys + 1 }}</td>
                                                                        <td>{{ $child->name }}</td>
                                                                        <td>{{ $child->value }}</td>
                                                                        <td>{{ $child->parent ? $child->parent->name : 'Không' }}
                                                                        </td>
                                                                        <td>
                                                                            <a href="{{ route('admin.parameter.edit', $child->id) }}"
                                                                                class="btn btn-info btn-sm"><i
                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                            </a>
                                                                            <a href="{{ route('admin.parameter.delete', $child->id) }}"
                                                                                class="btn btn-danger btn-sm"><i
                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            @endforeach

                                                        </tbody>
                                                    </table>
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
                                                    data-toggle="collapse" data-target="#collapseTablet" aria-expanded="false"
                                                    aria-controls="collapseTablet"> <i class="fa fa-map"
                                                        aria-hidden="false"></i>
                                                    Quản lý bộ lọc máy tính bảng
                                                </button>
                                            </h5>
                                        </div>
                                        <div id="collapseTablet" class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                            aria-labelledby="headingSEO" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="table-wrapper p-5 background-parameter table-responsive">
                                                    <div class="text-center">
                                                        <h3>Quản lý bộ lọc máy tính bảng</h3>
                                                    </div>

                                                    <table class="table table-striped table-bordered dt-responsive nowrap"
                                                        id="t_example" width="100%">
                                                        <thead>
                                                            <tr>
                                                                <th>ID</th>
                                                                <th>Tên thông số</th>
                                                                <th>Giá trị</th>
                                                                <th>Thông số cha</th>
                                                                <th>Chức năng</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($t_parameters as $key => $parameter)
                                                                <tr>
                                                                    <td>{{ $key + 1 }}</td>
                                                                    <td>{{ $parameter->name }}</td>
                                                                    <td>{{ $parameter->value }}</td>
                                                                    <td>{{ 'Không' }}</td>
                                                                    <td>
                                                                        <a href="{{ route('admin.parameter.edit', $parameter->id) }}"
                                                                            class="btn btn-info btn-sm"><i
                                                                                class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                                        <a href="{{ route('admin.parameter.delete', $parameter->id) }}"
                                                                            class="btn btn-danger btn-sm"><i
                                                                                class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                @foreach ($parameter->child as $keys => $child)
                                                                    <tr style="background: #ececec">
                                                                        <td style="background: #ececec">
                                                                            {{ $key + 1 }}.{{ $keys + 1 }}</td>
                                                                        <td>{{ $child->name }}</td>
                                                                        <td>{{ $child->value }}</td>
                                                                        <td>{{ $child->parent ? $child->parent->name : 'Không' }}
                                                                        </td>
                                                                        <td>
                                                                            <a href="{{ route('admin.parameter.edit', $child->id) }}"
                                                                                class="btn btn-info btn-sm"><i
                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                            </a>
                                                                            <a href="{{ route('admin.parameter.delete', $child->id) }}"
                                                                                class="btn btn-danger btn-sm"><i
                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            @endforeach

                                                        </tbody>
                                                    </table>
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
                                                    data-toggle="collapse" data-target="#collapseDevice" aria-expanded="false"
                                                    aria-controls="collapseDevice"> <i class="fa fa-map"
                                                        aria-hidden="false"></i>
                                                    Quản lý bộ lọc thiết bị văn phòng
                                                </button>
                                            </h5>
                                        </div>
                                        <div id="collapseDevice" class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                            aria-labelledby="headingSEO" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="table-wrapper p-5 background-parameter table-responsive">
                                                    <div class="text-center">
                                                        <h3>Quản lý bộ lọc thiết bị văn phòng</h3>
                                                    </div>

                                                    <table class="table table-striped table-bordered dt-responsive nowrap"
                                                        id="v_example" width="100%">
                                                        <thead>
                                                            <tr>
                                                                <th>ID</th>
                                                                <th>Tên thông số</th>
                                                                <th>Giá trị</th>
                                                                <th>Thông số cha</th>
                                                                <th>Chức năng</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($v_parameters as $key => $parameter)
                                                                <tr>
                                                                    <td>{{ $key + 1 }}</td>
                                                                    <td>{{ $parameter->name }}</td>
                                                                    <td>{{ $parameter->value }}</td>
                                                                    <td>{{ 'Không' }}</td>
                                                                    <td>
                                                                        <a href="{{ route('admin.parameter.edit', $parameter->id) }}"
                                                                            class="btn btn-info btn-sm"><i
                                                                                class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                                        <a href="{{ route('admin.parameter.delete', $parameter->id) }}"
                                                                            class="btn btn-danger btn-sm"><i
                                                                                class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                @foreach ($parameter->child as $keys => $child)
                                                                    <tr style="background: #ececec">
                                                                        <td style="background: #ececec">
                                                                            {{ $key + 1 }}.{{ $keys + 1 }}</td>
                                                                        <td>{{ $child->name }}</td>
                                                                        <td>{{ $child->value }}</td>
                                                                        <td>{{ $child->parent ? $child->parent->name : 'Không' }}
                                                                        </td>
                                                                        <td>
                                                                            <a href="{{ route('admin.parameter.edit', $child->id) }}"
                                                                                class="btn btn-info btn-sm"><i
                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                            </a>
                                                                            <a href="{{ route('admin.parameter.delete', $child->id) }}"
                                                                                class="btn btn-danger btn-sm"><i
                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            @endforeach

                                                        </tbody>
                                                    </table>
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
                                                    data-toggle="collapse" data-target="#collapseSave" aria-expanded="false"
                                                    aria-controls="collapseSave"> <i class="fa fa-map"
                                                        aria-hidden="false"></i>
                                                    Quản lý bộ lọc thiết bị lưu trữ
                                                </button>
                                            </h5>
                                        </div>
                                        <div id="collapseSave" class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                            aria-labelledby="headingSEO" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="table-wrapper p-5 background-parameter table-responsive">
                                                    <div class="text-center">
                                                        <h3>Quản lý bộ lọc thiết bị lưu trữ</h3>
                                                    </div>

                                                    <table class="table table-striped table-bordered dt-responsive nowrap"
                                                        id="v_example" width="100%">
                                                        <thead>
                                                            <tr>
                                                                <th>ID</th>
                                                                <th>Tên thông số</th>
                                                                <th>Giá trị</th>
                                                                <th>Thông số cha</th>
                                                                <th>Chức năng</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($s_parameters as $key => $parameter)
                                                                <tr>
                                                                    <td>{{ $key + 1 }}</td>
                                                                    <td>{{ $parameter->name }}</td>
                                                                    <td>{{ $parameter->value }}</td>
                                                                    <td>{{ 'Không' }}</td>
                                                                    <td>
                                                                        <a href="{{ route('admin.parameter.edit', $parameter->id) }}"
                                                                            class="btn btn-info btn-sm"><i
                                                                                class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                                        <a href="{{ route('admin.parameter.delete', $parameter->id) }}"
                                                                            class="btn btn-danger btn-sm"><i
                                                                                class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                @foreach ($parameter->child as $keys => $child)
                                                                    <tr style="background: #ececec">
                                                                        <td style="background: #ececec">
                                                                            {{ $key + 1 }}.{{ $keys + 1 }}</td>
                                                                        <td>{{ $child->name }}</td>
                                                                        <td>{{ $child->value }}</td>
                                                                        <td>{{ $child->parent ? $child->parent->name : 'Không' }}
                                                                        </td>
                                                                        <td>
                                                                            <a href="{{ route('admin.parameter.edit', $child->id) }}"
                                                                                class="btn btn-info btn-sm"><i
                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                            </a>
                                                                            <a href="{{ route('admin.parameter.delete', $child->id) }}"
                                                                                class="btn btn-danger btn-sm"><i
                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            @endforeach

                                                        </tbody>
                                                    </table>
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
                                                    data-toggle="collapse" data-target="#collapseNetwork" aria-expanded="false"
                                                    aria-controls="collapseNetwork"> <i class="fa fa-map"
                                                        aria-hidden="false"></i>
                                                    Quản lý bộ lọc thiết bị mạng
                                                </button>
                                            </h5>
                                        </div>
                                        <div id="collapseNetwork" class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                            aria-labelledby="headingSEO" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="table-wrapper p-5 background-parameter table-responsive">
                                                    <div class="text-center">
                                                        <h3>Quản lý bộ lọc thiết bị mạng</h3>
                                                    </div>

                                                    <table class="table table-striped table-bordered dt-responsive nowrap"
                                                        id="v_example" width="100%">
                                                        <thead>
                                                            <tr>
                                                                <th>ID</th>
                                                                <th>Tên thông số</th>
                                                                <th>Giá trị</th>
                                                                <th>Thông số cha</th>
                                                                <th>Chức năng</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($n_parameters as $key => $parameter)
                                                                <tr>
                                                                    <td>{{ $key + 1 }}</td>
                                                                    <td>{{ $parameter->name }}</td>
                                                                    <td>{{ $parameter->value }}</td>
                                                                    <td>{{ 'Không' }}</td>
                                                                    <td>
                                                                        <a href="{{ route('admin.parameter.edit', $parameter->id) }}"
                                                                            class="btn btn-info btn-sm"><i
                                                                                class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                                        <a href="{{ route('admin.parameter.delete', $parameter->id) }}"
                                                                            class="btn btn-danger btn-sm"><i
                                                                                class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                @foreach ($parameter->child as $keys => $child)
                                                                    <tr style="background: #ececec">
                                                                        <td style="background: #ececec">
                                                                            {{ $key + 1 }}.{{ $keys + 1 }}</td>
                                                                        <td>{{ $child->name }}</td>
                                                                        <td>{{ $child->value }}</td>
                                                                        <td>{{ $child->parent ? $child->parent->name : 'Không' }}
                                                                        </td>
                                                                        <td>
                                                                            <a href="{{ route('admin.parameter.edit', $child->id) }}"
                                                                                class="btn btn-info btn-sm"><i
                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                            </a>
                                                                            <a href="{{ route('admin.parameter.delete', $child->id) }}"
                                                                                class="btn btn-danger btn-sm"><i
                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            @endforeach

                                                        </tbody>
                                                    </table>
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
                                                    data-toggle="collapse" data-target="#collapseLLaptop" aria-expanded="false"
                                                    aria-controls="collapseLLaptop"> <i class="fa fa-map"
                                                        aria-hidden="false"></i>
                                                    Quản lý bộ lọc linh kiện laptop
                                                </button>
                                            </h5>
                                        </div>
                                        <div id="collapseLLaptop" class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                            aria-labelledby="headingSEO" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="table-wrapper p-5 background-parameter table-responsive">
                                                    <div class="text-center">
                                                        <h3>Quản lý bộ lọc linh kiện laptop</h3>
                                                    </div>

                                                    <table class="table table-striped table-bordered dt-responsive nowrap"
                                                        id="v_example" width="100%">
                                                        <thead>
                                                            <tr>
                                                                <th>ID</th>
                                                                <th>Tên thông số</th>
                                                                <th>Giá trị</th>
                                                                <th>Thông số cha</th>
                                                                <th>Chức năng</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($ll_parameters as $key => $parameter)
                                                                <tr>
                                                                    <td>{{ $key + 1 }}</td>
                                                                    <td>{{ $parameter->name }}</td>
                                                                    <td>{{ $parameter->value }}</td>
                                                                    <td>{{ 'Không' }}</td>
                                                                    <td>
                                                                        <a href="{{ route('admin.parameter.edit', $parameter->id) }}"
                                                                            class="btn btn-info btn-sm"><i
                                                                                class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                                        <a href="{{ route('admin.parameter.delete', $parameter->id) }}"
                                                                            class="btn btn-danger btn-sm"><i
                                                                                class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                @foreach ($parameter->child as $keys => $child)
                                                                    <tr style="background: #ececec">
                                                                        <td style="background: #ececec">
                                                                            {{ $key + 1 }}.{{ $keys + 1 }}</td>
                                                                        <td>{{ $child->name }}</td>
                                                                        <td>{{ $child->value }}</td>
                                                                        <td>{{ $child->parent ? $child->parent->name : 'Không' }}
                                                                        </td>
                                                                        <td>
                                                                            <a href="{{ route('admin.parameter.edit', $child->id) }}"
                                                                                class="btn btn-info btn-sm"><i
                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                            </a>
                                                                            <a href="{{ route('admin.parameter.delete', $child->id) }}"
                                                                                class="btn btn-danger btn-sm"><i
                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            @endforeach

                                                        </tbody>
                                                    </table>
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
                                                    data-toggle="collapse" data-target="#collapseLPC" aria-expanded="false"
                                                    aria-controls="collapseLPC"> <i class="fa fa-map"
                                                        aria-hidden="false"></i>
                                                    Quản lý bộ lọc linh kiện PC
                                                </button>
                                            </h5>
                                        </div>
                                        <div id="collapseLPC" class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                            aria-labelledby="headingSEO" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="table-wrapper p-5 background-parameter table-responsive">
                                                    <div class="text-center">
                                                        <h3>Quản lý bộ lọc linh kiện PC</h3>
                                                    </div>

                                                    <table class="table table-striped table-bordered dt-responsive nowrap"
                                                        id="v_example" width="100%">
                                                        <thead>
                                                            <tr>
                                                                <th>ID</th>
                                                                <th>Tên thông số</th>
                                                                <th>Giá trị</th>
                                                                <th>Thông số cha</th>
                                                                <th>Chức năng</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($lp_parameters as $key => $parameter)
                                                                <tr>
                                                                    <td>{{ $key + 1 }}</td>
                                                                    <td>{{ $parameter->name }}</td>
                                                                    <td>{{ $parameter->value }}</td>
                                                                    <td>{{ 'Không' }}</td>
                                                                    <td>
                                                                        <a href="{{ route('admin.parameter.edit', $parameter->id) }}"
                                                                            class="btn btn-info btn-sm"><i
                                                                                class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                                        <a href="{{ route('admin.parameter.delete', $parameter->id) }}"
                                                                            class="btn btn-danger btn-sm"><i
                                                                                class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                @foreach ($parameter->child as $keys => $child)
                                                                    <tr style="background: #ececec">
                                                                        <td style="background: #ececec">
                                                                            {{ $key + 1 }}.{{ $keys + 1 }}</td>
                                                                        <td>{{ $child->name }}</td>
                                                                        <td>{{ $child->value }}</td>
                                                                        <td>{{ $child->parent ? $child->parent->name : 'Không' }}
                                                                        </td>
                                                                        <td>
                                                                            <a href="{{ route('admin.parameter.edit', $child->id) }}"
                                                                                class="btn btn-info btn-sm"><i
                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                            </a>
                                                                            <a href="{{ route('admin.parameter.delete', $child->id) }}"
                                                                                class="btn btn-danger btn-sm"><i
                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            @endforeach

                                                        </tbody>
                                                    </table>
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
                                                    data-toggle="collapse" data-target="#collapseSoft" aria-expanded="false"
                                                    aria-controls="collapseSoft"> <i class="fa fa-map"
                                                        aria-hidden="false"></i>
                                                    Quản lý bộ lọc phần mềm
                                                </button>
                                            </h5>
                                        </div>
                                        <div id="collapseSoft" class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                            aria-labelledby="headingSEO" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="table-wrapper p-5 background-parameter table-responsive">
                                                    <div class="text-center">
                                                        <h3>Quản lý bộ lọc phần mềm</h3>
                                                    </div>

                                                    <table class="table table-striped table-bordered dt-responsive nowrap"
                                                        id="v_example" width="100%">
                                                        <thead>
                                                            <tr>
                                                                <th>ID</th>
                                                                <th>Tên thông số</th>
                                                                <th>Giá trị</th>
                                                                <th>Thông số cha</th>
                                                                <th>Chức năng</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($s_parameters as $key => $parameter)
                                                                <tr>
                                                                    <td>{{ $key + 1 }}</td>
                                                                    <td>{{ $parameter->name }}</td>
                                                                    <td>{{ $parameter->value }}</td>
                                                                    <td>{{ 'Không' }}</td>
                                                                    <td>
                                                                        <a href="{{ route('admin.parameter.edit', $parameter->id) }}"
                                                                            class="btn btn-info btn-sm"><i
                                                                                class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                                        <a href="{{ route('admin.parameter.delete', $parameter->id) }}"
                                                                            class="btn btn-danger btn-sm"><i
                                                                                class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                @foreach ($parameter->child as $keys => $child)
                                                                    <tr style="background: #ececec">
                                                                        <td style="background: #ececec">
                                                                            {{ $key + 1 }}.{{ $keys + 1 }}</td>
                                                                        <td>{{ $child->name }}</td>
                                                                        <td>{{ $child->value }}</td>
                                                                        <td>{{ $child->parent ? $child->parent->name : 'Không' }}
                                                                        </td>
                                                                        <td>
                                                                            <a href="{{ route('admin.parameter.edit', $child->id) }}"
                                                                                class="btn btn-info btn-sm"><i
                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                            </a>
                                                                            <a href="{{ route('admin.parameter.delete', $child->id) }}"
                                                                                class="btn btn-danger btn-sm"><i
                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            @endforeach

                                                        </tbody>
                                                    </table>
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
                                                    data-toggle="collapse" data-target="#collapseSmartWatch" aria-expanded="false"
                                                    aria-controls="collapseSmartWatch"> <i class="fa fa-map"
                                                        aria-hidden="false"></i>
                                                    Quản lý bộ lọc đồng hồ
                                                </button>
                                            </h5>
                                        </div>
                                        <div id="collapseSmartWatch" class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                            aria-labelledby="headingSEO" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="table-wrapper p-5 background-parameter table-responsive">
                                                    <div class="text-center">
                                                        <h3>Quản lý bộ lọc đồng hồ</h3>
                                                    </div>

                                                    <table class="table table-striped table-bordered dt-responsive nowrap"
                                                        id="v_example" width="100%">
                                                        <thead>
                                                            <tr>
                                                                <th>ID</th>
                                                                <th>Tên thông số</th>
                                                                <th>Giá trị</th>
                                                                <th>Thông số cha</th>
                                                                <th>Chức năng</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($sw_parameters as $key => $parameter)
                                                                <tr>
                                                                    <td>{{ $key + 1 }}</td>
                                                                    <td>{{ $parameter->name }}</td>
                                                                    <td>{{ $parameter->value }}</td>
                                                                    <td>{{ 'Không' }}</td>
                                                                    <td>
                                                                        <a href="{{ route('admin.parameter.edit', $parameter->id) }}"
                                                                            class="btn btn-info btn-sm"><i
                                                                                class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                                        <a href="{{ route('admin.parameter.delete', $parameter->id) }}"
                                                                            class="btn btn-danger btn-sm"><i
                                                                                class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                @foreach ($parameter->child as $keys => $child)
                                                                    <tr style="background: #ececec">
                                                                        <td style="background: #ececec">
                                                                            {{ $key + 1 }}.{{ $keys + 1 }}</td>
                                                                        <td>{{ $child->name }}</td>
                                                                        <td>{{ $child->value }}</td>
                                                                        <td>{{ $child->parent ? $child->parent->name : 'Không' }}
                                                                        </td>
                                                                        <td>
                                                                            <a href="{{ route('admin.parameter.edit', $child->id) }}"
                                                                                class="btn btn-info btn-sm"><i
                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                            </a>
                                                                            <a href="{{ route('admin.parameter.delete', $child->id) }}"
                                                                                class="btn btn-danger btn-sm"><i
                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            @endforeach

                                                        </tbody>
                                                    </table>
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
                                                    data-toggle="collapse" data-target="#collapseMobile" aria-expanded="false"
                                                    aria-controls="collapseMobile"> <i class="fa fa-map"
                                                        aria-hidden="false"></i>
                                                    Quản lý bộ lọc điện thoại
                                                </button>
                                            </h5>
                                        </div>
                                        <div id="collapseMobile" class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                            aria-labelledby="headingSEO" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="table-wrapper p-5 background-parameter table-responsive">
                                                    <div class="text-center">
                                                        <h3>Quản lý bộ lọc điện thoại</h3>
                                                    </div>

                                                    <table class="table table-striped table-bordered dt-responsive nowrap"
                                                        id="v_example" width="100%">
                                                        <thead>
                                                            <tr>
                                                                <th>ID</th>
                                                                <th>Tên thông số</th>
                                                                <th>Giá trị</th>
                                                                <th>Thông số cha</th>
                                                                <th>Chức năng</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($m_parameters as $key => $parameter)
                                                                <tr>
                                                                    <td>{{ $key + 1 }}</td>
                                                                    <td>{{ $parameter->name }}</td>
                                                                    <td>{{ $parameter->value }}</td>
                                                                    <td>{{ 'Không' }}</td>
                                                                    <td>
                                                                        <a href="{{ route('admin.parameter.edit', $parameter->id) }}"
                                                                            class="btn btn-info btn-sm"><i
                                                                                class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                                        <a href="{{ route('admin.parameter.delete', $parameter->id) }}"
                                                                            class="btn btn-danger btn-sm"><i
                                                                                class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                @foreach ($parameter->child as $keys => $child)
                                                                    <tr style="background: #ececec">
                                                                        <td style="background: #ececec">
                                                                            {{ $key + 1 }}.{{ $keys + 1 }}</td>
                                                                        <td>{{ $child->name }}</td>
                                                                        <td>{{ $child->value }}</td>
                                                                        <td>{{ $child->parent ? $child->parent->name : 'Không' }}
                                                                        </td>
                                                                        <td>
                                                                            <a href="{{ route('admin.parameter.edit', $child->id) }}"
                                                                                class="btn btn-info btn-sm"><i
                                                                                    class="feather icon-edit"></i>&nbsp;Sửa
                                                                            </a>
                                                                            <a href="{{ route('admin.parameter.delete', $child->id) }}"
                                                                                class="btn btn-danger btn-sm"><i
                                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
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
            
        });
        $('.position').blur(function() {
                id = this.id;
                position = this.value;

                $.ajax({
                    url: "{{ route('admin.parameter.position') }}",
                    type: 'GET',
                    cache: false,
                    data: {
                        position: position,
                        id: id,
                    },
                    success: function(data) {
                        console.log('success')
                        var x = document.getElementById("toast")
                        x.className = "show";
                        setTimeout(function() {
                            x.className = x.className.replace("show", "");
                        }, 3000);
                        $('#result-' + id).html(data);
                        $('#result-' + id).show();
                    },
                    error: function() {
                        alert("Có lỗi");
                    }
                });
                return false;
            });
    </script>
@endsection
