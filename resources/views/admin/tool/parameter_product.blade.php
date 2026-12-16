@extends('templates.admin.master')
@section('content')
<style>
    .step-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: #4680ff;
        color: #fff;
        font-weight: 700;
        margin-right: 8px;
    }
    .type-pill-btn {
        border: 2px solid #e2e8f0;
        background: #fff;
        color: #334155;
        font-weight: 600;
        border-radius: 8px;
        padding: 10px 14px;
        margin: 0 8px 10px 0;
        cursor: pointer;
        transition: all 0.15s;
    }
    .type-pill-btn:hover {
        border-color: #4680ff;
        color: #4680ff;
    }
    .type-pill-btn.active {
        background: #4680ff;
        border-color: #4680ff;
        color: #fff;
        box-shadow: 0 4px 10px rgba(70, 128, 255, 0.25);
    }
    .param-group-box {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;
        padding: 12px 15px;
        margin-bottom: 14px;
    }
    .param-group-title {
        font-weight: 700;
        color: #0f172a;
        border-bottom: 1px dashed #cbd5e1;
        padding-bottom: 6px;
        margin-bottom: 10px;
        font-size: 14px;
    }
    .param-chk-item {
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 6px 10px;
        margin: 0 8px 8px 0;
        display: inline-flex;
        align-items: center;
        cursor: pointer;
        transition: all 0.15s;
        user-select: none;
    }
    .param-chk-item:hover {
        border-color: #4680ff;
    }
    .param-chk-item.checked {
        background: #eff6ff;
        border-color: #2563eb;
        color: #1d4ed8;
        font-weight: 600;
    }
    .condition-card {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 16px;
        background: #ffffff;
        height: 100%;
    }
    .name-cond-row {
        display: flex;
        align-items: center;
        margin-bottom: 8px;
    }
</style>

