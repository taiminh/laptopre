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
                                <h5 class="m-b-10">Quản lý khách hàng (B2C)</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                                <li class="breadcrumb-item">Khách hàng</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <!-- [ breadcrumb ] end -->

            <div class="row">
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5>Danh sách khách hàng</h5>
                        </div>
                        <div class="card-body">
                            @include('errors.msg')

                            {{-- BỘ LỌC --}}
                            <form method="GET" action="{{ route('admin.store_customer.index') }}" class="mb-3">
                                <div class="row">
                                    <div class="col-md-5">
                                        <input type="text" name="keyword" value="{{ request('keyword') }}"
                                               class="form-control" placeholder="Tìm theo tên, SĐT, email, công ty, MST...">
                                    </div>
                                    <div class="col-md-3">
                                        <select name="provider" class="form-control">
                                            <option value="">-- Tất cả nguồn đăng nhập --</option>
                                            <option value="phone"   {{ request('provider') == 'phone' ? 'selected' : '' }}>OTP SĐT</option>
                                            <option value="zalo"    {{ request('provider') == 'zalo' ? 'selected' : '' }}>Zalo</option>
                                            <option value="google"  {{ request('provider') == 'google' ? 'selected' : '' }}>Google</option>
                                            <option value="facebook"{{ request('provider') == 'facebook' ? 'selected' : '' }}>Facebook</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="submit" class="btn btn-primary"><i class="feather icon-search"></i> Tìm kiếm</button>
                                        <a href="{{ route('admin.store_customer.index') }}" class="btn btn-secondary">Reset</a>
                                    </div>
                                </div>
                            </form>

                            <div class="table-wrapper">
                                <table class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                                    <thead>
                                        <tr>
                                            <th width="50">ID</th>
                                            <th>Khách hàng</th>
                                            <th>Liên hệ</th>
                                            <th>Công ty / MST</th>
                                            <th>Đăng nhập</th>
                                            <th class="text-center">Đơn hàng</th>
                                            <th class="text-right">Tổng chi</th>
                                            <th width="200">Chức năng</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($customers as $key => $customer)
                                            <tr>
                                                <td>{{ $customers->firstItem() + $key }}</td>
                                                <td>
                                                    <strong>{{ $customer->name ?: '—' }}</strong>
                                                    @if($customer->avatar_url)
                                                        <br><img src="{{ $customer->avatar_url }}" style="width:32px;height:32px;border-radius:50%;object-fit:cover;margin-top:4px;">
                                                    @endif
                                                </td>
                                                <td>
                                                    <i class="fa fa-phone text-primary"></i> {{ $customer->phone_number }}<br>
                                                    @if($customer->email)
                                                        <small><i class="fa fa-envelope"></i> {{ $customer->email }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($customer->company)
                                                        <strong>{{ $customer->company }}</strong><br>
                                                    @endif
                                                    @if($customer->masothue)
                                                        <small>MST: {{ $customer->masothue }}</small>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @php
                                                        $prov = $customer->last_login_provider;
                                                        $provBadge = [
                                                            'phone'    => 'badge-secondary',
                                                            'zalo'     => 'badge-info',
                                                            'google'   => 'badge-danger',
                                                            'facebook' => 'badge-primary',
                                                        ][$prov] ?? 'badge-light';
                                                    @endphp
                                                    <span class="badge {{ $provBadge }}">{{ strtoupper($prov ?? 'N/A') }}</span>
                                                    @if($customer->last_login_at)
                                                        <br><small class="text-muted">{{ $customer->last_login_at->format('d/m/Y H:i') }}</small>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge badge-primary" style="font-size:13px;">{{ $customer->orders_count ?? 0 }}</span>
                                                </td>
                                                <td class="text-right">
                                                    <strong>{{ number_format($customer->orders_sum_final_amount ?? 0, 0, ',', '.') }}₫</strong>
                                                </td>
                                                <td>
                                                    <a href="{{ route('admin.store_customer.show', $customer->id) }}" class="btn btn-info btn-sm">
                                                        <i class="feather icon-eye"></i> Chi tiết
                                                    </a>
                                                    <a href="{{ route('admin.store_customer.destroy', $customer->id) }}"
                                                       onclick="return confirm('Xóa khách hàng này? Hành động không thể hoàn tác!')"
                                                       class="btn btn-danger btn-sm">
                                                        <i class="feather icon-trash-2"></i> Xóa
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="8" class="text-center text-muted">Chưa có khách hàng nào.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                {{ $customers->appends(request()->all())->links() }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
