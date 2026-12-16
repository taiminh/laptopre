@extends('templates.admin.master')
@section('content')

    <div class="pcoded-main-container">
        <div class="pcoded-content">
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <div class="page-header-title">
                                <h5 class="m-b-10">Chi tiết liên hệ B2B</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.b2b_contact.index') }}">Liên hệ B2B</a></li>
                                <li class="breadcrumb-item">#{{ $contact->id }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-header">
                            <h5>Thông tin liên hệ</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm table-borderless">
                                <tr><th width="140">Họ tên</th><td><strong>{{ $contact->name }}</strong></td></tr>
                                <tr><th>Giới tính</th><td>{{ $contact->gender ?: '—' }}</td></tr>
                                <tr><th>SĐT</th><td><a href="tel:{{ $contact->phone }}">{{ $contact->phone }}</a></td></tr>
                                <tr><th>Email</th><td>{{ $contact->email ?: '—' }}</td></tr>
                                <tr><th>Công ty</th><td>{{ $contact->company ?: '—' }}</td></tr>
                                <tr><th>MST</th><td>{{ $contact->masothue ?: '—' }}</td></tr>
                                <tr><th>Ngày gửi</th><td>{{ $contact->created_at->format('d/m/Y H:i') }}</td></tr>
                                <tr>
                                    <th>Trạng thái</th>
                                    <td>
                                        <span id="b2b-status-{{ $contact->id }}"
                                              class="badge badge-{{ $statuses[$contact->status]['color'] }}"
                                              style="font-size:13px; padding:8px 12px;">
                                            <i class="fa {{ $statuses[$contact->status]['icon'] }}"></i>
                                            {{ $statuses[$contact->status]['label'] }}
                                        </span>
                                    </td>
                                </tr>
                                @if($contact->note)
                                    <tr>
                                        <th>Ghi chú</th>
                                        <td><em class="text-danger">{{ $contact->note }}</em></td>
                                    </tr>
                                @endif
                            </table>

                            <hr>

                            <h6>Cập nhật trạng thái</h6>
                            <div class="btn-group btn-group-justified">
                                @foreach($statuses as $key => $st)
                                    <a href="javascript:void(0)"
                                       class="btn btn-{{ $key == $contact->status ? '' : 'outline-' }}{{$st['color'] }} {{ $key == $contact->status ? 'active' : '' }}"
                                       onclick="setB2BStatus({{ $contact->id }}, '{{ $key }}')">
                                        <i class="fa {{ $st['icon'] }}"></i> {{ $st['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-header">
                            <h5>Sản phẩm quan tâm</h5>
                        </div>
                        <div class="card-body">
                            @php 
                                // 1. Chuyển đổi an toàn chuỗi JSON thành Mảng (Array)
                                $products = [];
                                if (!empty($contact->products_json)) {
                                    $products = is_string($contact->products_json) ? json_decode($contact->products_json, true) : $contact->products_json;
                                    
                                    // Đề phòng trường hợp database bị Double-encode (JSON lồng JSON)
                                    if (is_string($products)) {
                                        $products = json_decode($products, true);
                                    }
                                    
                                    if (!is_array($products)) {
                                        $products = [];
                                    }
                                }
                            @endphp

                            @if(count($products) > 0)
                                <table class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th>STT</th>
                                            <th>Sản phẩm</th>
                                            <th>Số lượng</th>
                                            <th>Giá</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($products as $i => $p)
                                            <tr>
                                                <td>{{ $i + 1 }}</td>
                                                
                                                <td>
                                                    <!-- Nếu có URL thì cho phép click thẳng vào tên sản phẩm -->
                                                    @if(!empty($p['url']))
                                                        <a href="{{ $p['url'] }}" target="_blank" style="color: #0159a0; font-weight: 600; text-decoration: none;">
                                                            {{ $p['name'] ?? '—' }}
                                                        </a>
                                                    @else
                                                        {{ $p['name'] ?? '—' }}
                                                    @endif
                                                </td>
                                                
                                                <td class="text-center">
                                                    <span class="badge badge-secondary" style="font-size: 13px; padding: 5px 10px;">{{ $p['qty'] ?? 1 }}</span>
                                                </td>
                                                
                                                <!-- Giá đã có sẵn chữ VNĐ và dấu chấm từ Database nên chỉ cần in ra trực tiếp -->
                                                <td class="text-right" style="color: #d70018; font-weight: bold;">
                                                    {{ $p['price'] ?? '—' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <p class="text-muted text-center" style="font-style: italic;">Khách không để lại sản phẩm cụ thể.</p>
                            @endif
                        </div>
                        <div class="card-footer">
                            <a href="{{ route('admin.b2b_contact.index') }}" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Quay lại
                            </a>
                            <a href="{{ route('admin.b2b_contact.destroy', $contact->id) }}"
                               onclick="return confirm('Xóa liên hệ này?')"
                               class="btn btn-danger float-right">
                                <i class="feather icon-trash-2"></i> Xóa
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('js')
<script>
    const ROUTE_SET_STATUS = "{{ route('admin.b2b_contact.set_status') }}";
    const STATUSES = @json($statuses);
    const CSRF = "{{ csrf_token() }}";

    function setB2BStatus(id, status) {
        if (!confirm('Đặt trạng thái: ' + STATUSES[status].label + '?')) return;

        $.ajax({
            url: ROUTE_SET_STATUS,
            type: 'POST',
            data: { _token: CSRF, id: id, status: status },
            success: function(res) {
                if (!res.success) { alert(res.message); return; }
                location.reload();
            },
            error: function() { alert('Lỗi kết nối'); }
        });
    }
</script>
@endsection