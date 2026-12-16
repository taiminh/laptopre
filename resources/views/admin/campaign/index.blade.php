@extends('templates.admin.master')
@section('content')

<div class="pcoded-main-container">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <div class="page-header-title">
                            <h5 class="m-b-10">Quản lý Chương Trình Khuyến Mãi (Campaigns)</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Thêm chương trình mới</h5>
                    </div>
                    <div class="card-body">
                        @include('errors.msg')
                        @include('errors.toast')

                        <form action="{{ route('admin.campaign.store') }}" method="POST">
                            @csrf
                            <div class="row">
                                <div class="col-md-3 form-group">
                                    <label>Tên chương trình (*)</label>
                                    <input type="text" name="name" class="form-control" placeholder="Back to School 2026" required>
                                </div>
                                <div class="col-md-2 form-group">
                                    <label>Loại</label>
                                    <select name="type" class="form-control">
                                        <option value="event">Sự kiện (Lễ, Tết)</option>
                                        <option value="flash_sale">Flash Sale</option>
                                    </select>
                                </div>
                                <div class="col-md-2 form-group">
                                    <label>Bắt đầu (*)</label>
                                    <input type="datetime-local" name="start_date" class="form-control" required>
                                </div>
                                <div class="col-md-2 form-group">
                                    <label>Kết thúc (*)</label>
                                    <input type="datetime-local" name="end_date" class="form-control" required>
                                </div>
                                <div class="col-md-2 form-group">
                                    <label>Chính sách (Policy)</label>
                                    <select name="policy_id" class="form-control">
                                        <option value="">-- Chọn chính sách --</option>
                                        @foreach($policies as $pl)
                                            <option value="{{ $pl->id }}">{{ $pl->question }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-1 form-group">
                                    <label>&nbsp;</label>
                                    <button type="submit" class="btn btn-primary w-100">Thêm</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5>Danh sách Chương trình</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table" id="campaignTable">
                                <thead>
                                    <tr>
                                        <th>Tên / Slug</th>
                                        <th>Bắt đầu (Sửa nhanh)</th>
                                        <th>Kết thúc (Sửa nhanh)</th>
                                        <th>Policy</th>
                                        <th>Trạng thái</th>
                                        <th>Quản lý SP</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($campaigns as $cp)
                                    <tr>
                                        <td>
                                            <strong>{{ $cp->name }}</strong><br>
                                            <small class="text-muted">{{ $cp->slug }}</small>
                                        </td>
                                        <td>
                                            <input type="datetime-local" class="form-control ajax-input" data-id="{{ $cp->id }}" data-field="start_date" value="{{ date('Y-m-d\TH:i', strtotime($cp->start_date)) }}">
                                        </td>
                                        <td>
                                            <input type="datetime-local" class="form-control ajax-input" data-id="{{ $cp->id }}" data-field="end_date" value="{{ date('Y-m-d\TH:i', strtotime($cp->end_date)) }}">
                                        </td>
                                        <td>
                                            <select class="form-control ajax-input" data-id="{{ $cp->id }}" data-field="policy_id">
                                                <option value="">-- Trống --</option>
                                                @foreach($policies as $pl)
                                                    <option value="{{ $pl->id }}" {{ $cp->policy_id == $pl->id ? 'selected' : '' }}>{{ $pl->question }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-toggle {{ $cp->is_active ? 'btn-success' : 'btn-secondary' }}" data-id="{{ $cp->id }}" data-status="{{ $cp->is_active }}">
                                                {{ $cp->is_active ? 'Đang bật' : 'Đã tắt' }}
                                            </button>
                                        </td>
                                        <td>
                                            <a href="{{ route('admin.campaign.products', $cp->id) }}" class="btn btn-info btn-sm"><i class="feather icon-list"></i> Cấu hình SP</a>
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
    $('#campaignTable').DataTable();

    // 1. AJAX Cập nhật Text/Date/Select khi sửa trực tiếp trên bảng
    $('.ajax-input').on('blur change', function() {
        let id = $(this).data('id');
        let field = $(this).data('field');
        let value = $(this).val();

        $.ajax({
            url: "{{ route('admin.campaign.ajaxUpdateField') }}",
            type: "POST",
            data: {
                _token: '{{ csrf_token() }}',
                id: id,
                field: field,
                value: value
            },
            success: function(res) {
                var x = document.getElementById("toast");
                x.innerHTML = "Cập nhật thành công!";
                x.className = "show bg-success text-white";
                setTimeout(function(){ x.className = x.className.replace("show", ""); }, 3000);
            }
        });
    });

    // 2. AJAX Toggle Active/Deactive
    $('.btn-toggle').click(function() {
        let btn = $(this);
        let id = btn.data('id');
        let currentStatus = btn.data('status');
        let newStatus = currentStatus == 1 ? 0 : 1;

        $.ajax({
            url: "{{ route('admin.campaign.ajaxUpdateField') }}",
            type: "POST",
            data: {
                _token: '{{ csrf_token() }}',
                id: id,
                field: 'is_active',
                value: newStatus
            },
            success: function(res) {
                btn.data('status', newStatus);
                if(newStatus == 1) {
                    btn.removeClass('btn-secondary').addClass('btn-success').text('Đang bật');
                } else {
                    btn.removeClass('btn-success').addClass('btn-secondary').text('Đã tắt');
                }
            }
        });
    });
});
</script>
@endsection