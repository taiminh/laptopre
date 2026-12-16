@extends('templates.admin.master')

@section('header')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* Styling cho việc kéo thả toàn bộ dòng */
    .sortable-list tr {
        cursor: grab;
        transition: background-color 0.2s;
    }
    .sortable-list tr:active {
        cursor: grabbing;
    }
    /* Trả lại con trỏ chuột bình thường cho các phần tử tương tác */
    .sortable-list tr input,
    .sortable-list tr button,
    .sortable-list tr a {
        cursor: pointer; 
    }
    .sortable-list tr input {
        cursor: text;
    }
    .sortable-ghost {
        opacity: 0.5;
        background: #f8f9fa !important;
    }
    .sortable-drag {
        background: #fff;
        box-shadow: 0 5px 15px rgba(0,0,0,0.15);
    }
</style>
@endsection

@section('content')

<div class="pcoded-main-container">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <div class="page-header-title">
                            <h5 class="m-b-10">SP của chương trình: <span class="text-danger h3">{{ $campaign->name }}</span></h5>
                        </div>
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.campaign.index') }}"><i class="feather icon-arrow-left"></i> Quay lại</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Khu vực Thêm Sản Phẩm -->
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Thêm sản phẩm vào chương trình</h5>
                    </div>
                    <div class="card-body">
                        @include('errors.msg')
                        @include('errors.toast')

                        <form action="{{ route('admin.campaign.addProducts', $campaign->id) }}" method="POST">
                            @csrf
                            <div class="form-group">
                                <label>Tìm và chọn cấu hình sản phẩm (Có thể chọn nhiều)</label>
                                <select name="config_ids[]" class="form-control select2" multiple="multiple" style="width: 100%;">
                                    @foreach($configs as $cfg)
                                        @if($cfg->color && $cfg->color->product)
                                            @php 
                                                $product = $cfg->color->product;
                                                $status = 'Khác';
                                                
                                                // Phân biệt tên khi hiển thị ở mục Select2 để dễ chọn
                                                $isOld = $product->parameter ? $product->parameter->where('slug_value', 'laptop-cu-re-hon-toi-70')->first() : false;
                                                $displayType = ($product->type == 'laptop' && $isOld) ? 'Laptop Cũ' : $product->type;

                                                if ($product->status == 1) $status = 'Còn hàng';
                                                elseif ($product->status == 0) $status = 'Hết hàng';
                                                elseif ($product->status == 2) $status = 'Hàng sắp về';
                                                elseif ($product->status == 3) $status = 'Vui lòng gọi';
                                                elseif ($product->status == 4) $status = 'Tạm hết hàng';
                                            @endphp
                                            <option value="{{ $cfg->id }}">
                                                [{{ $displayType }}] {{ $cfg->name }} - Màu: {{ $cfg->color->code ?? 'N/A' }} - Giá: {{ number_format($cfg->price_promotion) }}đ - {{$status}}
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-success"><i class="feather icon-plus"></i> Thêm vào chương trình</button>
                        </form>
                    </div>
                </div>

                <!-- Khu vực Quản lý, Sắp xếp SP -->
                <div class="card">
                    <div class="card-header border-bottom-0 pb-0">
                        <h5>Quản lý & Sắp xếp vị trí sản phẩm (Kéo thả để sắp xếp)</h5>
                    </div>
                    <div class="card-body">
                        
                        @php
                            // Mảng map tên thân thiện cho Category
                            $categoryNames = [
                                'laptop' => 'Laptop (Mới)',
                                'laptop-cu' => 'Laptop Cũ', // <-- Đã thêm định nghĩa cho Laptop cũ
                                'phu-kien' => 'Phụ Kiện',
                                'may-ban' => 'Máy Bàn',
                                'man-hinh-may-tinh' => 'Màn Hình',
                                'may-tinh-bang' => 'Tablet',
                                'thiet-bi-van-phong' => 'TB Văn Phòng',
                                'thiet-bi-mang' => 'TB Mạng',
                                'thiet-bi-luu-tru' => 'Lưu Trữ',
                                'linh-kien-pc' => 'Linh Kiện PC',
                                'linh-kien-laptop' => 'Linh Kiện Laptop',
                                'phan-mem' => 'Phần Mềm',
                            ];

                            // Group items by Product Type & Tách Laptop cũ
                            $groupedItems = $items->groupBy(function($item) {
                                $product = $item->config->color->product ?? null;
                                
                                if (!$product) return 'khac';

                                // Nếu là Laptop, check parameter xem có phải máy cũ không
                                if ($product->type == 'laptop') {
                                    $isOldLaptop = $product->parameter ? $product->parameter->where('slug_value', 'laptop-cu-re-hon-toi-70')->first() : false;
                                    if ($isOldLaptop) {
                                        return 'laptop-cu';
                                    }
                                }

                                return $product->type;
                            });
                        @endphp

                        @if($groupedItems->count() > 0)
                            <!-- Nav tabs -->
                            <ul class="nav nav-tabs mb-3" id="productTabs" role="tablist">
                                @foreach($groupedItems as $type => $group)
                                    <li class="nav-item">
                                        <a class="nav-link {{ $loop->first ? 'active' : '' }}" id="tab-{{ $type }}-link" data-toggle="tab" href="#tab-{{ $type }}" role="tab">
                                            {{ $categoryNames[$type] ?? strtoupper($type) }} 
                                            <span class="badge badge-primary badge-pill ml-1">{{ $group->count() }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>

                            <!-- Tab content -->
                            <div class="tab-content" id="productTabsContent">
                                @foreach($groupedItems as $type => $group)
                                    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="tab-{{ $type }}" role="tabpanel">
                                        
                                        <!-- Nút Lưu Vị Trí (Sẽ nháy vàng khi có sự thay đổi) -->
                                        <div class="mb-3 text-right">
                                            <button class="btn btn-primary btn-save-position" data-type="{{ $type }}">
                                                <i class="fas fa-save"></i> Lưu vị trí hiển thị ({{ $categoryNames[$type] ?? $type }})
                                            </button>
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead class="thead-light">
                                                    <tr>
                                                        <th style="width: 5%" class="text-center"><i class="fas fa-arrows-alt-v"></i></th>
                                                        <th style="width: 35%">Sản phẩm / Cấu hình / Tồn kho</th>
                                                        <th style="width: 20%">Giá KM (Sửa trực tiếp)</th>
                                                        <th style="width: 15%">Nổi bật</th>
                                                        <th style="width: 15%">Trạng thái</th>
                                                        <th style="width: 10%">Xóa</th>
                                                    </tr>
                                                </thead>
                                                <!-- Sortable Body. Sắp xếp sẵn theo cột 'position' nếu có -->
                                                <tbody class="sortable-list" data-type="{{ $type }}">
                                                    @foreach($group as $item)
                                                    <tr data-id="{{ $item->id }}">
                                                        <td class="text-center align-middle">
                                                            <i class="fas fa-grip-lines drag-handle"></i>
                                                        </td>
                                                        <td class="align-middle">
                                                            <strong>{{ number_format($item->config->price_promotion, 0, ',', '.' ) }}đ</strong><br>
                                                            <small class="text-muted">Cấu hình: {{ $item->config->name ?? '' }}</small><br>
                                                            
                                                            @php
                                                                $statusText = 'Khác';
                                                                $productStatus = $item->config->color->product->status ?? -1;
                                                                
                                                                if ($productStatus == 1) {
                                                                    $statusText = '<span class="text-success">Còn hàng</span>';
                                                                } elseif ($productStatus == 0) {
                                                                    $statusText = '<span class="text-danger">Hết hàng</span>';
                                                                } elseif ($productStatus == 2) {
                                                                    $statusText = '<span class="text-warning">Hàng sắp về</span>';
                                                                } elseif ($productStatus == 3) {
                                                                    $statusText = '<span class="text-info">Vui lòng gọi</span>';
                                                                } elseif ($productStatus == 4) {
                                                                    $statusText = '<span class="text-secondary">Tạm hết hàng</span>';
                                                                }
                                                            @endphp
                                                            
                                                            <strong>Kho: {{ $item->config->sl_inventory }}</strong> | {!! $statusText !!}
                                                        </td>
                                                        <td class="align-middle">
                                                            <div class="input-group input-group-sm">
                                                                <input type="text" class="form-control item-ajax format-price" data-id="{{ $item->id }}" data-field="promotion_price" value="{{ number_format($item->promotion_price, 0, '', ',') }}">
                                                                <div class="input-group-append"><span class="input-group-text">đ</span></div>
                                                            </div>
                                                        </td>
                                                        <td class="align-middle">
                                                            <button type="button" class="btn btn-sm btn-item-hot-toggle {{ $item->is_hot ? 'btn-warning' : 'btn-secondary' }}" data-id="{{ $item->id }}" data-status="{{ $item->is_hot }}">
                                                                <i class="fas fa-star"></i> {{ $item->is_hot ? 'Hot' : 'Thường' }}
                                                            </button>
                                                        </td>
                                                        <td class="align-middle">
                                                            <button type="button" class="btn btn-sm btn-item-toggle {{ $item->is_active ? 'btn-success' : 'btn-secondary' }}" data-id="{{ $item->id }}" data-status="{{ $item->is_active }}">
                                                                {{ $item->is_active ? 'Bật' : 'Tắt' }}
                                                            </button>
                                                        </td>
                                                        <td class="align-middle">
                                                            <a onclick="return confirm('Xóa sản phẩm này khỏi chiến dịch?')" href="{{ route('admin.campaign.deleteItem', $item->id) }}" class="btn btn-danger btn-sm"><i class="feather icon-trash-2"></i></a>
                                                        </td>
                                                    </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="alert alert-info">Chưa có sản phẩm nào trong chương trình này.</div>
                        @endif

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Select2 -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<!-- Sortable.js -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>

<script>
$(document).ready(function() {
    
    // 1. SELECT2 INIT
    $('.select2').select2({
        placeholder: "Gõ tên sản phẩm để tìm...",
        allowClear: true,
        closeOnSelect: false 
    });

    // 2. XỬ LÝ FORMAT PRICE REALTIME
    $('.format-price').on('input', function() {
        let value = $(this).val().replace(/\D/g, "");
        if(value !== "") {
            value = parseInt(value, 10).toLocaleString('en-US');
        }
        $(this).val(value);
    });

    // 3. SORTABLE JS KÉO THẢ TỪNG TAB
    $('.sortable-list').each(function() {
        var el = this;
        var sortable = Sortable.create(el, {
            filter: 'input, button, a', 
            preventOnFilter: false,
            animation: 150,
            ghostClass: 'sortable-ghost',
            dragClass: 'sortable-drag',
            onUpdate: function (evt) {
                let type = $(el).data('type');
                let btnSave = $('.btn-save-position[data-type="'+type+'"]');
                btnSave.removeClass('btn-primary').addClass('btn-warning').html('<i class="fas fa-exclamation-triangle"></i> Cần Lưu Vị Trí!');
            }
        });
    });

    // 4. LƯU VỊ TRÍ AJAX
    $('.btn-save-position').click(function(e) {
        e.preventDefault();
        let btn = $(this);
        let type = btn.data('type');
        let tbody = $('.sortable-list[data-type="'+type+'"]');
        
        let sortedIds = [];
        tbody.find('tr').each(function() {
            sortedIds.push($(this).data('id'));
        });

        btn.html('<i class="fas fa-spinner fa-spin"></i> Đang lưu...');

        $.ajax({
            url: "{{ route('admin.campaign.updatePositions') }}", 
            type: "POST",
            data: {
                _token: '{{ csrf_token() }}',
                ids: sortedIds
            },
            success: function(res) {
                if(res.success) {
                    btn.removeClass('btn-warning btn-primary').addClass('btn-success').html('<i class="fas fa-check"></i> Đã Lưu Thành Công');
                    
                    var x = document.getElementById("toast");
                    x.innerHTML = "Đã cập nhật vị trí!";
                    x.className = "show bg-success text-white";
                    setTimeout(function(){ x.className = x.className.replace("show", ""); }, 3000);
                    
                    setTimeout(() => {
                        btn.removeClass('btn-success').addClass('btn-primary').html('<i class="fas fa-save"></i> Lưu vị trí hiển thị');
                    }, 2000);
                }
            },
            error: function() {
                alert("Có lỗi xảy ra khi lưu vị trí!");
                btn.removeClass('btn-warning btn-success').addClass('btn-primary').html('<i class="fas fa-save"></i> Thử Lại');
            }
        });
    });

    // 5. AJAX LƯU GIÁ KHUYẾN MÃI
    $('.item-ajax').on('blur change', function() {
        let id = $(this).data('id');
        let field = $(this).data('field');
        let rawValue = String($(this).val());
        let value = $(this).hasClass('format-price') ? rawValue.replace(/,/g, "") : rawValue;

        if (value === "") return;

        $.ajax({
            url: "{{ route('admin.campaign.ajaxUpdateItemField') }}",
            type: "POST",
            data: {
                _token: '{{ csrf_token() }}',
                id: id,
                field: field,
                value: value
            },
            success: function(res) {
                var x = document.getElementById("toast");
                x.innerHTML = "Cập nhật giá thành công!";
                x.className = "show bg-success text-white";
                setTimeout(function(){ x.className = x.className.replace("show", ""); }, 3000);
            }
        });
    });

    // 6. AJAX BẬT / TẮT SP
    $('.btn-item-toggle').click(function(e) {
        e.preventDefault();
        let btn = $(this);
        let id = btn.data('id');
        let currentStatus = btn.data('status');
        let newStatus = currentStatus == 1 ? 0 : 1;

        $.ajax({
            url: "{{ route('admin.campaign.ajaxUpdateItemField') }}",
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
                    btn.removeClass('btn-secondary').addClass('btn-success').text('Bật');
                } else {
                    btn.removeClass('btn-success').addClass('btn-secondary').text('Tắt');
                }
            }
        });
    });

    // 7. AJAX BẬT / TẮT HOT
    $('.btn-item-hot-toggle').click(function(e) {
        e.preventDefault();
        let btn = $(this);
        let id = btn.data('id');
        let currentStatus = btn.data('status');
        let newStatus = currentStatus == 1 ? 0 : 1;

        $.ajax({
            url: "{{ route('admin.campaign.ajaxUpdateItemField') }}",
            type: "POST",
            data: {
                _token: '{{ csrf_token() }}',
                id: id,
                field: 'is_hot',
                value: newStatus
            },
            success: function(res) {
                btn.data('status', newStatus);
                if(newStatus == 1) {
                    btn.removeClass('btn-secondary').addClass('btn-warning').html('<i class="fas fa-star"></i> Hot');
                } else {
                    btn.removeClass('btn-warning').addClass('btn-secondary').html('<i class="fas fa-star"></i> Thường');
                }
                var x = document.getElementById("toast");
                x.innerHTML = "Cập nhật nổi bật thành công!";
                x.className = "show bg-success text-white";
                setTimeout(function(){ x.className = x.className.replace("show", ""); }, 3000);
            }
        });
    });
});
</script>
@endsection