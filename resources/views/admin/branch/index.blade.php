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
                                <h5 class="m-b-10">Quản lý chi nhánh</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item">Quản lý chi nhánh</li>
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
                            <h5>Quản lý chi nhánh</h5>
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
                                                    <a href="{{ route('admin.branch.create') }}"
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
                                                    <th>Câu hỏi</th>
                                                    <th>Thứ tự</th>
                                                    <th>Loại</th>
                                                    <th>Tác vụ</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($branchMarkets as $key => $branchMarket)
                                                    <tr>
                                                        <td>{{ $key + 1 }}</td>
                                                        <td>{{ $branchMarket->name }}</td>
                                                        <td>{{ $branchMarket->address }}</td>
                                                        <td>{{ $branchMarket->telesale }}</td>
                                                        <td>
                                                            <a href="{{ route('admin.branch.edit', $branchMarket->id) }}"
                                                                class="btn btn-info btn-sm"><i
                                                                    class="feather icon-edit"></i>&nbsp;Sửa </a>
                                                            <form
                                                                action="{{ route('admin.branch.destroy', $branchMarket->id) }}"
                                                                method="post" class="d-inline">
                                                                @method('DELETE')
                                                                @csrf
                                                                <input type="submit" class="btn btn-danger" value="Xóa"
                                                                    style="padding: 3px 16px;">
                                                            </form>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Câu hỏi</th>
                                                    <th>Thứ tự</th>
                                                    <th>Loại</th>
                                                    <th>Tác vụ</th>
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
