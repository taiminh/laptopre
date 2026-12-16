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
                                <h5 class="m-b-10">Quản lý cài đặt</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="#">Quản lý cài đặt</a></li>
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
                            <h5>Quản lý cài đặt</h5>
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

                            <div class="container">
                                <div class="">
                                    <div class="table-wrapper">
                                        <div class="table-title">
                                            <div class="row">
                                                <div class="col-sm-6">

                                                </div>
                                                <div class="col-sm-6">
                                                    <a href="{{ route('admin.setting.create') }}"
                                                        class="btn btn-success"><i class="fas fa-plus-circle"></i> <span>
                                                            Thêm
                                                            mới</span></a>
                                                </div>
                                            </div>
                                        </div>

                                        <table class="table table-striped table-bordered dt-responsive nowrap" id="example"
                                            style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Từ khoá</th>
                                                    <th>List giá trị</th>
                                                    <th>Chức năng</th>

                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($settings as $key => $setting)
                                                    <tr>
                                                        <td>{{ $setting->id }}</td>
                                                        <td>{{ $setting->key }}</td>
                                                        <td><ul>
                                                            @foreach($setting->child as $child)
                                                            <li class="mt-1">{!! str_limit('<strong>'.$child->key.'</strong>'.' :'.$child->value, 70) !!}
                                                            <span class="ml-2"><a href="{{ route('admin.setting.edit', $child->id) }}"
                                                                class="btn btn-info btn-sm"><i
                                                                    class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                            <a href="{{ route('admin.setting.delete', $child->id) }}"
                                                                class="btn btn-danger btn-sm"><i
                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá </a></span></li>
                                                            @if(str_contains($child->key, 'banner') || str_contains($child->key, 'slide'))
                                                            <li>
                                                                <img src="{{ $child->value }}" width="50px" />
                                                            </li>
                                                            @endif
                                                            
                                                            @endforeach
                                                        </ul></td>
                                                        <td>
                                                            <a href="{{ route('admin.setting.edit', $setting->id) }}"
                                                                class="btn btn-info btn-sm"><i
                                                                    class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                            <a href="{{ route('admin.setting.delete', $setting->id) }}"
                                                                class="btn btn-danger btn-sm"><i
                                                                    class="feather icon-trash-2"></i>&nbsp;Xoá </a>
                                                        </td>
                                                    </tr>
                                                @endforeach

                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Từ khoá</th>
                                                    <th>Giá trị</th>
                                                    <th>Chức năng</th>
                                                </tr>
                                            </tfoot>
                                        </table>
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
            $('#example').DataTable({});
        });

    </script>
@endsection
