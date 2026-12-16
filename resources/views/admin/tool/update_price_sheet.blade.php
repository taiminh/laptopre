@extends('templates.admin.master')
@section('content')
<style>
    .step-badge {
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
    .sheet-config-card {
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        margin-bottom: 18px;
        transition: all 0.2s;
        background: #fff;
    }
    .sheet-config-card.active-sheet {
        border-color: #4680ff;
        box-shadow: 0 4px 12px rgba(70, 128, 255, 0.08);
    }
    .sheet-config-header {
        padding: 12px 16px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        border-radius: 6px 6px 0 0;
    }
    .preview-mini-table th {
        background: #1e293b;
        color: #fff;
        font-size: 12px;
        text-align: center;
        padding: 6px 10px;
        white-space: nowrap;
    }
    .preview-mini-table td {
        font-size: 12px;
        padding: 6px 10px;
        white-space: nowrap;
        max-width: 220px;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .col-highlight-sku {
        background-color: #dbeafe !important;
        font-weight: 600;
    }
    .col-highlight-price {
        background-color: #dcfce7 !important;
        font-weight: 600;
    }
    .good-price-box {
        background: #fffbeb;
        border: 2px solid #f59e0b;
        border-radius: 8px;
        padding: 16px 20px;
    }
    .diff-up { color: #dc2626; font-weight: 700; }
    .diff-down { color: #16a34a; font-weight: 700; }
    .diff-same { color: #64748b; }
</style>

<div class="pcoded-main-container">
    <div class="pcoded-content">
        <!-- [ breadcrumb ] start -->
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <div class="page-header-title">
                            <h5 class="m-b-10">Công cụ Cập nhật Giá hàng loạt từ Google Sheet</h5>
                        </div>
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item">
                                <a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                            </li>
                            <li class="breadcrumb-item"><a href="#!">Công cụ (Tools)</a></li>
                            <li class="breadcrumb-item">Cập nhật giá Google Sheet</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <!-- [ breadcrumb ] end -->

        <!-- BƯỚC 1: NHẬP LINK GOOGLE SHEET -->
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header">
                        <h5><span class="step-badge">1</span>Nhập đường link Google Sheet cần cập nhật giá</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info mb-3">
                            <i class="feather icon-info mr-1"></i>
                            <strong>Hướng dẫn nhanh:</strong> Mở file Google Sheet bảng giá &rarr; Bấm nút <strong>Chia sẻ (Share)</strong> ở góc phải &rarr; Chọn <em>"Bất kỳ ai có đường liên kết (Anyone with the link)"</em> &rarr; Copy đường link dán vào ô bên dưới.
                        </div>

                        <div class="form-row align-items-end">
                            <div class="form-group col-md-9 mb-2">
                                <label class="font-weight-bold">Link Google Sheet (hoặc Sheet ID):</label>
                                <input type="text" id="sheet_url_input" class="form-control form-control-lg"
                                       placeholder="Ví dụ: https://docs.google.com/spreadsheets/d/1w_HRKb3MzIBEVzAGaTo_VCgX1msnHq-u/edit...">
                            </div>
                            <div class="form-group col-md-3 mb-2">
                                <button type="button" id="btn_fetch_sheet" class="btn btn-primary btn-lg btn-block">
                                    <i class="feather icon-download-cloud mr-1"></i> Tải & Xem trước Sheet
                                </button>
                            </div>
                        </div>
                        <div id="step1_error" class="text-danger font-weight-bold mt-2" style="display:none;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BƯỚC 2: CHỌN SHEET, GHÉP CỘT MÃ SP & GIÁ + TÙY CHỌN GIẢM GIÁ -->
        <div class="row" id="step2_container" style="display: none;">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><span class="step-badge">2</span>Chọn cột Mã sản phẩm, Giá khuyến mãi & Cấu hình hiển thị</h5>
                        <span class="badge badge-light p-2" id="loaded_sheet_id_badge"></span>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">
                            Tích chọn những Tab (Sheet) bạn muốn cập nhật. Khi bạn chọn cột ở ô thả xuống, cột tương ứng trong bảng xem trước sẽ tự động tô màu <span class="badge badge-primary">Xanh dương (Mã SP)</span> và <span class="badge badge-success">Xanh lá (Giá KM)</span> để kiểm tra ngay.
                        </p>

                        <!-- Danh sách các Tab sẽ render tự động vào đây -->
                        <div id="tabs_mapping_list"></div>

                        <!-- TÙY CHỌN GOOD_PRICE CHO TOÀN BỘ ĐỢT CẬP NHẬT -->
                        <div class="good-price-box mt-4 mb-4">
                            <h6 class="font-weight-bold text-dark mb-2">
                                <i class="feather icon-tag mr-1 text-warning"></i>
                                Tùy chọn hiển thị trừ giảm giá ngoài trang chi tiết sản phẩm (Áp dụng cho tất cả mã trong đợt này):
                            </h6>
                            <div class="row mt-3">
                                <div class="col-md-6 mb-2">
                                    <div class="custom-control custom-radio">
                                        <input type="radio" id="gp_no" name="good_price_option" class="custom-control-input" value="0" checked>
                                        <label class="custom-control-label font-weight-bold" for="gp_no">
                                            KHÔNG trừ giảm giá ngoài trang chi tiết <span class="badge badge-secondary ml-1">good_price = 0</span>
                                        </label>
                                        <small class="d-block text-muted">Giống mặc định của công cụ cập nhật giá CSV trước đây.</small>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <div class="custom-control custom-radio">
                                        <input type="radio" id="gp_yes" name="good_price_option" class="custom-control-input" value="1">
                                        <label class="custom-control-label font-weight-bold text-danger" for="gp_yes">
                                            CÓ trừ giảm giá ngoài trang chi tiết <span class="badge badge-danger ml-1">good_price = 1</span>
                                        </label>
                                        <small class="d-block text-muted">Bật hiển thị khung trừ giảm giá trực tiếp trên trang chi tiết sản phẩm.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="step2_error" class="alert alert-danger" style="display:none;"></div>

                        <div class="text-right">
                            <button type="button" id="btn_preview_diff" class="btn btn-warning btn-lg font-weight-bold">
                                <i class="feather icon-search mr-1"></i> Kiểm tra & Xem danh sách thay đổi giá (Chưa lưu DB)
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BƯỚC 3: PREVIEW CUỐI CÙNG & XÁC NHẬN ĐỒNG Ý TRƯỚC KHI UPDATE -->
        <div class="row" id="step3_container" style="display: none;">
            <div class="col-sm-12">
                <div class="card border-success">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap">
                        <h5 class="mb-0 text-dark">
                            <span class="step-badge" style="background:#16a34a;">3</span>
                            Xác nhận danh sách cập nhật giá cuối cùng
                        </h5>
                        <div id="step3_good_price_badge"></div>
                    </div>
                    <div class="card-body">
                        <!-- 4 Ô Thống kê nhanh -->
                        <div class="row mb-3" id="summary_cards"></div>

                        <!-- Báo cáo lỗi Không tìm thấy / Trùng mã theo từng Sheet (giống hệt tool cũ) -->
                        <div id="sheets_error_reports" class="mb-4"></div>

                        <!-- Bộ lọc nhanh trên bảng Preview cuối -->
                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap">
                            <div>
                                <strong>Danh sách sản phẩm sẽ cập nhật:</strong>
                                <div class="btn-group btn-group-sm ml-2" role="group">
                                    <button type="button" class="btn btn-outline-primary active" onclick="filterFinalRows('all', this)">Tất cả</button>
                                    <button type="button" class="btn btn-outline-danger" onclick="filterFinalRows('changed', this)">Chỉ hiện mã có thay đổi</button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="filterFinalRows('unchanged', this)">Không đổi giá</button>
                                </div>
                            </div>
                            <small class="text-muted">* Nếu Giá gốc cũ thấp hơn Giá KM mới, hệ thống tự nâng Giá gốc cao hơn 5–10% (làm tròn chục nghìn).</small>
                        </div>

                        <div class="table-responsive" style="max-height: 480px; overflow-y: auto; border: 1px solid #e2e8f0;">
                            <table class="table table-bordered table-hover table-sm mb-0">
                                <thead class="thead-dark">
                                    <tr>
                                        <th class="text-center">#</th>
                                        <th>Tab</th>
                                        <th>Mã SP</th>
                                        <th>Tên cấu hình trên Web</th>
                                        <th class="text-right">Giá KM cũ</th>
                                        <th class="text-right">Giá KM mới</th>
                                        <th class="text-center">Chênh lệch</th>
                                        <th class="text-right">Giá gốc (Niêm yết)</th>
                                    </tr>
                                </thead>
                                <tbody id="final_diff_tbody"></tbody>
                            </table>
                        </div>

                        <!-- KHỐI XÁC NHẬN ĐỒNG Ý CUỐI CÙNG -->
                        <div id="confirm_action_area" class="mt-4 p-4 text-center rounded" style="background: #f0fdf4; border: 2px dashed #16a34a;">
                            <h5 class="font-weight-bold text-dark mb-2">
                                Bạn có đồng ý cập nhật danh sách giá trên vào Website không?
                            </h5>
                            <p class="text-muted mb-3">
                                Hệ thống chỉ bắt đầu ghi vào cơ sở dữ liệu sau khi bạn bấm nút <strong>"Tôi đồng ý — Cập nhật ngay"</strong>.
                            </p>
                            <button type="button" class="btn btn-secondary btn-lg mr-2" onclick="$('html, body').animate({scrollTop: $('#step2_container').offset().top - 20}, 300);">
                                <i class="feather icon-arrow-up mr-1"></i> Quay lại chỉnh cột
                            </button>
                            <button type="button" id="btn_execute_update" class="btn btn-success btn-lg font-weight-bold px-5">
                                <i class="feather icon-check-circle mr-1"></i> Tôi đồng ý — Cập nhật ngay!
                            </button>
                        </div>

                        <!-- Kết quả sau khi chạy thành công -->
                        <div id="final_success_alert" class="alert alert-success mt-4 p-4 text-center" style="display:none;"></div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    let currentSheetId = '';
    let loadedTabsData = [];
    let currentConfirmToken = '';

    const csrfToken = '{{ csrf_token() }}';

    function formatVnd(num) {
        num = parseInt(num || 0, 10);
        if (num <= 0) return '-';
        return num.toLocaleString('vi-VN') + 'đ';
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // =====================================================================
    // BƯỚC 1: TẢI DANH SÁCH TAB & DỮ LIỆU MẪU TỪ GOOGLE SHEET
    // =====================================================================
    $('#btn_fetch_sheet').on('click', function () {
        const sheetUrl = $('#sheet_url_input').val().trim();
        $('#step1_error').hide();

        if (!sheetUrl) {
            $('#step1_error').text('Vui lòng dán đường link Google Sheet vào ô trên!').show();
            return;
        }

        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Đang đọc Google Sheet...');
        $('#step2_container, #step3_container').hide();

        $.ajax({
            url: '{{ route("admin.tool.price_sheet.fetch") }}',
            type: 'POST',
            data: { _token: csrfToken, sheet_url: sheetUrl },
            success: function (res) {
                $btn.prop('disabled', false).html('<i class="feather icon-download-cloud mr-1"></i> Tải & Xem trước Sheet');

                if (!res.success) {
                    $('#step1_error').text(res.message || 'Không thể đọc file Sheet.').show();
                    return;
                }

                currentSheetId = res.sheet_id;
                loadedTabsData = res.tabs || [];
                $('#loaded_sheet_id_badge').html('Sheet ID: <code>' + escapeHtml(currentSheetId) + '</code>');

                renderStep2Tabs(loadedTabsData);
                $('#step2_container').fadeIn(200);
                $('html, body').animate({ scrollTop: $('#step2_container').offset().top - 20 }, 350);
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html('<i class="feather icon-download-cloud mr-1"></i> Tải & Xem trước Sheet');
                const msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Lỗi kết nối máy chủ khi tải Google Sheet!';
                $('#step1_error').text(msg).show();
            }
        });
    });

    function renderStep2Tabs(tabs) {
        let html = '';

        tabs.forEach(function (tab, idx) {
            // Mặc định tự động bật những Tab có chữ Laptop, Desktop, AIO hoặc nếu file chỉ có 1 Tab duy nhất
            const lowerName = tab.title.toLowerCase();
            const autoChecked = (tabs.length === 1 || lowerName.includes('laptop') || lowerName.includes('desktop') || lowerName.includes('aio') || tab.guess_sku_col >= 0);

            let skuOptions = '<option value="">-- Chọn cột Mã sản phẩm --</option>';
            let priceOptions = '<option value="">-- Chọn cột Giá khuyến mãi --</option>';

            tab.columns.forEach(function (col) {
                const selSku = (col.index === tab.guess_sku_col) ? 'selected' : '';
                const selPrice = (col.index === tab.guess_price_col) ? 'selected' : '';
                skuOptions += `<option value="${col.index}" ${selSku}>${escapeHtml(col.label)}</option>`;
                priceOptions += `<option value="${col.index}" ${selPrice}>${escapeHtml(col.label)}</option>`;
            });

            // Dựng bảng preview 8 dòng đầu
            let thCells = '';
            tab.columns.forEach(function (col) {
                thCells += `<th data-col="${col.index}">Cột ${col.letter}</th>`;
            });

            let bodyRows = '';
            tab.preview_rows.forEach(function (r) {
                bodyRows += '<tr>';
                r.forEach(function (cellVal, cIdx) {
                    bodyRows += `<td data-col="${cIdx}" title="${escapeHtml(cellVal)}">${escapeHtml(cellVal)}</td>`;
                });
                bodyRows += '</tr>';
            });

            html += `
                <div class="sheet-config-card ${autoChecked ? 'active-sheet' : ''}" data-tab-idx="${idx}">
                    <div class="sheet-config-header d-flex justify-content-between align-items-center flex-wrap">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input tab-enable-chk" id="chk_tab_${idx}"
                                   data-idx="${idx}" ${autoChecked ? 'checked' : ''}>
                            <label class="custom-control-label font-weight-bold text-dark" for="chk_tab_${idx}" style="font-size: 15px;">
                                Tab: <span class="text-primary">${escapeHtml(tab.title)}</span>
                                <small class="text-muted font-weight-normal ml-2">(${tab.total_rows} dòng)</small>
                            </label>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary toggle-sample-btn" data-target="#sample_box_${idx}">
                            Ẩn/Hiện bảng xem trước
                        </button>
                    </div>

                    <div class="p-3 tab-body-wrap" style="${autoChecked ? '' : 'opacity: 0.55;'}">
                        <div class="form-row">
                            <div class="form-group col-md-6 mb-2">
                                <label class="font-weight-bold text-primary">1. Cột khớp với Mã sản phẩm (masanpham):</label>
                                <select class="form-control sku-col-select" data-idx="${idx}">
                                    ${skuOptions}
                                </select>
                            </div>
                            <div class="form-group col-md-6 mb-2">
                                <label class="font-weight-bold text-success">2. Cột lấy Giá cập nhật (price_promotion):</label>
                                <select class="form-control price-col-select" data-idx="${idx}">
                                    ${priceOptions}
                                </select>
                            </div>
                        </div>

                        <div id="sample_box_${idx}" class="table-responsive mt-2" style="max-height: 230px;">
                            <table class="table table-bordered table-sm preview-mini-table mb-0" id="sample_table_${idx}">
                                <thead><tr>${thCells}</tr></thead>
                                <tbody>${bodyRows}</tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;
        });

        $('#tabs_mapping_list').html(html);

        // Tô màu cột được gợi ý sẵn ngay khi vừa render
        tabs.forEach(function (_, idx) {
            highlightSelectedColumns(idx);
        });
    }

    function highlightSelectedColumns(idx) {
        const $table = $('#sample_table_' + idx);
        $table.find('td, th').removeClass('col-highlight-sku col-highlight-price');

        const skuCol = $(`.sku-col-select[data-idx="${idx}"]`).val();
        const priceCol = $(`.price-col-select[data-idx="${idx}"]`).val();

        if (skuCol !== '') {
            $table.find(`[data-col="${skuCol}"]`).addClass('col-highlight-sku');
        }
        if (priceCol !== '') {
            $table.find(`[data-col="${priceCol}"]`).addClass('col-highlight-price');
        }
    }

    $(document).on('change', '.sku-col-select, .price-col-select', function () {
        highlightSelectedColumns($(this).data('idx'));
    });

    $(document).on('change', '.tab-enable-chk', function () {
        const $card = $(this).closest('.sheet-config-card');
        const checked = $(this).is(':checked');
        $card.toggleClass('active-sheet', checked);
        $card.find('.tab-body-wrap').css('opacity', checked ? '1' : '0.55');
    });

    $(document).on('click', '.toggle-sample-btn', function () {
        $($(this).data('target')).slideToggle(150);
    });

    // =====================================================================
    // BƯỚC 2 -> BƯỚC 3: KIỂM TRA & XEM TRƯỚC DANH SÁCH CẬP NHẬT GIÁ
    // =====================================================================
    $('#btn_preview_diff').on('click', function () {
        $('#step2_error').hide();
        $('#final_success_alert').hide();
        $('#confirm_action_area').show();

        const mappings = [];
        let validationError = '';

        $('.sheet-config-card').each(function () {
            const idx = $(this).data('tab-idx');
            const tabInfo = loadedTabsData[idx];
            const enabled = $(`#chk_tab_${idx}`).is(':checked');
            const skuCol = $(`.sku-col-select[data-idx="${idx}"]`).val();
            const priceCol = $(`.price-col-select[data-idx="${idx}"]`).val();

            if (enabled) {
                if (skuCol === '' || priceCol === '') {
                    validationError = `Tab "${tabInfo.title}" đang được tích chọn nhưng bạn chưa chọn đủ cột Mã sản phẩm hoặc cột Giá khuyến mãi!`;
                    return false;
                }
                if (skuCol === priceCol) {
                    validationError = `Tab "${tabInfo.title}": Cột Mã sản phẩm và cột Giá không được trùng nhau!`;
                    return false;
                }
                mappings.push({
                    enabled: 1,
                    sheet_name: tabInfo.title,
                    gid: tabInfo.gid,
                    sku_col: skuCol,
                    price_col: priceCol
                });
            }
        });

        if (validationError) {
            $('#step2_error').text(validationError).show();
            return;
        }

        if (mappings.length === 0) {
            $('#step2_error').text('Vui lòng tích chọn ít nhất 1 Tab để cập nhật giá!').show();
            return;
        }

        const goodPriceVal = $('input[name="good_price_option"]:checked').val();
        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Đang đối chiếu dữ liệu với Website...');

        $.ajax({
            url: '{{ route("admin.tool.price_sheet.preview_diff") }}',
            type: 'POST',
            data: {
                _token: csrfToken,
                sheet_id: currentSheetId,
                good_price: goodPriceVal,
                mappings: mappings
            },
            success: function (res) {
                $btn.prop('disabled', false).html('<i class="feather icon-search mr-1"></i> Kiểm tra & Xem danh sách thay đổi giá (Chưa lưu DB)');

                if (!res.success) {
                    $('#step2_error').text(res.message || 'Có lỗi khi đối chiếu dữ liệu.').show();
                    return;
                }

                currentConfirmToken = res.confirm_token;
                renderStep3Preview(res);
                $('#step3_container').fadeIn(200);
                $('html, body').animate({ scrollTop: $('#step3_container').offset().top - 20 }, 350);
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html('<i class="feather icon-search mr-1"></i> Kiểm tra & Xem danh sách thay đổi giá (Chưa lưu DB)');
                const msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Lỗi máy chủ khi kiểm tra dữ liệu!';
                $('#step2_error').text(msg).show();
            }
        });
    });

    function renderStep3Preview(res) {
        const s = res.summary;
        const gpBadge = res.good_price == 1
            ? '<span class="badge badge-danger p-2" style="font-size:13px;">CÓ trừ giảm giá trang chi tiết (good_price = 1)</span>'
            : '<span class="badge badge-secondary p-2" style="font-size:13px;">KHÔNG trừ giảm giá trang chi tiết (good_price = 0)</span>';
        $('#step3_good_price_badge').html(gpBadge);

        $('#summary_cards').html(`
            <div class="col-md-3 col-6 mb-2">
                <div class="p-3 rounded bg-light border text-center">
                    <div class="text-muted small">Tổng SP khớp mã</div>
                    <h4 class="font-weight-bold text-primary mb-0">${s.total_matched}</h4>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-2">
                <div class="p-3 rounded bg-light border text-center">
                    <div class="text-muted small">SP có thay đổi giá / cấu hình</div>
                    <h4 class="font-weight-bold text-success mb-0">${s.changed_count}</h4>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-2">
                <div class="p-3 rounded bg-light border text-center">
                    <div class="text-muted small">Không tìm thấy trên Web</div>
                    <h4 class="font-weight-bold text-danger mb-0">${s.not_found_count}</h4>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-2">
                <div class="p-3 rounded bg-light border text-center">
                    <div class="text-muted small">Trùng lặp >= 2 mã (Đã bỏ qua)</div>
                    <h4 class="font-weight-bold text-warning mb-0">${s.duplicate_count}</h4>
                </div>
            </div>
        `);

        // Báo cáo chi tiết từng Sheet giống hệt giao diện /tool-update-price-csv
        let reportHtml = '';
        (res.sheets_report || []).forEach(function (rep) {
            reportHtml += `<div class="p-3 mb-2 rounded border" style="background:#fafafa;">`;
            reportHtml += `<h6 class="font-weight-bold mb-2">👉 Tab <span class="text-danger">${escapeHtml(rep.sheet_name)}</span> <small class="text-muted">(Mã SP: Cột ${rep.sku_col} | Giá KM: Cột ${rep.price_col}) — Khớp hợp lệ: <strong class="text-success">${rep.matched} SP</strong></small></h6>`;

            if (rep.not_found.length > 0) {
                reportHtml += `<div class="text-danger font-weight-bold small mb-1">❌ Không tìm thấy (${rep.not_found.length} mã):</div>`;
                reportHtml += `<div class="p-2 mb-2 rounded" style="max-height:90px; overflow-y:auto; background:#fef2f2; border:1px solid #fecaca; font-family:monospace; font-size:12px;">${escapeHtml(rep.not_found.join(', '))}</div>`;
            }

            if (rep.found_many.length > 0) {
                reportHtml += `<div class="text-warning font-weight-bold small mb-1">⚠️ Trùng lặp từ 2 cấu hình trở lên trong DB - Đã bỏ qua an toàn (${rep.found_many.length} mã):</div>`;
                reportHtml += `<div class="p-2 rounded" style="max-height:90px; overflow-y:auto; background:#fffbeb; border:1px solid #fcd34d; font-family:monospace; font-size:12px; color:#b45309;">${escapeHtml(rep.found_many.join(', '))}</div>`;
            }
            reportHtml += `</div>`;
        });
        $('#sheets_error_reports').html(reportHtml);

        // Render bảng đối chiếu cuối cùng
        let rowsHtml = '';
        const items = res.items || [];

        if (items.length === 0) {
            rowsHtml = `<tr><td colspan="8" class="text-center text-danger py-4 font-weight-bold">Không có mã sản phẩm nào khớp để cập nhật! Hãy kiểm tra lại cột Mã sản phẩm ở Bước 2.</td></tr>`;
            $('#btn_execute_update').prop('disabled', true);
        } else {
            $('#btn_execute_update').prop('disabled', false);
            items.forEach(function (item, idx) {
                const rowType = item.is_unchanged ? 'unchanged' : 'changed';
                let diffBadge = '<span class="diff-same">Giữ nguyên</span>';
                if (item.diff_promotion > 0) {
                    diffBadge = `<span class="diff-up">+${formatVnd(item.diff_promotion)}</span>`;
                } else if (item.diff_promotion < 0) {
                    diffBadge = `<span class="diff-down">-${formatVnd(Math.abs(item.diff_promotion))}</span>`;
                }

                let basePriceHtml = formatVnd(item.new_price);
                if (item.price_auto_note) {
                    basePriceHtml = `<del class="text-muted small mr-1">${formatVnd(item.old_price)}</del> <strong class="text-primary">${formatVnd(item.new_price)}</strong> <span class="badge badge-info">${escapeHtml(item.price_auto_note)}</span>`;
                }

                rowsHtml += `
                    <tr data-row-type="${rowType}">
                        <td class="text-center">${idx + 1}</td>
                        <td><span class="badge badge-light border">${escapeHtml(item.sheet_name)}</span></td>
                        <td><strong class="text-primary" style="font-family:monospace;">${escapeHtml(item.sheet_sku)}</strong></td>
                        <td style="max-width:300px; white-space:normal;">${escapeHtml(item.name)}</td>
                        <td class="text-right text-muted">${formatVnd(item.old_price_promotion)}</td>
                        <td class="text-right font-weight-bold text-dark" style="background:#f0fdf4;">${formatVnd(item.new_price_promotion)}</td>
                        <td class="text-center">${diffBadge}</td>
                        <td class="text-right">${basePriceHtml}</td>
                    </tr>
                `;
            });
        }

        $('#final_diff_tbody').html(rowsHtml);
    }

    // =====================================================================
    // BƯỚC 3: ĐỒNG Ý & CHÍNH THỨC TRUY VẤN CẬP NHẬT DATABASE
    // =====================================================================
    $('#btn_execute_update').on('click', function () {
        if (!currentConfirmToken) {
            alert('Không tìm thấy phiên xác nhận, vui lòng bấm Kiểm tra lại!');
            return;
        }

        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Đang cập nhật vào Database...');

        $.ajax({
            url: '{{ route("admin.tool.price_sheet.execute") }}',
            type: 'POST',
            data: {
                _token: csrfToken,
                confirm_token: currentConfirmToken
            },
            success: function (res) {
                $btn.prop('disabled', false).html('<i class="feather icon-check-circle mr-1"></i> Tôi đồng ý — Cập nhật ngay!');

                if (!res.success) {
                    alert(res.message || 'Cập nhật thất bại!');
                    return;
                }

                currentConfirmToken = '';
                $('#confirm_action_area').hide();
                $('#final_success_alert').html(`
                    <h4 class="font-weight-bold text-success mb-2">🎉 ${escapeHtml(res.message)}</h4>
                    <p class="mb-3">Trạng thái trừ giảm giá ngoài trang chi tiết: <strong>good_price = ${res.good_price}</strong></p>
                    <button type="button" class="btn btn-primary" onclick="location.reload();">
                        <i class="feather icon-refresh-cw mr-1"></i> Làm đợt cập nhật mới
                    </button>
                `).fadeIn(200);
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html('<i class="feather icon-check-circle mr-1"></i> Tôi đồng ý — Cập nhật ngay!');
                const msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Lỗi kết nối khi thực thi cập nhật giá!';
                alert(msg);
            }
        });
    });
});

function filterFinalRows(type, btn) {
    $(btn).siblings().removeClass('active');
    $(btn).addClass('active');

    const $rows = $('#final_diff_tbody tr[data-row-type]');
    if (type === 'all') {
        $rows.show();
    } else {
        $rows.hide().filter(`[data-row-type="${type}"]`).show();
    }
}
</script>
@endsection