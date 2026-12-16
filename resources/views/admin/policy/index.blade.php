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
                                <h5 class="m-b-10">Quản lý câu hỏi & điều khoản (VI / EN)</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                                <li class="breadcrumb-item">Câu hỏi & điều khoản</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <!-- [ breadcrumb ] end -->

            @php
                $catLookup = isset($categoryMap) ? $categoryMap : $categories->keyBy('id');
            @endphp

            <div class="row">
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5>Quản lý Chính sách & Cây danh mục Đa ngôn ngữ</h5>
                            <div class="card-header-right">
                                <div class="btn-group card-option">
                                    <button type="button" class="btn dropdown-toggle btn-icon" data-toggle="dropdown"
                                        aria-haspopup="true" aria-expanded="false">
                                        <i class="feather icon-more-horizontal"></i>
                                    </button>
                                    <ul class="list-unstyled card-option dropdown-menu dropdown-menu-right">
                                        <li class="dropdown-item full-card"><a href="#!"><span><i class="feather icon-maximize"></i>Full màn hình</span><span style="display:none"><i class="feather icon-minimize"></i> Thu nhỏ</span></a></li>
                                        <li class="dropdown-item minimize-card"><a href="#!"><span><i class="feather icon-minus"></i> Thu gọn</span><span style="display:none"><i class="feather icon-plus"></i> Mở rộng</span></a></li>
                                        <li class="dropdown-item reload-card"><a href="#!"><i class="feather icon-refresh-cw"></i> Tải lại</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <div class="card-body">
                            @include('errors.msg')

                            <div class="container-fluid px-0">
                                <!-- KHỐI 1: DANH SÁCH BÀI VIẾT CHÍNH SÁCH / FAQ -->
                                <div id="accordionPolicies" class="mb-4">
                                    <div class="card mb-0 border">
                                        <div class="card-header bg-light" id="headingPolicies">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap">
                                                <h5 class="mb-0">
                                                    <button class="btn btn-link btn-collapse font-weight-bold text-dark p-0"
                                                        data-toggle="collapse" data-target="#collapseLaptop"
                                                        aria-expanded="true" aria-controls="collapseLaptop">
                                                        <i class="fa fa-file-alt text-primary mr-1"></i>
                                                        1. Quản lý bài viết Chính sách / FAQ ({{ $policies->count() }} bài)
                                                    </button>
                                                </h5>
                                                <a href="{{ route('admin.policy.create') }}" class="btn btn-success btn-sm">
                                                    <i class="fas fa-plus-circle"></i> Thêm mới chính sách
                                                </a>
                                            </div>
                                        </div>

                                        <div id="collapseLaptop" class="collapse show" aria-labelledby="headingPolicies">
                                            <div class="card-body">
                                                <div class="table-responsive">
                                                    <table class="table table-striped table-bordered" id="example" style="width:100%">
                                                        <thead>
                                                            <tr>
                                                                <th style="width:55px;">ID</th>
                                                                <th style="width:65px;">Thứ tự</th>
                                                                <th>Câu hỏi (Tiếng Việt / Tiếng Anh)</th>
                                                                <th>Danh mục</th>
                                                                <th style="width:95px;">Trạng thái VI</th>
                                                                <th style="width:130px;">Tiếng Anh (EN)</th>
                                                                <th style="width:145px;">Tác vụ</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($policies as $policy)
                                                                <tr>
                                                                    <td>{{ $policy->id }}</td>
                                                                    <td>{{ $policy->position }}</td>
                                                                    <td style="white-space:normal; min-width:260px;">
                                                                        <div class="font-weight-bold text-dark">🇻🇳 {{ $policy->question }}</div>
                                                                        @if(!empty($policy->question_en))
                                                                            <div class="small text-primary mt-1">🇬🇧 {{ $policy->question_en }}</div>
                                                                        @endif
                                                                    </td>
                                                                    <td style="white-space:normal;">
                                                                        @if(!empty($policy->category_id) && isset($catLookup[$policy->category_id]))
                                                                            <span class="badge badge-light border">{{ $catLookup[$policy->category_id]->name }}</span>
                                                                        @else
                                                                            <span class="text-muted small">—</span>
                                                                        @endif
                                                                    </td>
                                                                    <td>
                                                                        @if($policy->type == 'active')
                                                                            <span class="badge badge-success">Hiện</span>
                                                                        @else
                                                                            <span class="badge badge-secondary">Ẩn</span>
                                                                        @endif
                                                                    </td>
                                                                    <td>
                                                                        @if(!empty($policy->is_en) && (!empty($policy->question_en) || !empty($policy->answer_en)))
                                                                            <span class="badge badge-primary">🇬🇧 Đang bật EN</span>
                                                                        @elseif(!empty($policy->question_en) || !empty($policy->answer_en))
                                                                            <span class="badge badge-warning">Đã dịch (Đang tắt)</span>
                                                                        @else
                                                                            <span class="badge badge-light border text-muted">Chưa dịch</span>
                                                                        @endif
                                                                    </td>
                                                                    <td>
                                                                        <a href="{{ route('admin.policy.edit', $policy->id) }}"
                                                                            class="btn btn-info btn-sm"><i class="feather icon-edit"></i> Sửa</a>
                                                                        <form action="{{ route('admin.policy.destroy', $policy->id) }}"
                                                                            method="post" class="d-inline"
                                                                            onsubmit="return confirm('Bạn có chắc chắn muốn xóa bài viết #{{ $policy->id }} không?');">
                                                                            @method('DELETE')
                                                                            @csrf
                                                                            <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                                                        </form>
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

                                <!-- KHỐI 2: QUẢN LÝ CÂY DANH MỤC CHÍNH SÁCH (VI / EN) -->
                                <div id="accordionCategories">
                                    <div class="card mb-0 border">
                                        <div class="card-header bg-light" id="headingCategories">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap">
                                                <h5 class="mb-0">
                                                    <button class="btn btn-link btn-collapse font-weight-bold text-dark p-0"
                                                        data-toggle="collapse" data-target="#collapseCat"
                                                        aria-expanded="true" aria-controls="collapseCat">
                                                        <i class="fa fa-sitemap text-success mr-1"></i>
                                                        2. Quản lý Cây danh mục Chính sách ({{ $categories->count() }} danh mục)
                                                    </button>
                                                </h5>
                                                <a href="{{ route('admin.policy.getAdd') }}" class="btn btn-success btn-sm">
                                                    <i class="fas fa-plus-circle"></i> Thêm mới danh mục
                                                </a>
                                            </div>
                                        </div>

                                        <div id="collapseCat" class="collapse show" aria-labelledby="headingCategories">
                                            <div class="card-body">
                                                <div class="table-responsive">
                                                    <table class="table table-striped table-bordered" id="example1" style="width:100%">
                                                        <thead>
                                                            <tr>
                                                                <th style="width:55px;">ID</th>
                                                                <th style="width:70px;">Thứ tự</th>
                                                                <th>Cây danh mục (Tiếng Việt)</th>
                                                                <th>Tên Tiếng Anh (English Tree)</th>
                                                                <th style="width:120px;">Menu Tiếng Anh</th>
                                                                <th style="width:145px;">Tác vụ</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($categories as $category)
                                                                <tr>
                                                                    <td>{{ $category->id }}</td>
                                                                    <td>{{ $category->position }}</td>
                                                                    <td style="white-space:normal;">
                                                                        @if(!empty($category->tree_level))
                                                                            <span class="text-muted ml-3">└──</span> {{ $category->name }}
                                                                        @else
                                                                            <strong class="text-dark">📁 {{ $category->name }}</strong>
                                                                        @endif
                                                                        @if(!empty($category->link))
                                                                            <div class="small text-muted ml-2">Link: {{ $category->link }}</div>
                                                                        @endif
                                                                    </td>
                                                                    <td style="white-space:normal;">
                                                                        @if(!empty($category->name_en))
                                                                            @if(!empty($category->tree_level))
                                                                                <span class="text-muted ml-3">└──</span> <span class="text-primary">{{ $category->name_en }}</span>
                                                                            @else
                                                                                <strong class="text-primary">📁 {{ $category->name_en }}</strong>
                                                                            @endif
                                                                        @else
                                                                            <span class="text-muted small">Chưa nhập tên EN</span>
                                                                        @endif
                                                                    </td>
                                                                    <td>
                                                                        @if(($category->is_en ?? 1) == 1)
                                                                            <span class="badge badge-primary">Hiện EN</span>
                                                                        @else
                                                                            <span class="badge badge-secondary">Ẩn EN</span>
                                                                        @endif
                                                                    </td>
                                                                    <td>
                                                                        <a href="{{ route('admin.policy.getEdit', $category->id) }}"
                                                                            class="btn btn-info btn-sm"><i class="feather icon-edit"></i> Sửa</a>
                                                                        <a href="{{ route('admin.policy.delete', $category->id) }}"
                                                                            onclick="return confirm('Bạn có chắc muốn xóa danh mục này không?');"
                                                                            class="btn btn-danger btn-sm">Xóa</a>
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
        </div>
    </div>

    <script>
        $(document).ready(function() {
            $('#example').DataTable({
                "order": [[ 0, "desc" ]],
                "pageLength": 25
            });
            $('#example1').DataTable({
                "ordering": false,
                "pageLength": 25
            });
        });
    </script>
@endsection
