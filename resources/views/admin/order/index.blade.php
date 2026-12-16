@extends('templates.admin.master')
@section('content')

    <div class="pcoded-main-container">
        <div class="pcoded-content">
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <div class="page-header-title">
                                <h5 class="m-b-10">Quản lý Đơn hàng</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                                <li class="breadcrumb-item">Đơn hàng</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            {{-- THỐNG KÊ NHANH[cite: 9] --}}
            <div class="row">
                <div class="col-md-4">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h6 class="text-white">Tổng số đơn</h6>
                            <h3 class="mb-0 text-white">{{ $stats['total'] }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <h6 class="text-white">Đơn mới đặt</h6>
                            <h3 class="mb-0 text-white">{{ $stats['new'] }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h6 class="text-white">Đã hoàn thành</h6>
                            <h3 class="mb-0 text-white">{{ $stats['completed'] }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5>Danh sách Đơn hàng Store</h5>
                        </div>
                        <div class="card-body">
                            @include('errors.msg')

                            {{-- BỘ LỌC[cite: 9] --}}
                            <form method="GET" action="{{ route('admin.order.index') }}" class="mb-3">
                                <div class="row">
                                    <div class="col-md-3">
                                        <input type="text" name="keyword" value="{{ $filters['keyword'] ?? '' }}"
                                               class="form-control" placeholder="Mã đơn, Tên KH, SĐT...">
                                    </div>
                                    <div class="col-md-2">
                                        <select name="status" class="form-control">
                                            <option value="">-- Tất cả trạng thái --</option>
                                            @foreach($statuses as $key => $st)
                                                <option value="{{ $key }}" {{ isset($filters['status']) && $filters['status'] == $key ? 'selected' : '' }}>
                                                    {{ $st['label'] }}
                                                </option>
                                            @endforeach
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
                                        <a href="{{ route('admin.order.index') }}" class="btn btn-secondary">Reset</a>
                                    </div>
                                </div>
                            </form>

                            <div class="table-wrapper">
                                <table class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                                    <thead>
                                        <tr>
                                            <th width="50">Mã ĐH</th>
                                            <th>Khách hàng</th>
                                            <th>Hình thức nhận</th>
                                            <th>Tổng tiền</th>
                                            <th>Ngày đặt</th>
                                            <th>Trạng thái</th>
                                            <th width="120">Chức năng</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($orders as $order)
                                            @php
                                                $st = $statuses[$order->status] ?? ['label' => 'Không rõ', 'color' => 'secondary', 'icon' => 'fa-question'];
                                            @endphp
                                            <tr>
                                                <td class="text-center"><strong>#{{ $order->id }}</strong></td>
                                                <td>
                                                    <strong>{{ $order->customer->name ?? '—' }}</strong>
                                                    <br>
                                                    <i class="fa fa-phone text-primary"></i> <a class="text-dark" href="tel:{{ $order->customer->phone_number ?? '' }}">{{ $order->customer->phone_number ?? '—' }}</a>
                                                </td>
                                                <td>
                                                    @if($order->delivery_type == 'giao-hang')
                                                        <span class="badge badge-info">Giao hàng tận nơi</span>
                                                    @else
                                                        <span class="badge badge-secondary">Nhận tại siêu thị</span>
                                                    @endif
                                                    <br><small>{{ $order->payment_method }}</small>
                                                </td>
                                                <td class="text-right">
                                                    <strong class="text-danger">{{ number_format($order->final_amount, 0, ',', '.') }} đ</strong>
                                                    @if($order->discount_amount > 0)
                                                        <br><small class="text-muted">Đã giảm: {{ number_format($order->discount_amount, 0, ',', '.') }} đ</small>
                                                    @endif
                                                </td>
                                                <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                                <td>
                                                    <span class="badge badge-{{ $st['color'] }}" style="font-size:12px;padding:6px 10px;">
                                                        <i class="fa {{ $st['icon'] }}"></i> {{ $st['label'] }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="{{ route('admin.order.show', $order->id) }}" class="btn btn-info btn-sm" title="Xem chi tiết">
                                                        <i class="feather icon-eye"></i>
                                                    </a>
                                                    <a href="{{ route('admin.order.destroy', $order->id) }}"
                                                       onclick="return confirm('Bạn có chắc chắn muốn xóa đơn hàng này?')"
                                                       class="btn btn-danger btn-sm" title="Xóa">
                                                        <i class="feather icon-trash-2"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="7" class="text-center text-muted">Không tìm thấy đơn hàng nào.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                {{ $orders->appends(request()->all())->links() }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection