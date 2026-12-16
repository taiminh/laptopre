@extends('templates.admin.master')
@section('content')
<style>
    .bl-page { font-size: 14px; color: #1e293b; }
    .bl-card { border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04); }
    .bl-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; padding: 16px 20px; border-bottom: 1px solid #e2e8f0; background: #fff; border-radius: 12px 12px 0 0;
    }
    .bl-head h4 { font-size: 18px; font-weight: 700; color: #0f172a; margin: 0 0 6px; }
    .bl-pills { display: flex; flex-wrap: wrap; gap: 6px; }
    .bl-pill {
        display: inline-flex; align-items: center; gap: 5px; padding: 4px 11px; border-radius: 999px;
        font-size: 13px; font-weight: 600; border: 1px solid #e2e8f0; background: #f8fafc; color: #334155; text-decoration: none;
    }
    .bl-pill:hover { background: #eff6ff; border-color: #93c5fd; color: #1d4ed8; text-decoration: none; }
    .bl-pill.is-active { background: #1d4ed8; border-color: #1d4ed8; color: #fff; }
    .bl-pill.is-en { background: #eef2ff; border-color: #c7d2fe; color: #4338ca; }
    .bl-pill.is-en.is-active { background: #4338ca; border-color: #4338ca; color: #fff; }
    .bl-page table.dataTable td a:not(.btn) { color: #1d4ed8; }
    .bl-page table.dataTable td i { font-size: 13px; }
    .bl-title-vi { font-size: 14.5px; font-weight: 700; color: #0f172a; line-height: 1.38; }
    .bl-title-en { font-size: 13px; color: #4338ca; margin-top: 3px; line-height: 1.35; }
    .bl-badge-en { display: inline-flex; align-items: center; gap: 4px; padding: 3px 9px; border-radius: 6px; font-size: 12.5px; font-weight: 600; background: #eef2ff; color: #4338ca; }
    .bl-badge-miss { display: inline-flex; align-items: center; gap: 4px; padding: 3px 9px; border-radius: 6px; font-size: 12.5px; font-weight: 600; background: #f1f5f9; color: #64748b; }
</style>

@php
    $enFilter = request()->get('en_filter', '');
    $totalBlogs = $totalBlogs ?? $blogs->count();
    $enBlogCount = $enBlogCount ?? 0;
    $missingEnCount = max(0, $totalBlogs - $enBlogCount);
@endphp

<div class="pcoded-main-container bl-page">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <ul class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                            <li class="breadcrumb-item">Quản lý tin tức (VI / EN)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                <div class="card bl-card">
                    <div class="bl-head">
                        <div>
                            <h4>Quản lý tin tức (VI / EN)</h4>
                            <div class="bl-pills">
                                <a href="{{ route('admin.blog.index') }}" class="bl-pill {{ $enFilter === '' ? 'is-active' : '' }}">
                                    Tất cả ({{ number_format($totalBlogs) }})
                                </a>
                                <a href="{{ route('admin.blog.index', ['en_filter' => 'has_en']) }}" class="bl-pill is-en {{ $enFilter === 'has_en' ? 'is-active' : '' }}">
                                    <i class="fas fa-globe"></i> Đã có EN ({{ number_format($enBlogCount) }})
                                </a>
                                <a href="{{ route('admin.blog.index', ['en_filter' => 'missing_en']) }}" class="bl-pill {{ $enFilter === 'missing_en' ? 'is-active' : '' }}">
                                    Chưa dịch EN ({{ number_format($missingEnCount) }})
                                </a>
                            </div>
                        </div>
                        <a href="{{ route('admin.blog.add') }}" class="btn btn-success font-weight-bold" style="font-size: 14px;">
                            <i class="fas fa-plus-circle mr-1"></i> Thêm bài viết mới
                        </a>
                    </div>

                    <div class="card-body">
                        @include('errors.msg')
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" style="width:100%" id="example">
                                <thead>
                                    <tr>
                                        <th style="width: 55px;">ID</th>
                                        <th>Tiêu đề bài viết (VI / EN)</th>
                                        <th style="width: 150px;">Danh mục</th>
                                        <th style="width: 135px;">Tiếng Anh (EN)</th>
                                        <th style="width: 95px;">Hiển thị</th>
                                        <th style="width: 145px;">Chức năng</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($blogs as $blog)
                                        <tr>
                                            <td>#{{ $blog->id }}</td>
                                            <td style="white-space: normal; min-width: 280px;">
                                                <div class="bl-title-vi">🇻🇳 {{ $blog->title }}</div>
                                                @if (!empty($blog->en_title))
                                                    <div class="bl-title-en">🇬🇧 {{ $blog->en_title }}</div>
                                                @endif
                                            </td>
                                            <td>{{ optional($blog->category)->name ?: '—' }}</td>
                                            <td>
                                                @if (!empty($blog->has_en))
                                                    <a href="{{ route('admin.blog.edit', $blog->id) }}#tab-en" class="bl-badge-en">
                                                        <i class="fas fa-check-circle"></i> Đã có EN
                                                    </a>
                                                @else
                                                    <a href="{{ route('admin.blog.edit', $blog->id) }}#tab-en" class="bl-badge-miss">
                                                        Chưa dịch EN
                                                    </a>
                                                @endif
                                            </td>
                                            <td class="text-center" id="result-{{ $blog->id }}">
                                                <a href="javascript:void(0)" onclick="return getActive({{ $blog->id }})">
                                                    <img src="/templates/admin/dist/assets/images/{{ $blog->active ? 'active.png' : 'deactive.png' }}" />
                                                </a>
                                            </td>
                                            <td>
                                                <a href="{{ route('admin.blog.edit', $blog->id) }}" class="btn btn-info btn-sm">
                                                    <i class="feather icon-edit"></i> Sửa
                                                </a>
                                                @if (auth()->user()->isAdminOrSuper())
                                                    <a onclick="return confirm('Bạn có chắc muốn xóa bài viết #{{ $blog->id }} không?')"
                                                       href="{{ route('admin.blog.delete', $blog->id) }}" class="btn btn-danger btn-sm">
                                                        <i class="feather icon-trash-2"></i> Xoá
                                                    </a>
                                                @endif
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

<script>
$(document).ready(function() {
    $('#example').DataTable({
        order: [[0, 'desc']],
        pageLength: 25
    });
});
function getActive(id) {
    $.ajax({
        url: "{{ route('admin.blog.active') }}",
        type: 'GET',
        cache: false,
        data: { id: id },
        success: function(data) {
            $('#result-' + id).html(data);
        },
        error: function() {
            alert("Có lỗi khi cập nhật trạng thái");
        }
    });
    return false;
}
</script>
@endsection
