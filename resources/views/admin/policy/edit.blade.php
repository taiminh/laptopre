@extends('templates.admin.master')
@section('content')
<div class="pcoded-main-container">
    <div class="pcoded-content">
        <!-- [ breadcrumb ] start -->
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <div class="page-header-title">
                            <h5 class="m-b-10">Quản lý câu hỏi &amp; điều khoản (Song ngữ Việt - Anh)</h5>
                        </div>
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.policy.index') }}">Quản lý câu hỏi &amp; điều khoản</a></li>
                            <li class="breadcrumb-item">Sửa bài viết #{{ $policy->id }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                        <h5 class="mb-2 mb-md-0">Cập nhật Chính sách / FAQ #{{ $policy->id }}</h5>

                        <div class="d-flex flex-wrap" style="gap: 8px;">
                            <button type="button" id="btn_toggle_en_panel" class="btn btn-outline-primary font-weight-bold" onclick="toggleEnPanel()">
                                🇬🇧 Mở bản Tiếng Anh (EN — không ưu tiên)
                            </button>
                            <button type="button" id="btn_generate_en_top" class="btn btn-primary font-weight-bold shadow-sm" onclick="generateEnglishByAi()">
                                <i class="feather icon-zap mr-1"></i> Tự động Generate bài Tiếng Anh (Chuẩn format VI)
                            </button>
                        </div>
                    </div>

                    <div class="card-body">
                        @include('errors.msg')
                        <div id="ai_global_alert" class="alert" style="display:none;"></div>

                        <form id="policyMainForm" action="{{ route('admin.policy.update', $policy->id) }}" method="post" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <!-- KHỐI 1: PHÂN LOẠI & HIỂN THỊ -->
                            <div class="p-3 mb-4 rounded" style="background:#f8fafc; border:1px solid #cbd5e1;">
                                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                                    <h6 class="font-weight-bold text-primary mb-0"><i class="feather icon-settings"></i> 1. Phân loại &amp; Trạng thái hiển thị</h6>
                                    <button type="submit" class="btn btn-sm btn-success px-4 font-weight-bold"><i class="feather icon-save"></i> Lưu cập nhật</button>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-4">
                                        <label class="font-weight-bold">Danh mục chính sách</label>
                                        <select class="form-control" name="category_id">
                                            <option value="">-- Chọn danh mục --</option>
                                            @foreach($categories as $category)
                                                <option value="{{ $category->id }}" {{ old('category_id', $policy->category_id) == $category->id ? 'selected' : '' }}>
                                                    {{ !empty($category->tree_level) ? '└── ' : '📁 ' }}{{ $category->name }}{{ !empty($category->name_en) ? ' (' . $category->name_en . ')' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <label class="font-weight-bold">Bài viết cha (nếu có)</label>
                                        <select class="form-control" name="parent_id">
                                            <option value="0">-- Không (Bài viết gốc) --</option>
                                            @foreach($policies as $poli)
                                                <option value="{{ $poli->id }}" {{ old('parent_id', $policy->parent_id) == $poli->id ? 'selected' : '' }}>
                                                    {{ $poli->question }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group col-md-2">
                                        <label class="font-weight-bold">Số thứ tự</label>
                                        <input type="number" class="form-control" name="position" value="{{ old('position', $policy->position) }}">
                                    </div>

                                    <div class="form-group col-md-2">
                                        <label class="font-weight-bold">Hiện trang chủ</label>
                                        <select class="form-control" name="home">
                                            <option value="0" {{ old('home', $policy->home) == 0 ? 'selected' : '' }}>Ẩn</option>
                                            <option value="1" {{ old('home', $policy->home) == 1 ? 'selected' : '' }}>Hiện</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-row mb-0">
                                    <div class="form-group col-md-3 mb-md-0">
                                        <label class="font-weight-bold">Trạng thái web Tiếng Việt</label>
                                        <select class="form-control" name="type">
                                            <option value="active" {{ old('type', $policy->type) == 'active' ? 'selected' : '' }}>Hiện (Active)</option>
                                            <option value="hide" {{ old('type', $policy->type) == 'hide' ? 'selected' : '' }}>Ẩn (Hide)</option>
                                        </select>
                                    </div>

                                    <div class="form-group col-md-3 mb-md-0">
                                        <label class="font-weight-bold text-primary">Menu web Tiếng Anh (is_en)</label>
                                        <select class="form-control" name="is_en" id="is_en_select">
                                            <option value="1" {{ old('is_en', $policy->is_en ?? 0) == 1 ? 'selected' : '' }}>✅ Hiện trên menu Tiếng Anh</option>
                                            <option value="0" {{ old('is_en', $policy->is_en ?? 0) == 0 ? 'selected' : '' }}>🚫 Ẩn khỏi menu Tiếng Anh</option>
                                        </select>
                                    </div>

                                    <div class="form-group col-md-3 mb-md-0">
                                        <label class="font-weight-bold">Icon FontAwesome</label>
                                        <input type="text" class="form-control" name="font_awesome" value="{{ old('font_awesome', $policy->font_awesome) }}">
                                    </div>

                                    <div class="form-group col-md-3 mb-0">
                                        <label class="font-weight-bold">Hình / Icon trang chủ</label>
                                        <input type="file" accept="image/*" class="form-control" name="icon"
                                            data-std-w="160" data-std-h="160" data-std-label="Icon chính sách trang chủ">
                                        @if(!empty($policy->icon))
                                            <img src="/upload/{{ $policy->icon }}" class="mt-2 rounded border p-1" alt="icon" width="60">
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- KHỐI 2: QUY TẮC STYLE CHUNG & ẢNH MOBILE THAY THẾ (ƯU TIÊN MOBILE) -->
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <details class="p-3 rounded mb-3" style="background:#f0f7ff; border:1px solid #bfdbfe;">
                                        <summary class="font-weight-bold text-primary" style="cursor:pointer;">
                                            📐 Quy tắc trình bày chung cho tất cả bài viết Policy (H2 / H3 / H4 / P / Span / Icon / Line-height)
                                        </summary>
                                        <div class="mt-2 small text-dark" style="line-height:1.65;">
                                            <ul class="mb-0 pl-3">
                                                <li><strong>Khối chữ (.th-policy-article):</strong> Desktop <code>15.5px / line-height 1.72</code>, Mobile <code>14.5px / line-height 1.68</code>, màu chữ <code>#334155</code>.</li>
                                                <li><strong>H2:</strong> <code>20px</code> (Mobile <code>18px</code>), đậm <code>800</code>, <code>line-height 1.38</code>, màu <code>#1b7ad8</code>, gạch chân nhạt cho H2 mặc định.</li>
                                                <li><strong>H3:</strong> <code>17px</code> (Mobile <code>15.5px</code>), đậm <code>700</code>, <code>line-height 1.42</code>, màu <code>#0f172a</code>. | <strong>H4:</strong> <code>15.5px</code>, đậm <code>700</code>, <code>line-height 1.45</code>, màu <code>#1e293b</code>.</li>
                                                <li><strong>P &amp; Span:</strong> P cách dưới <code>12px</code> (căn trái), Span kế thừa <code>line-height</code> giữ nguyên badge/tag; không phá bố cục card đang có.</li>
                                                <li><strong>Icon:</strong> Căn giữa <code>line-height: 1</code>, tự cách chữ <code>6–8px</code>; icon check xanh <code>#16a34a</code>, cảnh báo vàng <code>#d97706</code>, lỗi đỏ <code>#dc2626</code>.</li>
                                            </ul>
                                        </div>
                                    </details>
                                </div>

                                <div class="col-md-12">
                                    <div class="p-3 rounded" style="background:#ecfdf5; border:1px solid #a7f3d0;">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-2" style="gap:8px;">
                                            <h6 class="font-weight-bold text-success mb-0">
                                                📱 Ảnh Mobile thay thế trong bài Policy (Ưu tiên Mobile — để trống sẽ dùng ảnh Desktop)
                                            </h6>
                                            <small class="text-muted">Upload ảnh riêng cho điện thoại; ngoài giao diện tự động đổi theo màn hình &le; 767px</small>
                                        </div>

                                        <div class="row align-items-center p-2 mb-3 bg-white rounded border mx-0">
                                            <div class="col-md-4 mb-2 mb-md-0">
                                                <strong class="d-block text-dark">Ảnh đại diện / Cover Mobile riêng:</strong>
                                                <small class="text-muted">Tùy chọn (thay thế ảnh icon trang chủ trên Mobile nếu cần)</small>
                                            </div>
                                            <div class="col-md-5 mb-2 mb-md-0">
                                                <input type="file" accept="image/*" class="form-control-file" name="image_mobile">
                                            </div>
                                            <div class="col-md-3">
                                                @if(!empty($policy->image_mobile))
                                                    <div class="d-flex align-items-center" style="gap:8px;">
                                                        <img src="/upload/{{ $policy->image_mobile }}" alt="Mobile cover" class="rounded border" style="max-height:46px;">
                                                        <label class="mb-0 small text-danger" style="cursor:pointer;">
                                                            <input type="checkbox" name="remove_image_mobile" value="1"> Xóa
                                                        </label>
                                                    </div>
                                                @else
                                                    <small class="text-muted">Chưa có (dùng ảnh Desktop)</small>
                                                @endif
                                            </div>
                                        </div>

                                        @if(!empty($desktopImages))
                                            <div class="table-responsive bg-white rounded border">
                                                <table class="table table-sm table-bordered mb-0">
                                                    <thead class="thead-light">
                                                        <tr>
                                                            <th style="width:36%;">Ảnh Desktop trong bài ({{ count($desktopImages) }} ảnh)</th>
                                                            <th style="width:44%;">Ảnh Mobile thay thế (Upload hoặc dán link)</th>
                                                            <th style="width:20%;">Xem trước Mobile</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($desktopImages as $imgIdx => $deskUrl)
                                                            @php
                                                                $normKey = \App\Support\ResponsiveImageHelper::normalizeImgKey($deskUrl);
                                                                $mobUrl = $mobileImagesMap[$deskUrl] ?? ($mobileImagesMap[$normKey] ?? '');
                                                            @endphp
                                                            <tr>
                                                                <td style="vertical-align:middle;">
                                                                    <input type="hidden" name="mobile_img_desktop[{{ $imgIdx }}]" value="{{ $normKey }}">
                                                                    <img src="{{ $deskUrl }}" alt="Desktop {{ $imgIdx + 1 }}" class="rounded border mb-1" style="max-height:68px;max-width:100%;object-fit:contain;">
                                                                    <div class="text-muted text-truncate" style="max-width:260px;font-size:11.5px;" title="{{ $deskUrl }}">{{ $deskUrl }}</div>
                                                                </td>
                                                                <td style="vertical-align:middle;">
                                                                    <input type="file" accept="image/*" class="form-control-file mb-1" name="mobile_img_file[{{ $imgIdx }}]" style="font-size:12.5px;">
                                                                    <input type="text" class="form-control form-control-sm" name="mobile_img_url[{{ $imgIdx }}]" value="{{ $mobUrl }}" placeholder="/upload/... (để trống = dùng ảnh Desktop)">
                                                                </td>
                                                                <td style="vertical-align:middle;">
                                                                    @if($mobUrl !== '')
                                                                        <img src="{{ $mobUrl }}" alt="Mobile {{ $imgIdx + 1 }}" class="rounded border border-success mb-1 d-block" style="max-height:58px;max-width:100%;object-fit:contain;">
                                                                        <label class="mb-0 small text-danger" style="cursor:pointer;">
                                                                            <input type="checkbox" name="mobile_img_remove[{{ $imgIdx }}]" value="1"> Xoá ảnh Mobile
                                                                        </label>
                                                                    @else
                                                                        <small class="text-muted">Đang dùng ảnh Desktop</small>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <div class="text-muted small">Bài viết hiện chưa có thẻ <code>&lt;img&gt;</code> nào trong nội dung. Sau khi chèn ảnh vào bài và bấm Lưu, danh sách map ảnh Mobile sẽ tự hiện ở đây.</div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- KHỐI 3: SOẠN THẢO TIẾNG VIỆT (FULL RỘNG MẶC ĐỊNH, ĐẨY EN SANG BÊN PHẢI THU GỌN) -->
                            <div class="row">
                                <!-- ==================== CỘT CHÍNH: TIẾNG VIỆT ==================== -->
                                <div id="policy_vi_col" class="col-12 mb-4">
                                    <div class="lang-column-card card-vi">
                                        <div class="lang-column-header">
                                            <h6 class="font-weight-bold mb-0 text-dark">🇻🇳 BẢN TIẾNG VIỆT (*)</h6>
                                            <span class="badge badge-danger">Bài gốc</span>
                                        </div>

                                        <div class="lang-column-body">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Tiêu đề Tiếng Việt (*):</label>
                                                <input type="text" class="form-control" id="question_vi" name="question"
                                                       value="{{ old('question', $policy->question) }}"
                                                       onblur="if(!document.getElementById('slug_vi').value) generateSlugField('question_vi', 'slug_vi');">
                                            </div>

                                            <div class="form-row">
                                                <div class="form-group col-md-7">
                                                    <label class="font-weight-bold">Slug Tiếng Việt:</label>
                                                    <input type="text" class="form-control form-control-sm" id="slug_vi" name="slug"
                                                           value="{{ old('slug', $policy->slug) }}">
                                                </div>
                                                <div class="form-group col-md-5">
                                                    <label class="font-weight-bold">Tóm tắt trang chủ:</label>
                                                    <input type="text" class="form-control form-control-sm" id="summary_vi" name="summary"
                                                           value="{{ old('summary', $policy->summary) }}">
                                                </div>
                                            </div>

                                            <!-- Thanh nút gọn nhẹ -->
                                            <div class="mb-2">
                                                <button type="button" class="btn btn-sm btn-outline-info mr-1" onclick="openImageManagerInsert('vi')">
                                                    <i class="feather icon-image"></i> + Chèn ảnh
                                                </button>
                                                <button type="button" id="btn_toggle_code_vi" class="btn btn-sm btn-outline-dark mr-1" onclick="toggleRawCodeBox('vi')">
                                                    <i class="feather icon-file-text"></i> Mã HTML gốc
                                                </button>
                                                <button type="button" id="btn_ck_vi" class="btn btn-sm btn-outline-secondary" onclick="toggleCkEditorMode('vi')">
                                                    CKEditor
                                                </button>
                                            </div>

                                            <div id="raw_code_wrap_vi" class="mb-3" style="display:none;">
                                                <textarea class="form-control ai-code-textarea" id="answer_vi" rows="10" spellcheck="false"
                                                          name="answer" oninput="schedulePreview('vi')">{{ old('answer', $policy->answer) }}</textarea>
                                            </div>

                                            <div class="ai-preview-wrapper">
                                                <div class="ai-preview-header">
                                                    <span>Nội dung hiển thị Tiếng Việt</span>
                                                    <small>Click chữ để sửa • Click đúp ảnh để thay hình</small>
                                                </div>
                                                <iframe id="preview_iframe_vi" class="ai-preview-iframe"></iframe>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- ==================== CỘT PHỤ: TIẾNG ANH (ẨN MẶC ĐỊNH ĐỂ ƯU TIÊN MOBILE/VI) ==================== -->
                                <div id="policy_en_col" class="col-xl-6 col-lg-6 mb-4" style="display:none;">
                                    <div class="lang-column-card card-en">
                                        <div class="lang-column-header">
                                            <div>
                                                <h6 class="font-weight-bold mb-0 text-primary d-inline-block">🇬🇧 BẢN TIẾNG ANH (EN)</h6>
                                                <span id="en_status_badge" class="badge {{ !empty($policy->answer_en) ? 'badge-success' : 'badge-warning' }} ml-1">
                                                    {{ !empty($policy->answer_en) ? 'Đã có bản EN' : 'Chưa dịch' }}
                                                </span>
                                            </div>

                                            <button type="button" id="btn_generate_en_col" class="btn btn-sm btn-primary font-weight-bold" onclick="generateEnglishByAi()">
                                                <i class="feather icon-refresh-cw mr-1"></i> Generate lại Tiếng Anh
                                            </button>
                                        </div>

                                        <div class="lang-column-body">
                                            <div class="form-group">
                                                <label class="font-weight-bold text-primary">Tiêu đề Tiếng Anh:</label>
                                                <input type="text" class="form-control" id="question_en" name="question_en"
                                                       placeholder="Bấm nút Generate để dịch tự động..."
                                                       value="{{ old('question_en', $policy->question_en) }}"
                                                       onblur="if(!document.getElementById('slug_en').value) generateSlugField('question_en', 'slug_en');">
                                            </div>

                                            <div class="form-row">
                                                <div class="form-group col-md-7">
                                                    <label class="font-weight-bold">Slug Tiếng Anh:</label>
                                                    <input type="text" class="form-control form-control-sm" id="slug_en" name="slug_en"
                                                           value="{{ old('slug_en', $policy->slug_en) }}">
                                                </div>
                                                <div class="form-group col-md-5">
                                                    <label class="font-weight-bold">Tóm tắt Tiếng Anh:</label>
                                                    <input type="text" class="form-control form-control-sm" id="summary_en" name="summary_en"
                                                           value="{{ old('summary_en', $policy->summary_en) }}">
                                                </div>
                                            </div>

                                            <!-- Thanh nút gọn nhẹ -->
                                            <div class="mb-2">
                                                <button type="button" class="btn btn-sm btn-outline-info mr-1" onclick="openImageManagerInsert('en')">
                                                    <i class="feather icon-image"></i> + Chèn ảnh
                                                </button>
                                                <button type="button" id="btn_toggle_code_en" class="btn btn-sm btn-outline-dark mr-1" onclick="toggleRawCodeBox('en')">
                                                    <i class="feather icon-file-text"></i> Mã HTML gốc
                                                </button>
                                                <button type="button" id="btn_ck_en" class="btn btn-sm btn-outline-secondary" onclick="toggleCkEditorMode('en')">
                                                    CKEditor
                                                </button>
                                            </div>

                                            <div id="raw_code_wrap_en" class="mb-3" style="display:none;">
                                                <textarea class="form-control ai-code-textarea" id="answer_en" rows="10" spellcheck="false"
                                                          name="answer_en" oninput="schedulePreview('en')">{{ old('answer_en', $policy->answer_en) }}</textarea>
                                            </div>

                                            <div class="ai-preview-wrapper">
                                                <div class="ai-preview-header">
                                                    <span>Nội dung hiển thị Tiếng Anh</span>
                                                    <small>Click chữ để sửa • Click đúp ảnh để thay hình</small>
                                                </div>
                                                <iframe id="preview_iframe_en" class="ai-preview-iframe"></iframe>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="mt-0">
                            <div class="d-flex align-items-center">
                                <button type="submit" class="px-5 btn btn-primary btn-lg font-weight-bold"><i class="feather icon-save"></i> Cập nhật bài viết</button>
                                <a href="{{ route('admin.policy.index') }}" class="px-4 btn btn-secondary btn-lg ml-2">Quay lại</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    textarea.ai-code-textarea, textarea.ai-code-textarea:focus {
        font-family: Consolas, Monaco, monospace !important;
        font-size: 13px !important;
        line-height: 1.55 !important;
        background: #fff !important;
        color: #0f172a !important;
        border: 1px solid #94a3b8 !important;
        border-radius: 6px !important;
        padding: 10px !important;
    }
    .lang-column-card { border: 2px solid #e2e8f0; border-radius: 10px; background: #fff; height: 100%; overflow: hidden; }
    .lang-column-card.card-vi { border-top: 4px solid #dc2626; }
    .lang-column-card.card-en { border-top: 4px solid #0159A0; }
    .lang-column-header { padding: 12px 16px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; }
    .lang-column-body { padding: 16px; }
    .ai-preview-wrapper { border: 2px solid #10b981; border-radius: 8px; background: #fff; overflow: hidden; }
    .ai-preview-header { background: #ecfdf5; padding: 8px 12px; border-bottom: 1px solid #a7f3d0; font-size: 12.5px; font-weight: 600; color: #065f46; display: flex; justify-content: space-between; }
    .ai-preview-iframe { width: 100%; min-height: 500px; border: 0; background: #fff; display: block; }
</style>

<script src="/templates/admin/ckeditor/ckeditor.js"></script>
<script>
    var ckInstances = { vi: null, en: null };
    var savedStylesCache = { vi: '', en: '' };
    var previewTimers = { vi: null, en: null };

    function syncVisualToTextarea(lang) {
        if (ckInstances[lang]) {
            ckInstances[lang].updateElement();
            return;
        }
        var iframe = document.getElementById('preview_iframe_' + lang);
        var ta = document.getElementById('answer_' + lang);
        if (iframe && iframe.contentDocument && ta) {
            var canvas = iframe.contentDocument.getElementById('ai-editable-canvas');
            if (canvas && canvas.getAttribute('data-empty-placeholder') !== '1') {
                ta.value = savedStylesCache[lang] + canvas.innerHTML.trim();
            }
        }
    }

    // =========================================================================
    // NÚT TỰ ĐỘNG GENERATE TIẾNG ANH BẰNG GEMINI (KHÔNG CẦN CRON)
    // =========================================================================
    function generateEnglishByAi() {
        syncVisualToTextarea('vi');

        var viQuestion = document.getElementById('question_vi').value.trim();
        var viSummary  = document.getElementById('summary_vi').value.trim();
        var viAnswer   = document.getElementById('answer_vi').value.trim();

        if (!viQuestion && !viAnswer) {
            alert('Bài viết Tiếng Việt đang trống, hãy nhập nội dung Tiếng Việt trước!');
            return;
        }

        var btnTop = document.getElementById('btn_generate_en_top');
        var btnCol = document.getElementById('btn_generate_en_col');
        var alertBox = document.getElementById('ai_global_alert');

        btnTop.disabled = true;
        btnCol.disabled = true;
        btnCol.innerHTML = '<span class="spinner-border spinner-border-sm mr-1"></span> Đang dịch...';
        btnTop.innerHTML = '<span class="spinner-border spinner-border-sm mr-1"></span> Đang tự động dịch sang Tiếng Anh (5 - 15 giây)...';

        alertBox.className = 'alert alert-info font-weight-bold';
        alertBox.textContent = '⏳ AI đang chuyển ngữ toàn bộ bài viết Tiếng Việt sang Tiếng Anh và giữ nguyên 100% khung giao diện, bảng biểu, hình ảnh...';
        alertBox.style.display = 'block';

        $.ajax({
            url: '{{ route("admin.policy.translate_ai", $policy->id) }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                question: viQuestion,
                summary: viSummary,
                answer: viAnswer
            },
            success: function (res) {
                btnTop.disabled = false;
                btnCol.disabled = false;
                btnTop.innerHTML = '<i class="feather icon-zap mr-1"></i> Tự động Generate bài Tiếng Anh (Chuẩn format VI)';
                btnCol.innerHTML = '<i class="feather icon-refresh-cw mr-1"></i> Generate lại Tiếng Anh';

                if (!res.success) {
                    alertBox.className = 'alert alert-danger font-weight-bold';
                    alertBox.textContent = '❌ ' + (res.message || 'Không thể dịch bài viết!');
                    return;
                }

                // Điền ngay dữ liệu mới vào cột Tiếng Anh
                document.getElementById('question_en').value = res.question_en || '';
                document.getElementById('slug_en').value     = res.slug_en || '';
                if (res.summary_en) {
                    document.getElementById('summary_en').value = res.summary_en;
                }

                if (ckInstances['en']) {
                    ckInstances['en'].setData(res.answer_en || '');
                } else {
                    document.getElementById('answer_en').value = res.answer_en || '';
                    renderLivePreview('en');
                }

                // Tự động bật công tắc hiển thị trên menu Tiếng Anh (is_en = 1)
                document.getElementById('is_en_select').value = '1';
                var badge = document.getElementById('en_status_badge');
                badge.className = 'badge badge-success ml-1';
                badge.textContent = 'Đã có bản EN';

                alertBox.className = 'alert alert-success font-weight-bold';
                alertBox.textContent = '✅ ' + res.message;
            },
            error: function (xhr) {
                btnTop.disabled = false;
                btnCol.disabled = false;
                btnTop.innerHTML = '<i class="feather icon-zap mr-1"></i> Tự động Generate bài Tiếng Anh (Chuẩn format VI)';
                btnCol.innerHTML = '<i class="feather icon-refresh-cw mr-1"></i> Generate lại Tiếng Anh';

                var msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Lỗi kết nối hoặc bài quá dài gây quá thời gian chờ!';
                alertBox.className = 'alert alert-danger font-weight-bold';
                alertBox.textContent = '❌ ' + msg;
            }
        });
    }

    // =========================================================================
    // CÁC HÀM HỖ TRỢ SỬA TRỰC TIẾP CHỮ, ĐỔI ẢNH & MÃ HTML GỌN NHẸ
    // =========================================================================
    function toggleEnPanel() {
        var viCol = document.getElementById('policy_vi_col');
        var enCol = document.getElementById('policy_en_col');
        var btn = document.getElementById('btn_toggle_en_panel');
        if (!viCol || !enCol) return;
        var isHidden = (enCol.style.display === 'none');
        if (isHidden) {
            viCol.className = 'col-xl-6 col-lg-6 mb-4';
            enCol.style.display = '';
            if (btn) btn.textContent = 'Ẩn bản Tiếng Anh (EN)';
            renderLivePreview('en');
        } else {
            enCol.style.display = 'none';
            viCol.className = 'col-12 mb-4';
            if (btn) btn.textContent = '🇬🇧 Mở bản Tiếng Anh (EN — không ưu tiên)';
        }
    }

    function toggleRawCodeBox(lang) {
        var box = document.getElementById('raw_code_wrap_' + lang);
        box.style.display = (box.style.display === 'none') ? 'block' : 'none';
    }

    function makeSlug(str) {
        if (!str) return '';
        return str.toLowerCase()
            .replace(/à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ/g, 'a')
            .replace(/è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ/g, 'e')
            .replace(/ì|í|ị|ỉ|ĩ/g, 'i')
            .replace(/ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ/g, 'o')
            .replace(/ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ/g, 'u')
            .replace(/ỳ|ý|ỵ|ỷ|ỹ/g, 'y')
            .replace(/đ/g, 'd')
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/[\s-]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    function generateSlugField(sourceId, targetId) {
        var src = document.getElementById(sourceId);
        var dst = document.getElementById(targetId);
        if (src && dst) dst.value = makeSlug(src.value);
    }

    function schedulePreview(lang) {
        clearTimeout(previewTimers[lang]);
        previewTimers[lang] = setTimeout(function() { renderLivePreview(lang); }, 250);
    }

    function renderLivePreview(lang) {
        var iframe = document.getElementById('preview_iframe_' + lang);
        var ta = document.getElementById('answer_' + lang);
        if (!iframe || !ta) return;

        var rawHtml = ckInstances[lang] ? ckInstances[lang].getData() : ta.value;
        var styleBlocks = [];
        var bodyContent = (rawHtml || '').replace(/<style\b[^>]*>[\s\S]*?<\/style>/gi, function(m) {
            styleBlocks.push(m);
            return '';
        });
        savedStylesCache[lang] = styleBlocks.length ? (styleBlocks.join('\n') + '\n') : '';

        var isEmpty = (!rawHtml || rawHtml.trim() === '');
        var editableAttr = !ckInstances[lang] ? 'contenteditable="true"' : '';
        var placeholderAttr = isEmpty ? 'data-empty-placeholder="1"' : '';

        var innerHtml = isEmpty
            ? '<p style="color:#94a3b8;text-align:center;padding:40px 10px;">Chưa có nội dung. Bấm vào đây để gõ hoặc dùng nút Generate Tiếng Anh.</p>'
            : bodyContent;

        var docHtml = '<!DOCTYPE html><html><head><meta charset="utf-8">' +
            '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">' +
            '<link rel="stylesheet" href="/templates/laptopre/assets/css/policy.css">' +
            '<style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;margin:0;padding:16px;color:#334155;line-height:1.72;background:#fff;}#ai-editable-canvas{outline:none;min-height:450px;}#ai-editable-canvas img:hover{outline:3px dashed #0159A0;cursor:pointer;}</style>' +
            savedStylesCache[lang] +
            '</head><body><div id="ai-editable-canvas" class="article-content th-policy-article" ' + editableAttr + ' ' + placeholderAttr + '>' + innerHtml + '</div></body></html>';

        iframe.onload = function() {
            try {
                var innerDoc = iframe.contentDocument || iframe.contentWindow.document;
                var canvas = innerDoc.getElementById('ai-editable-canvas');
                if (!canvas || ckInstances[lang]) return;

                canvas.addEventListener('focus', function() {
                    if (canvas.getAttribute('data-empty-placeholder') === '1') {
                        canvas.removeAttribute('data-empty-placeholder');
                        canvas.innerHTML = '<p><br></p>';
                    }
                });

                canvas.addEventListener('click', function(e) {
                    if (e.target.closest && e.target.closest('a')) e.preventDefault();
                });

                canvas.querySelectorAll('img').forEach(function(imgEl) {
                    imgEl.title = 'Click đúp vào ảnh để đổi hình khác';
                    imgEl.addEventListener('dblclick', function(ev) {
                        ev.preventDefault();
                        window.open('/laravel-filemanager?type=Images', 'FileManagerSwap', 'width=980,height=660');
                        window.SetUrl = function(items) {
                            var url = Array.isArray(items) && items.length ? (items[0].url || items[0]) : items;
                            if (url) {
                                imgEl.setAttribute('src', url);
                                ta.value = savedStylesCache[lang] + canvas.innerHTML.trim();
                            }
                        };
                    });
                });

                canvas.addEventListener('input', function() {
                    canvas.removeAttribute('data-empty-placeholder');
                    ta.value = savedStylesCache[lang] + canvas.innerHTML.trim();
                });
            } catch (e) {}
        };

        iframe.srcdoc = docHtml;
    }

    function openImageManagerInsert(lang) {
        window.open('/laravel-filemanager?type=Images', 'FileManagerInsert', 'width=980,height=660');
        window.SetUrl = function(items) {
            var url = Array.isArray(items) && items.length ? (items[0].url || items[0]) : items;
            if (!url) return;
            var imgTag = '<img src="' + url + '" alt="" style="max-width:100%;height:auto;" />';
            if (ckInstances[lang]) {
                ckInstances[lang].insertHtml(imgTag);
            } else {
                syncVisualToTextarea(lang);
                var ta = document.getElementById('answer_' + lang);
                ta.value = ta.value + '\n' + imgTag;
                renderLivePreview(lang);
            }
        };
    }

    function toggleCkEditorMode(lang) {
        var textareaId = 'answer_' + lang;
        var rawWrap = document.getElementById('raw_code_wrap_' + lang);
        var btn = document.getElementById('btn_ck_' + lang);

        if (ckInstances[lang]) {
            var data = ckInstances[lang].getData();
            ckInstances[lang].destroy();
            ckInstances[lang] = null;
            document.getElementById(textareaId).value = data;
            rawWrap.style.display = 'none';
            btn.className = 'btn btn-sm btn-outline-secondary';
            btn.textContent = 'CKEditor';
            renderLivePreview(lang);
        } else {
            syncVisualToTextarea(lang);
            rawWrap.style.display = 'block';
            ckInstances[lang] = CKEDITOR.replace(textareaId, {
                allowedContent: true,
                entities: false,
                height: 360,
                filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
                filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token={{ csrf_token() }}',
                filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
                filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token={{ csrf_token() }}'
            });
            ckInstances[lang].on('change', function() { schedulePreview(lang); });
            btn.className = 'btn btn-sm btn-warning';
            btn.textContent = 'Tắt CKEditor';
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        renderLivePreview('vi');
        renderLivePreview('en');

        document.getElementById('policyMainForm').addEventListener('submit', function() {
            syncVisualToTextarea('vi');
            syncVisualToTextarea('en');
        });
    });
</script>
@endsection