<div class="pcoded-main-container">
    <div class="pcoded-content">
        <!-- [ breadcrumb ] start -->
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <div class="page-header-title">
                            <h5 class="m-b-10">Công cụ Gắn Thông Số (Parameter) Hàng Loạt Cho Sản Phẩm</h5>
                        </div>
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item">
                                <a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                            </li>
                            <li class="breadcrumb-item"><a href="#!">Công cụ (Tools)</a></li>
                            <li class="breadcrumb-item">Gắn Parameter Sản Phẩm</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <!-- [ breadcrumb ] end -->

        <!-- BƯỚC 1: CHỌN LOẠI DANH MỤC TƯƠNG TÁC -->
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header">
                        <h5><span class="step-num">1</span>Chọn loại danh mục cần tương tác</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">Bấm chọn 1 loại danh mục bên dưới để tải danh sách thông số (<code>Parameter</code>) tương ứng:</p>
                        <div class="d-flex flex-wrap" id="type_buttons_wrap">
                            @foreach($types as $slug => $label)
                                <button type="button" class="type-pill-btn" data-slug="{{ $slug }}">
                                    {{ $label }} <small class="opacity-75">({{ $slug }})</small>
                                </button>
                            @endforeach
                        </div>
                        <div id="step1_loading" class="text-primary font-weight-bold mt-2" style="display:none;">
                            <span class="spinner-border spinner-border-sm mr-1"></span> Đang tải danh sách Parameter...
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BƯỚC 2: CHỌN CHECKBOX PARAMETER -->
        <div class="row" id="step2_params_section" style="display: none;">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h5 class="mb-0">
                            <span class="step-num">2</span>Tích chọn thông số Parameter muốn gắn
                            <span class="badge badge-primary ml-2" id="selected_type_badge"></span>
                        </h5>
                        <div class="mt-2 mt-md-0 d-flex align-items-center">
                            <span class="badge badge-success p-2 mr-2" style="font-size: 13px;">
                                Đã chọn: <strong id="selected_param_counter">0</strong> thông số
                            </span>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btn_uncheck_all_params">
                                Bỏ chọn tất cả
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="form-group mb-3">
                            <input type="text" id="filter_param_input" class="form-control"
                                   placeholder="🔍 Nhập từ khóa để tìm nhanh thông số (Ví dụ: Dell, Consumer, SMB, i5, 16GB, Gaming...)">
                        </div>

                        <div id="parameters_checkbox_container" style="max-height: 380px; overflow-y: auto; padding-right: 4px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BƯỚC 3: ĐIỀU KIỆN LẤY SẢN PHẨM (ID SẢN PHẨM & TÊN TRONG BẢNG CONFIG) -->
        <div class="row" id="step3_conditions_section" style="display: none;">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header">
                        <h5><span class="step-num">3</span>Thiết lập điều kiện tìm Sản phẩm (<code>product_id</code>)</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info mb-3">
                            <i class="feather icon-info mr-1"></i>
                            Bạn có thể nhập <strong>1 trong 2 cách</strong> bên dưới hoặc <strong>kết hợp cả 2 cùng lúc</strong>. Khi tìm theo tên cấu hình (bảng <code>configs</code>), hệ thống sẽ tự động truy xuất ngược từ <code>config &rarr; color &rarr; product &rarr; id</code> để lấy đúng <strong>ID sản phẩm gốc</strong> (không lưu nhầm <code>config_id</code>).
                        </div>

                        <div class="row">
                            <!-- CÁCH 1: THEO DANH SÁCH PRODUCT ID -->
                            <div class="col-md-5 mb-3">
                                <div class="condition-card">
                                    <h6 class="font-weight-bold text-primary mb-2">
                                        1. Lấy theo ID sản phẩm (<code>product_id</code>)
                                    </h6>
                                    <p class="text-muted small mb-2">Nhập các ID cách nhau bởi dấu phẩy, khoảng trắng hoặc xuống dòng (VD: <code>125, 128, 130</code>):</p>
                                    <textarea id="product_ids_text" class="form-control" rows="5"
                                              placeholder="Ví dụ: 1024, 1025, 1080"></textarea>
                                </div>
                            </div>

                            <!-- CÁCH 2: THEO TÊN CẤU HÌNH TRONG BẢNG CONFIG -->
                            <div class="col-md-7 mb-3">
                                <div class="condition-card">
                                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap">
                                        <h6 class="font-weight-bold text-success mb-0">
                                            2. Lấy theo Tên cấu hình (<code>configs.name LIKE ...</code>)
                                        </h6>
                                        <button type="button" class="btn btn-sm btn-success font-weight-bold" id="btn_add_name_condition">
                                            <i class="feather icon-plus"></i> Thêm điều kiện tên sản phẩm
                                        </button>
                                    </div>
                                    <p class="text-muted small mb-2">
                                        Gõ từ khóa như <code>Dell</code> (hệ thống tự tìm <code>%Dell%</code>) hoặc gõ trực tiếp ký tự <code>%</code> như <code>%Dell%</code>, <code>%Latitude%</code>, <code>%Inspiron</code>:
                                    </p>

                                    <!-- Danh sách các ô điều kiện tên -->
                                    <div id="name_conditions_list">
                                        <div class="name-cond-row">
                                            <input type="text" class="form-control name-pattern-input"
                                                   placeholder="Ví dụ: %Dell% hoặc Dell Inspiron">
                                        </div>
                                    </div>

                                    <!-- Cách ghép nối khi có từ 2 điều kiện tên trở lên -->
                                    <div class="mt-2 pt-2 border-top d-flex align-items-center flex-wrap">
                                        <small class="text-muted font-weight-bold mr-3">Khi có nhiều ô tên:</small>
                                        <div class="custom-control custom-radio custom-control-inline">
                                            <input type="radio" id="name_logic_or" name="name_logic" class="custom-control-input" value="OR" checked>
                                            <label class="custom-control-label small font-weight-bold" for="name_logic_or">
                                                Lấy gộp thêm (HOẶC / OR) — <em>Dùng khi thấy thiếu SP</em>
                                            </label>
                                        </div>
                                        <div class="custom-control custom-radio custom-control-inline">
                                            <input type="radio" id="name_logic_and" name="name_logic" class="custom-control-input" value="AND">
                                            <label class="custom-control-label small font-weight-bold" for="name_logic_and">
                                                Bắt buộc chứa tất cả (VÀ / AND)
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TUỲ CHỌN KẾT HỢP GIỮA MỤC 1 (ID) VÀ MỤC 2 (TÊN) -->
                        <div class="p-3 rounded bg-light border mb-3">
                            <div class="row align-items-center">
                                <div class="col-md-7 mb-2 mb-md-0">
                                    <strong class="small text-dark d-block mb-1">Nếu nhập cả mục (1) ID sản phẩm và mục (2) Tên cấu hình:</strong>
                                    <div class="custom-control custom-radio custom-control-inline">
                                        <input type="radio" id="combine_or" name="combine_mode" class="custom-control-input" value="OR" checked>
                                        <label class="custom-control-label font-weight-bold" for="combine_or">
                                            Lấy hợp cả hai (HOẶC / OR)
                                        </label>
                                    </div>
                                    <div class="custom-control custom-radio custom-control-inline">
                                        <input type="radio" id="combine_and" name="combine_mode" class="custom-control-input" value="AND">
                                        <label class="custom-control-label font-weight-bold" for="combine_and">
                                            Phải khớp đồng thời cả hai (VÀ / AND)
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="strict_same_type" checked>
                                        <label class="custom-control-label small font-weight-bold text-dark" for="strict_same_type">
                                            Chỉ lấy sản phẩm thuộc đúng danh mục đang chọn ở Bước 1 (Tránh lấy nhầm Phụ kiện/Linh kiện có chứa tên hãng)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="step3_error" class="alert alert-danger" style="display:none;"></div>

                        <div class="text-right">
                            <button type="button" id="btn_preview_products" class="btn btn-warning btn-lg font-weight-bold">
                                <i class="feather icon-search mr-1"></i> Đồng ý truy vấn thử & Xem số lượng sản phẩm
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BƯỚC 4: XEM TRƯỚC SỐ LƯỢNG SẢN PHẨM & ĐỒNG Ý LƯU VÀO PARAMETER_PRODUCT -->
        <div class="row" id="step4_preview_section" style="display: none;">
            <div class="col-sm-12">
                <div class="card border-success">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap">
                        <h5 class="mb-0 text-dark">
                            <span class="step-num" style="background:#16a34a;">4</span>
                            Kết quả tìm kiếm Sản phẩm (Xem trước trước khi tạo dữ liệu)
                        </h5>
                        <button type="button" class="btn btn-sm btn-outline-success font-weight-bold" id="btn_quick_add_more_cond">
                            <i class="feather icon-plus-circle mr-1"></i> Thiếu sản phẩm? Thêm điều kiện tên ngay
                        </button>
                    </div>
                    <div class="card-body">
                        <!-- Thống kê số lượng -->
                        <div class="row mb-3" id="preview_summary_cards"></div>

                        <!-- Hiển thị các Parameter sẽ được gắn -->
                        <div class="mb-3 p-3 rounded border" style="background: #f8fafc;">
                            <div class="small font-weight-bold text-muted mb-1">Các Parameter sẽ được gắn vào danh sách sản phẩm bên dưới:</div>
                            <div id="preview_selected_params_badges"></div>
                        </div>

                        <!-- Bảng danh sách Product tìm được -->
                        <div class="table-responsive" style="max-height: 420px; overflow-y: auto; border: 1px solid #e2e8f0;">
                            <table class="table table-bordered table-hover table-sm mb-0">
                                <thead class="thead-dark">
                                    <tr>
                                        <th class="text-center" style="width: 60px;">#</th>
                                        <th class="text-center" style="width: 120px;">product_id</th>
                                        <th style="width: 130px;">Loại (type)</th>
                                        <th>Tên sản phẩm gốc (Bảng products)</th>
                                        <th>Tên cấu hình khớp điều kiện (Bảng configs - Chỉ dùng để dò)</th>
                                    </tr>
                                </thead>
                                <tbody id="preview_products_tbody"></tbody>
                            </table>
                        </div>

                        <!-- KHU VỰC XÁC NHẬN LƯU CHÍNH THỨC -->
                        <div id="execute_confirm_box" class="mt-4 p-4 text-center rounded" style="background: #f0fdf4; border: 2px dashed #16a34a;">
                            <h5 class="font-weight-bold text-dark mb-2">
                                Bạn đã kiểm tra đủ số lượng sản phẩm và đồng ý tạo dữ liệu vào <code>parameter_product</code>?
                            </h5>
                            <p class="text-muted mb-3">
                                Chỉ lưu cặp <strong><code>parameter_id</code></strong> và <strong><code>product_id</code></strong> (các liên kết đã có sẵn sẽ tự động bỏ qua để không bị trùng).
                            </p>
                            <button type="button" class="btn btn-outline-primary btn-lg mr-2" id="btn_back_add_cond">
                                <i class="feather icon-plus mr-1"></i> Thêm điều kiện tên SP
                            </button>
                            <button type="button" id="btn_execute_save" class="btn btn-success btn-lg font-weight-bold px-5">
                                <i class="feather icon-check-circle mr-1"></i> Đồng ý — Bắt đầu tạo ParameterProduct!
                            </button>
                        </div>

                        <!-- Thông báo hoàn tất -->
                        <div id="execute_done_alert" class="alert alert-success mt-4 p-4 text-center" style="display:none;"></div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = '{{ csrf_token() }}';
    let currentType = '';
    let currentConfirmToken = '';

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // =====================================================================
    // BƯỚC 1: CHỌN LOẠI DANH MỤC (TYPE) -> TẢI PARAMETER THEO TYPE
    // =====================================================================
    $(document).on('click', '.type-pill-btn', function () {
        const slug = $(this).data('slug');
        $('.type-pill-btn').removeClass('active');
        $(this).addClass('active');

        currentType = slug;
        currentConfirmToken = '';
        $('#step1_loading').show();
        $('#step2_params_section, #step3_conditions_section, #step4_preview_section').hide();

        $.ajax({
            url: '{{ route("admin.tool.parameter.by_type") }}',
            type: 'GET',
            data: { type: slug },
            success: function (res) {
                $('#step1_loading').hide();
                if (!res.success) {
                    alert(res.message || 'Không tải được Parameter!');
                    return;
                }

                $('#selected_type_badge').text(res.type_label + ' (' + res.total + ' thông số)');
                $('#filter_param_input').val('');
                renderParameterGroups(res.groups || {});
                updateSelectedCounter();

                $('#step2_params_section, #step3_conditions_section').fadeIn(200);
            },
            error: function (xhr) {
                $('#step1_loading').hide();
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Lỗi tải danh sách Parameter!');
            }
        });
    });

    function renderParameterGroups(groups) {
        let html = '';
        const groupNames = Object.keys(groups);

        if (groupNames.length === 0) {
            html = '<div class="alert alert-warning mb-0">Chưa có Parameter nào thuộc danh mục này trong cơ sở dữ liệu.</div>';
            $('#parameters_checkbox_container').html(html);
            return;
        }

        groupNames.forEach(function (gName) {
            const items = groups[gName] || [];
            html += `<div class="param-group-box">`;
            html += `<div class="param-group-title">${escapeHtml(gName)} <span class="text-muted font-weight-normal">(${items.length})</span></div>`;
            html += `<div class="d-flex flex-wrap">`;

            items.forEach(function (item) {
                const searchStr = (gName + ' ' + item.label + ' ' + item.slug_value + ' ' + item.id).toLowerCase();
                html += `
                    <label class="param-chk-item" data-search="${escapeHtml(searchStr)}">
                        <input type="checkbox" class="param-id-checkbox mr-2" value="${item.id}">
                        <span>${escapeHtml(item.label)} <small class="text-muted">#${item.id}</small></span>
                    </label>
                `;
            });

            html += `</div></div>`;
        });

        $('#parameters_checkbox_container').html(html);
    }

    // Đổi màu ô checkbox khi tích & đếm số lượng
    $(document).on('change', '.param-id-checkbox', function () {
        $(this).closest('.param-chk-item').toggleClass('checked', $(this).is(':checked'));
        updateSelectedCounter();
    });

    function updateSelectedCounter() {
        const count = $('.param-id-checkbox:checked').length;
        $('#selected_param_counter').text(count);
    }

    $('#btn_uncheck_all_params').on('click', function () {
        $('.param-id-checkbox').prop('checked', false).trigger('change');
    });

    // Tìm nhanh thông số Parameter trên giao diện
    $('#filter_param_input').on('keyup input', function () {
        const kw = $(this).val().trim().toLowerCase();
        $('.param-group-box').each(function () {
            let visibleInGroup = 0;
            $(this).find('.param-chk-item').each(function () {
                const match = kw === '' || String($(this).data('search')).includes(kw);
                $(this).toggle(match);
                if (match) visibleInGroup++;
            });
            $(this).toggle(visibleInGroup > 0);
        });
    });

    // =====================================================================
    // BƯỚC 3: THÊM / XÓA Ô ĐIỀU KIỆN TÊN SẢN PHẨM
    // =====================================================================
    function appendNewNameConditionRow(focusInput) {
        const rowHtml = `
            <div class="name-cond-row">
                <input type="text" class="form-control name-pattern-input"
                       placeholder="Nhập thêm từ khóa tên cấu hình (VD: %Vostro% hoặc %XPS%)">
                <button type="button" class="btn btn-outline-danger btn-sm ml-2 btn-remove-cond" title="Xóa điều kiện này">
                    <i class="feather icon-x"></i>
                </button>
            </div>
        `;
        $('#name_conditions_list').append(rowHtml);
        if (focusInput) {
            $('#name_conditions_list .name-pattern-input').last().focus();
        }
    }

    $('#btn_add_name_condition').on('click', function () {
        appendNewNameConditionRow(true);
    });

    $(document).on('click', '.btn-remove-cond', function () {
        $(this).closest('.name-cond-row').remove();
    });

    // Nút bấm nhanh "Thiếu sản phẩm? Thêm điều kiện tên ngay" từ Bước 4 cuộn mượt về Bước 3 và chèn thêm 1 ô mới
    $('#btn_quick_add_more_cond, #btn_back_add_cond').on('click', function () {
        appendNewNameConditionRow(false);
        $('html, body').animate({
            scrollTop: $('#step3_conditions_section').offset().top - 20
        }, 300, function () {
            $('#name_conditions_list .name-pattern-input').last().focus();
        });
    });

    // =====================================================================
    // BƯỚC 3 -> BƯỚC 4: TRUY VẤN XEM TRƯỚC SỐ LƯỢNG SẢN PHẨM
    // =====================================================================
    $('#btn_preview_products').on('click', function () {
        $('#step3_error').hide();
        $('#execute_done_alert').hide();
        $('#execute_confirm_box').show();

        const selectedParamIds = [];
        $('.param-id-checkbox:checked').each(function () {
            selectedParamIds.push($(this).val());
        });

        if (selectedParamIds.length === 0) {
            $('#step3_error').text('Bạn chưa tích chọn thông số (Parameter) nào ở Bước 2!').show();
            return;
        }

        const namePatterns = [];
        $('.name-pattern-input').each(function () {
            const val = $(this).val().trim();
            if (val !== '') {
                namePatterns.push(val);
            }
        });

        const productIdsText = $('#product_ids_text').val().trim();
        if (productIdsText === '' && namePatterns.length === 0) {
            $('#step3_error').text('Vui lòng nhập danh sách ID sản phẩm hoặc nhập ít nhất 1 từ khóa Tên cấu hình!').show();
            return;
        }

        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Đang truy vấn tìm sản phẩm...');

        $.ajax({
            url: '{{ route("admin.tool.parameter.preview") }}',
            type: 'POST',
            data: {
                _token: csrfToken,
                type: currentType,
                parameter_ids: selectedParamIds,
                product_ids_text: productIdsText,
                name_patterns: namePatterns,
                name_logic: $('input[name="name_logic"]:checked').val(),
                combine_mode: $('input[name="combine_mode"]:checked').val(),
                strict_same_type: $('#strict_same_type').is(':checked') ? 1 : 0
            },
            success: function (res) {
                $btn.prop('disabled', false).html('<i class="feather icon-search mr-1"></i> Đồng ý truy vấn thử & Xem số lượng sản phẩm');

                if (!res.success) {
                    $('#step3_error').text(res.message || 'Lỗi khi tìm sản phẩm!').show();
                    return;
                }

                currentConfirmToken = res.confirm_token;
                renderStep4Preview(res);
                $('#step4_preview_section').fadeIn(200);
                $('html, body').animate({ scrollTop: $('#step4_preview_section').offset().top - 20 }, 350);
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html('<i class="feather icon-search mr-1"></i> Đồng ý truy vấn thử & Xem số lượng sản phẩm');
                const msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Lỗi kết nối máy chủ khi truy vấn sản phẩm!';
                $('#step3_error').text(msg).show();
            }
        });
    });

    function renderStep4Preview(res) {
        $('#preview_summary_cards').html(`
            <div class="col-md-3 col-6 mb-2">
                <div class="p-3 rounded bg-light border text-center">
                    <div class="text-muted small">Số Sản phẩm (product_id) tìm thấy</div>
                    <h3 class="font-weight-bold text-primary mb-0">${res.found_products_count}</h3>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-2">
                <div class="p-3 rounded bg-light border text-center">
                    <div class="text-muted small">Số Parameter đã chọn</div>
                    <h3 class="font-weight-bold text-info mb-0">${res.selected_params_count}</h3>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-2">
                <div class="p-3 rounded bg-light border text-center">
                    <div class="text-muted small">Liên kết MỚI sẽ tạo</div>
                    <h3 class="font-weight-bold text-success mb-0">${res.new_pairs_to_create}</h3>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-2">
                <div class="p-3 rounded bg-light border text-center">
                    <div class="text-muted small">Đã có sẵn (Tự bỏ qua)</div>
                    <h3 class="font-weight-bold text-secondary mb-0">${res.existing_pairs_count}</h3>
                </div>
            </div>
        `);

        let paramBadges = '';
        (res.selected_param_labels || []).forEach(function (lbl) {
            paramBadges += `<span class="badge badge-primary mr-2 mb-1 p-2" style="font-size:12.5px;">${escapeHtml(lbl)}</span>`;
        });
        $('#preview_selected_params_badges').html(paramBadges);

        const products = res.products || [];
        let tbodyHtml = '';

        if (products.length === 0) {
            tbodyHtml = `
                <tr>
                    <td colspan="5" class="text-center text-danger py-4 font-weight-bold">
                        Không tìm thấy sản phẩm nào khớp với điều kiện hiện tại! Hãy bấm nút "Thêm điều kiện tên SP" để mở rộng từ khóa.
                    </td>
                </tr>
            `;
            $('#btn_execute_save').prop('disabled', true);
        } else {
            $('#btn_execute_save').prop('disabled', false);
            products.forEach(function (prod, idx) {
                let sampleCfgHtml = '-';
                if (prod.config_samples && prod.config_samples.length > 0) {
                    sampleCfgHtml = prod.config_samples.map(function (cName) {
                        return `<div class="small text-muted">&bull; ${escapeHtml(cName)}</div>`;
                    }).join('');
                }

                tbodyHtml += `
                    <tr>
                        <td class="text-center">${idx + 1}</td>
                        <td class="text-center"><span class="badge badge-dark p-1" style="font-size:13px; font-family:monospace;">#${prod.product_id}</span></td>
                        <td><code>${escapeHtml(prod.product_type)}</code></td>
                        <td class="font-weight-bold text-dark" style="white-space:normal;">${escapeHtml(prod.product_name)}</td>
                        <td style="white-space:normal;">${sampleCfgHtml}</td>
                    </tr>
                `;
            });
        }

        $('#preview_products_tbody').html(tbodyHtml);
    }

    // =====================================================================
    // BƯỚC 4: ĐỒNG Ý LƯU DỮ LIỆU VÀO PARAMETER_PRODUCT
    // =====================================================================
    $('#btn_execute_save').on('click', function () {
        if (!currentConfirmToken) {
            alert('Vui lòng bấm truy vấn xem trước số lượng sản phẩm trước khi lưu!');
            return;
        }

        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Đang lưu vào bảng parameter_product...');

        $.ajax({
            url: '{{ route("admin.tool.parameter.execute") }}',
            type: 'POST',
            data: {
                _token: csrfToken,
                confirm_token: currentConfirmToken
            },
            success: function (res) {
                $btn.prop('disabled', false).html('<i class="feather icon-check-circle mr-1"></i> Đồng ý — Bắt đầu tạo ParameterProduct!');

                if (!res.success) {
                    alert(res.message || 'Có lỗi xảy ra khi lưu!');
                    return;
                }

                currentConfirmToken = '';
                $('#execute_confirm_box').hide();
                $('#execute_done_alert').html(`
                    <h5 class="font-weight-bold text-success mb-2">🎉 ${escapeHtml(res.message)}</h5>
                    <p class="mb-3 text-dark">Bạn có thể tiếp tục đổi thông số hoặc thêm điều kiện mới ở phía trên để gắn đợt tiếp theo.</p>
                `).fadeIn(200);
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html('<i class="feather icon-check-circle mr-1"></i> Đồng ý — Bắt đầu tạo ParameterProduct!');
                const msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Lỗi máy chủ khi lưu ParameterProduct!';
                alert(msg);
            }
        });
    });
});
</script>
@endsection