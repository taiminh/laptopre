@extends('templates.admin.master')
@section('content')
<style>
    .us-page { font-size: 14px; color: #1e293b; }
    .us-matrix {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px; margin-bottom: 16px;
    }
    .us-role-card {
        background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 11px 14px;
    }
    .us-role-card h6 { font-size: 14px; font-weight: 700; margin: 0 0 4px; color: #0f172a; }
    .us-role-card p { font-size: 12.5px; color: #475569; margin: 0; line-height: 1.4; }
    .us-page table.dataTable td a:not(.btn) { color: #1d4ed8; }
    .us-page table.dataTable td i { font-size: 13px; }
</style>

<div class="pcoded-main-container us-page">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <ul class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                            <li class="breadcrumb-item">Quản lý tài khoản &amp; Phân quyền</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                <div class="card" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px; background: #fff; border-bottom: 1px solid #e2e8f0;">
                        <div>
                            <h4 class="mb-0 font-weight-bold text-dark">Quản lý tài khoản &amp; Phân quyền (RBAC)</h4>
                        </div>
                        <div class="d-flex flex-wrap" style="gap: 8px;">
                            <a href="{{ route('admin.activity_log.index') }}" class="btn btn-outline-primary btn-sm font-weight-bold" style="font-size: 13.5px; padding: 7px 13px;">
                                <i class="fas fa-history mr-1"></i> Nhật ký thao tác (14 ngày)
                            </a>
                            <a href="{{ route('admin.user.add') }}" class="btn btn-success btn-sm font-weight-bold" style="font-size: 13.5px; padding: 7px 13px;">
                                <i class="fas fa-plus-circle mr-1"></i> Thêm tài khoản
                            </a>
                        </div>
                    </div>

                    <div class="card-body">
                        @include('errors.msg')

                        <!-- Bảng tóm tắt 5 cấp phân quyền chuẩn hóa -->
                        <div class="us-matrix">
                            <div class="us-role-card" style="border-left: 4px solid #dc2626;">
                                <h6>Super Admin (Role 0)</h6>
                                <p>Toàn quyền hệ thống + kỹ thuật/code: đa ngôn ngữ i18n, SEO &amp; Redirect, nén ảnh, cấu hình hiển thị, phân quyền RBAC &amp; xem nhật ký thao tác.</p>
                            </div>
                            <div class="us-role-card" style="border-left: 4px solid #0891b2;">
                                <h6>Admin · Vận hành (Role 3 · Non-Code)</h6>
                                <p>Quản lý toàn bộ sản phẩm, chỉnh sửa giá, tạo/sửa/xoá sản phẩm, danh mục, đơn hàng, Flash Sale, Banner, khuyến mãi, tin tức. Không vào mục kỹ thuật/code.</p>
                            </div>
                            <div class="us-role-card" style="border-left: 4px solid #2563eb;">
                                <h6>Biên tập / Đăng bài (Role 2 · Sửa nội dung)</h6>
                                <p>Thêm/sửa/copy/kéo thả sản phẩm trong hãng được giao, sửa nội dung EN, viết tin tức. Không được xoá &amp; không vào cài đặt hệ thống.</p>
                            </div>
                            <div class="us-role-card" style="border-left: 4px solid #059669;">
                                <h6>Nhân viên sửa giá (Role 2 · Sửa giá)</h6>
                                <p>Cập nhật nhanh giá, trạng thái hàng, kéo thả vị trí trong hãng được giao. Không sửa bài viết chi tiết, không xoá, không vào hệ thống.</p>
                            </div>
                            <div class="us-role-card" style="border-left: 4px solid #d97706;">
                                <h6>Bán hàng / Xem đơn (Role 1)</h6>
                                <p>Xem &amp; xử lý đơn hàng, khách hàng B2C, liên hệ B2B. Chỉ xem sản phẩm (không sửa giá/nội dung, không xoá).</p>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="example" style="width: 100%">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">ID</th>
                                        <th>Họ tên</th>
                                        <th>Tên đăng nhập / Email</th>
                                        <th>Nhóm quyền</th>
                                        <th>Phạm vi hãng / danh mục</th>
                                        <th style="width: 210px;">Chức năng</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($users as $user)
                                        <tr>
                                            <td>#{{ $user->id }}</td>
                                            <td class="font-weight-bold text-dark">{{ $user->name }}</td>
                                            <td><code>{{ $user->email }}</code></td>
                                            <td>
                                                @if ((int) $user->role === 0)
                                                    <span class="badge badge-danger" style="font-size: 12.5px; padding: 5px 9px;">Super Admin</span>
                                                @elseif ((int) $user->role === 3)
                                                    <span class="badge badge-info" style="font-size: 12.5px; padding: 5px 9px;">Admin (Vận hành)</span>
                                                @elseif ((int) $user->role === 1)
                                                    <span class="badge badge-warning" style="font-size: 12.5px; padding: 5px 9px;">Bán hàng / Xem đơn</span>
                                                @elseif ((int) $user->active === 1)
                                                    <span class="badge badge-primary" style="font-size: 12.5px; padding: 5px 9px;">Biên tập / Đăng bài</span>
                                                @else
                                                    <span class="badge badge-success" style="font-size: 12.5px; padding: 5px 9px;">Nhân viên sửa giá</span>
                                                @endif
                                            </td>
                                            <td style="white-space: normal;">
                                                @if ((int) $user->role === 0)
                                                    <span class="text-muted">Toàn bộ danh mục</span>
                                                @elseif ((int) $user->role === 3)
                                                    <span class="text-muted">Toàn bộ danh mục (Non-Code)</span>
                                                @elseif ($user->brand->count())
                                                    @foreach ($user->brand as $brand)
                                                        <span class="badge badge-light border mr-1 mb-1">{{ $brand->name }}</span>
                                                    @endforeach
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                <a href="{{ route('admin.activity_log.index', ['user_id' => $user->id]) }}"
                                                   class="btn btn-outline-primary btn-sm" title="Xem nhật ký thao tác của tài khoản này">
                                                    <i class="fas fa-history"></i> Log
                                                </a>
                                                <a href="{{ route('admin.user.edit', $user->id) }}" class="btn btn-info btn-sm">
                                                    <i class="feather icon-edit"></i> Sửa
                                                </a>
                                                @if ((int) $user->id !== (int) auth()->id())
                                                    <a onclick="return confirm('Bạn có chắc muốn xóa tài khoản {{ $user->name }}?')"
                                                       href="{{ route('admin.user.delete', $user->id) }}" class="btn btn-danger btn-sm">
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
        pageLength: 25,
        order: [[0, 'asc']]
    });
});
</script>
@endsection
