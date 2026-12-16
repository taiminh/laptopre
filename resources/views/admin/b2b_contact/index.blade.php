@extends('templates.admin.master')
@section('content')

    <div class="pcoded-main-container">
        <div class="pcoded-content">
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <div class="page-header-title">
                                <h5 class="m-b-10">Quản lý liên hệ B2B</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                                <li class="breadcrumb-item">Liên hệ B2B</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            {{-- THỐNG KÊ NHANH --}}
            <div class="row">
                <div class="col-md-4">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h6 class="text-white">Tổng liên hệ</h6>
                            <h3 class="mb-0 text-white">{{ $stats['total'] }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <h6 class="text-white">Chưa liên hệ</h6>
                            <h3 class="mb-0 text-white">{{ $stats['new'] }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h6 class="text-white">Đã liên hệ</h6>
                            <h3 class="mb-0 text-white">{{ $stats['contacted'] }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5>Danh sách liên hệ từ form B2B</h5>
                        </div>
                        <div class="card-body">
                            @include('errors.msg')

                            {{-- BỘ LỌC --}}
                            <form method="GET" action="{{ route('admin.b2b_contact.index') }}" class="mb-3">
                                <div class="row">
                                    <div class="col-md-3">
                                        <input type="text" name="keyword" value="{{ $filters['keyword'] ?? '' }}"
                                               class="form-control" placeholder="Tên, SĐT, email, công ty, MST...">
                                    </div>
                                    <div class="col-md-2">
                                        <select name="status" class="form-control">
                                            <option value="">-- Tất cả trạng thái --</option>
                                            <option value="new"       {{ ($filters['status'] ?? '') == 'new' ? 'selected' : '' }}>Chưa liên hệ</option>
                                            <option value="contacted" {{ ($filters['status'] ?? '') == 'contacted' ? 'selected' : '' }}>Đã liên hệ</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" class="form-control">
                                    </div>
                                    <div class="col-md-2">
                                        <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" class="form-control">
                                    </div>
                                    <div class="col-md-3">
                                        <button type="submit" class="btn btn-primary"><i class="feather icon-search"></i> Lọc</button>
                                        <a href="{{ route('admin.b2b_contact.index') }}" class="btn btn-secondary">Reset</a>
                                    </div>
                                </div>
                            </form>

                            <div class="table-wrapper">
                                <table class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                                    <thead>
                                        <tr>
                                            <th width="50">ID</th>
                                            <th>Người liên hệ</th>
                                            <th>Công ty / MST</th>
                                            <th>Sản phẩm quan tâm</th>
                                            <th>Ngày gửi</th>
                                            <th>Trạng thái</th>
                                            <th width="180">Chức năng</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($contacts as $key => $c)
                                            @php
                                                $st = $statuses[$c->status] ?? ['label' => $c->status, 'color' => 'secondary', 'icon' => 'fa-question'];
                                                
                                                // Xử lý decode JSON an toàn (Chống Double-encode)
                                                $products = [];
                                                if (!empty($c->products_json)) {
                                                    $products = is_string($c->products_json) ? json_decode($c->products_json, true) : $c->products_json;
                                                    if (is_string($products)) {
                                                        $products = json_decode($products, true);
                                                    }
                                                    if (!is_array($products)) {
                                                        $products = [];
                                                    }
                                                }
                                            @endphp
                                            <tr id="b2b-row-{{ $c->id }}">
                                                <td>{{ $contacts->firstItem() + $key }}</td>
                                                <td>
                                                    <strong>{{ $c->name }}</strong>
                                                    @if($c->gender) <small class="text-muted">({{ $c->gender }})</small> @endif
                                                    <br>
                                                    <i class="fa fa-phone text-primary"></i> <a class="text-primary" href="tel:{{ $c->phone }}">{{ $c->phone }}</a>
                                                    @if($c->email)
                                                        <br><small><i class="fa fa-envelope"></i> {{ $c->email }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    <strong>{{ $c->company ?: '—' }}</strong>
                                                    @if($c->masothue)
                                                        <br><small>MST: {{ $c->masothue }}</small>
                                                    @endif
                                                </td>
                                                
                                                <!-- CỘT SẢN PHẨM QUAN TÂM ĐÃ ĐƯỢC FIX -->
                                                <td>
                                                    @if(count($products) > 0)
                                                        <ul class="pl-3 mb-0" style="list-style-type: circle;">
                                                            @foreach(array_slice($products, 0, 3) as $p)
                                                                <li style="margin-bottom: 4px; line-height: 1.4;">
                                                                    <small>
                                                                        @if(!empty($p['url']))
                                                                            <a href="{{ $p['url'] }}" target="_blank" style="color: #0159a0; font-weight: 500;" title="{{ $p['name'] ?? '' }}">
                                                                                {{ \Illuminate\Support\Str::limit($p['name'] ?? '—', 50) }}
                                                                            </a>
                                                                        @else
                                                                            <span style="font-weight: 500;">{{ \Illuminate\Support\Str::limit($p['name'] ?? '—', 50) }}</span>
                                                                        @endif
                                                                        
                                                                        @if(isset($p['qty']))
                                                                            <span class="badge badge-info ml-1">x{{ $p['qty'] }}</span>
                                                                        @endif
                                                                    </small>
                                                                </li>
                                                            @endforeach
                                                            
                                                            @if(count($products) > 3)
                                                                <li><small class="text-danger font-italic">... và {{ count($products) - 3 }} sản phẩm khác</small></li>
                                                            @endif
                                                        </ul>
                                                    @else
                                                        <span class="text-muted font-italic">— Khách yêu cầu tư vấn chung —</span>
                                                    @endif
                                                </td>
                                                <td>{{ $c->created_at->format('d/m/Y H:i') }}</td>
                                                <td>
                                                    <span id="b2b-status-{{ $c->id }}"
                                                          class="badge badge-{{ $st['color'] }}"
                                                          style="font-size:12px;padding:6px 10px;">
                                                        <i class="fa {{ $st['icon'] }}"></i> {{ $st['label'] }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="{{ route('admin.b2b_contact.show', $c->id) }}" class="btn btn-info btn-sm">
                                                        <i class="feather icon-eye"></i> Xem
                                                    </a>
                                                    <button type="button" class="btn btn-{{ $st['color'] }} btn-sm"
                                                            onclick="toggleB2BStatus({{ $c->id }})">
                                                        <i class="fa {{ $st['icon'] }}"></i>
                                                    </button>
                                                    <a href="{{ route('admin.b2b_contact.destroy', $c->id) }}"
                                                       onclick="return confirm('Xóa liên hệ này?')"
                                                       class="btn btn-danger btn-sm">
                                                        <i class="feather icon-trash-2"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="7" class="text-center text-muted">Chưa có liên hệ B2B nào.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                {{ $contacts->appends(request()->all())->links() }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>
    const ROUTE_TOGGLE = "{{ route('admin.b2b_contact.toggle_status') }}";
    const CSRF = "{{ csrf_token() }}";

    function toggleB2BStatus(id) {
        if (!confirm('Đổi trạng thái liên hệ này?')) return;

        $.ajax({
            url: ROUTE_TOGGLE,
            type: 'POST',
            data: { _token: CSRF, id: id },
            success: function(res) {
                if (!res.success) { alert(res.message); return; }

                const badge = $('#b2b-status-' + id);
                badge.removeClass().addClass('badge badge-' + res.color)
                     .attr('style', 'font-size:12px; padding:6px 10px;')
                     .html('<i class="fa ' + res.icon + '"></i> ' + res.label);

                // Đổi màu nút toggle
                const btn = badge.closest('tr').find('button.btn-info, button.btn-danger, button.btn-success');
                btn.removeClass('btn-info btn-danger btn-success').addClass('btn-' + res.color)
                   .html('<i class="fa ' + res.icon + '"></i>');

                toastr.success(res.message);
            },
            error: function() { alert('Lỗi kết nối máy chủ'); }
        });
    }
</script>
@endsection