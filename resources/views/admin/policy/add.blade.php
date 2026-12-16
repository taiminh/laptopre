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
                                <li class="breadcrumb-item">Thêm mới câu hỏi & điều khoản</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                            <h5 class="mb-2 mb-md-0">Thêm mới Chính sách / FAQ (Hiển thị song song Việt - Anh)</h5>

                            <!-- THANH CHỌN CHẾ ĐỘ XEM ĐỐI CHIẾU TIẾNG VIỆT & TIẾNG ANH -->
                            <div class="btn-group btn-group-sm lang-layout-switcher" role="group">
                                <button type="button" id="btn_mode_split" class="btn btn-outline-primary active" onclick="setLanguageViewMode('split')">
                                    <i class="feather icon-layout"></i> Song song Việt | Anh
                                </button>
                                <button type="button" id="btn_mode_stack" class="btn btn-outline-primary" onclick="setLanguageViewMode('stack')">
                                    <i class="feather icon-align-justify"></i> Xếp dọc rộng 100%
                                </button>
                                <button type="button" id="btn_mode_vi" class="btn btn-outline-primary" onclick="setLanguageViewMode('vi')">
                                    🇻🇳 Chỉ Tiếng Việt
                                </button>
                                <button type="button" id="btn_mode_en" class="btn btn-outline-primary" onclick="setLanguageViewMode('en')">
                                    🇬🇧 Chỉ Tiếng Anh
                                </button>
                            </div>
                        </div>

                        <div class="card-body">
                            @include('errors.msg')
                            <form id="policyMainForm" action="{{ route('admin.policy.store') }}" method="post" enctype="multipart/form-data">
                                @csrf
                                

                                <!-- KHỐI 1: CẤU HÌNH CHUNG -->
                                <div class="p-3 mb-4 rounded" style="background:#f8fafc; border:1px solid #cbd5e1;">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                                        <h6 class="font-weight-bold text-primary mb-0"><i class="feather icon-settings"></i> 1. Phân loại &amp; Trạng thái hiển thị</h6>
                                        <button type="submit" class="btn btn-sm btn-primary px-4"><i class="feather icon-save"></i> Đăng bài viết</button>
                                    </div>

                                    <div class="form-row">
                                        <div class="form-group col-md-4">
                                            <label class="font-weight-bold">Danh mục chính sách</label>
                                            <select class="form-control" name="category_id">
                                                <option value="">-- Chọn danh mục --</option>
                                                @foreach($categories as $category)
                                                    <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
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
                                                    <option value="{{ $poli->id }}" {{ old('parent_id') == $poli->id ? 'selected' : '' }}>
                                                        {{ $poli->question }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="form-group col-md-2">
                                            <label class="font-weight-bold">Số thứ tự</label>
                                            <input type="number" class="form-control" id="position" placeholder="Số thứ tự"
                                                name="position" value="{{ old('position', 1) }}">
                                        </div>

                                        <div class="form-group col-md-2">
                                            <label class="font-weight-bold">Hiển thị trang chủ</label>
                                            <select class="form-control" name="home">
                                                <option value="0" {{ old('home', 0) == 0 ? 'selected' : '' }}>Ẩn</option>
                                                <option value="1" {{ old('home') == 1 ? 'selected' : '' }}>Hiện</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="form-row mb-0">
                                        <div class="form-group col-md-3 mb-md-0">
                                            <label class="font-weight-bold">Trạng thái Tiếng Việt</label>
                                            <select class="form-control" name="type">
                                                <option value="active" {{ old('type', 'active') == 'active' ? 'selected' : '' }}>Hiện (Active)</option>
                                                <option value="hide" {{ old('type') == 'hide' ? 'selected' : '' }}>Ẩn (Hide)</option>
                                            </select>
                                        </div>

                                        <div class="form-group col-md-3 mb-md-0">
                                            <label class="font-weight-bold text-primary">Hiển thị trang Tiếng Anh (EN)</label>
                                            <select class="form-control" name="is_en" id="is_en_select">
                                                <option value="0" {{ old('is_en', 0) == 0 ? 'selected' : '' }}>Tắt (Chỉ hiện Tiếng Việt)</option>
                                                <option value="1" {{ old('is_en') == 1 ? 'selected' : '' }}>Bật (Cho khách ngoại quốc xem)</option>
                                            </select>
                                        </div>

                                        <div class="form-group col-md-3 mb-md-0">
                                            <label class="font-weight-bold">Icon FontAwesome</label>
                                            <input type="text" class="form-control" id="font_awesome" name="font_awesome"
                                                value="{{ old('font_awesome') }}">
                                        </div>

                                        <div class="form-group col-md-3 mb-0">
                                            <label class="font-weight-bold">Hình / Icon trang chủ (Desktop)</label>
                                            <input type="file" accept="image/*" class="form-control" id="icon" name="icon"
                                                data-std-w="160" data-std-h="160" data-std-label="Icon chính sách trang chủ">
                                        </div>
                                        <div class="form-group col-md-12 mt-2 mb-0">
                                            <label class="font-weight-bold text-success">📱 Ảnh Cover Mobile thay thế (tùy chọn — để trống dùng ảnh Desktop):</label>
                                            <input type="file" accept="image/*" class="form-control-file" name="image_mobile">
                                        </div>
                                    </div>
                                </div>

                                <details class="p-3 rounded mb-3" style="background:#f0f7ff; border:1px solid #bfdbfe;">
                                    <summary class="font-weight-bold text-primary" style="cursor:pointer;">
                                        📐 Quy tắc trình bày chung Policy (H2 / H3 / H4 / P / Span / Icon / Line-height)
                                    </summary>
                                    <div class="mt-2 small text-dark" style="line-height:1.65;">
                                        Desktop <code>15.5px / 1.72</code>, Mobile <code>14.5px / 1.68</code>; H2 <code>20px</code> đậm xanh <code>#1b7ad8</code>; H3 <code>17px</code>; H4 <code>15.5px</code>; giữ nguyên layout các block có class riêng; icon tự căn đều và đổi màu theo ngữ nghĩa.
                                    </div>
                                </details>

                                <!-- KHỐI 2: HIỂN THỊ TRỰC QUAN CẢ TIẾNG VIỆT & TIẾNG ANH CÙNG LÚC -->
                                <div class="row">
                                    <!-- ==================== CỘT BÊN TRÁI: TIẾNG VIỆT ==================== -->
                                    <div id="lang_col_vi" class="col-xl-6 col-lg-6 mb-4">
                                        <div class="lang-column-card card-vi">
                                            <div class="lang-column-header">
                                                <h6 class="font-weight-bold mb-0 text-dark" style="font-size:15px;">
                                                    🇻🇳 BẢN TIẾNG VIỆT (*)
                                                </h6>
                                                <span class="badge badge-danger">Ngôn ngữ gốc</span>
                                            </div>

                                            <div class="lang-column-body">
                                                <div class="form-group">
                                                    <label class="font-weight-bold" for="question_vi">Tiêu đề câu hỏi Tiếng Việt (*):</label>
                                                    <input type="text" class="form-control" id="question_vi" placeholder="Nhập tên câu hỏi / điều khoản"
                                                        name="question" value="{{ old('question') }}"
                                                        onblur="if(!document.getElementById('slug_vi').value) generateSlugField('question_vi', 'slug_vi');">
                                                    @if ($errors->has('question'))
                                                        <span class="text-danger">{{ $errors->first('question') }}</span>
                                                    @endif
                                                </div>

                                                <div class="form-row">
                                                    <div class="form-group col-md-7">
                                                        <label class="font-weight-bold" for="slug_vi">Slug Tiếng Việt:</label>
                                                        <div class="input-group input-group-sm">
                                                            <input type="text" class="form-control" id="slug_vi" placeholder="duong-dan-tieng-viet"
                                                                name="slug" value="{{ old('slug') }}">
                                                            <div class="input-group-append">
                                                                <button type="button" class="btn btn-outline-secondary" onclick="generateSlugField('question_vi', 'slug_vi')">Tạo slug</button>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="form-group col-md-5">
                                                        <label class="font-weight-bold" for="summary_vi">Tóm tắt trang chủ:</label>
                                                        <input type="text" class="form-control form-control-sm" id="summary_vi" placeholder="Tóm tắt ngắn..."
                                                            name="summary" value="{{ old('summary') }}">
                                                    </div>
                                                </div>

                                                <!-- Thanh công cụ trực quan Tiếng Việt -->
                                                <div class="ai-toolbar-box">
                                                    <button type="button" id="btn_direct_edit_vi" class="btn btn-sm btn-success mr-1 mb-1" onclick="toggleDirectVisualEdit('vi')">
                                                        <i class="feather icon-edit-2"></i> Đang bật Sửa trực tiếp chữ &amp; ảnh
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-info mr-1 mb-1" onclick="openImageManagerInsert('vi')">
                                                        <i class="feather icon-image"></i> + Chèn ảnh mới
                                                    </button>
                                                    <button type="button" id="btn_toggle_code_vi" class="btn btn-sm btn-outline-dark mr-1 mb-1" onclick="toggleRawCodeBox('vi')">
                                                        <i class="feather icon-file-text"></i> Hiện / Dán mã HTML gốc
                                                    </button>
                                                    <button type="button" id="btn_ck_vi" class="btn btn-sm btn-outline-secondary mb-1" onclick="toggleCkEditorMode('vi')">
                                                        <i class="feather icon-type"></i> CKEditor
                                                    </button>
                                                    <div id="ai_notice_vi" class="alert alert-success py-1 px-2 mt-2 mb-0" style="display:none; font-size:12.5px;"></div>
                                                </div>

                                                <!-- Danh sách Ảnh trong bài Tiếng Việt (Click 1 nút đổi ảnh ngay không cần tìm trong code) -->
                                                <div id="img_strip_wrap_vi" style="display:none;">
                                                    <small class="font-weight-bold text-secondary d-block mb-1">
                                                        🖼️ Hình ảnh đang có trong bài Tiếng Việt (<span id="img_count_vi">0</span> ảnh — Bấm nút để thay hình):
                                                    </small>
                                                    <div id="img_strip_vi" class="img-quick-list"></div>
                                                </div>

                                                <!-- Khung mã HTML gốc (Ẩn gọn mặc định, chữ đen nền trắng rõ nét khi bấm mở) -->
                                                <div id="raw_code_wrap_vi" class="mb-3" style="display:none;">
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <small class="font-weight-bold text-dark">Mã HTML gốc Tiếng Việt (Dán HTML từ AI vào đây):</small>
                                                        <button type="button" class="btn btn-xs btn-primary py-0 px-2" onclick="handleCleanAiButton('vi')">Dọn mã thừa AI</button>
                                                    </div>
                                                    <textarea class="form-control ai-code-textarea" id="answer_vi" rows="12" spellcheck="false"
                                                        name="answer" oninput="schedulePreview('vi')">{{ old('answer') }}</textarea>
                                                </div>
                                                @if ($errors->has('answer'))
                                                    <span class="text-danger d-block mb-2">{{ $errors->first('answer') }}</span>
                                                @endif

                                                <!-- KHUNG GIAO DIỆN SỬA TRỰC TIẾP CHỮ & ẢNH (VI) -->
                                                <div id="preview_wrap_vi" class="ai-preview-wrapper">
                                                    <div class="ai-preview-header">
                                                        <span><i class="feather icon-monitor"></i> Nội dung hiển thị Tiếng Việt</span>
                                                        <span id="preview_status_vi">💡 Click vào chữ để sửa ngay • <b>Click đúp vào ảnh</b> để thay hình</span>
                                                    </div>
                                                    <iframe id="preview_iframe_vi" class="ai-preview-iframe"></iframe>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ==================== CỘT BÊN PHẢI: TIẾNG ANH (ENGLISH) ==================== -->
                                    <div id="lang_col_en" class="col-xl-6 col-lg-6 mb-4">
                                        <div class="lang-column-card card-en">
                                            <div class="lang-column-header">
                                                <div>
                                                    <h6 class="font-weight-bold mb-0 text-primary d-inline-block" style="font-size:15px;">
                                                        🇬🇧 BẢN TIẾNG ANH (ENGLISH)
                                                    </h6>
                                                </div>
                                                <div>
                                                    <button type="button" class="btn btn-xs btn-outline-primary py-1 px-2" onclick="copyViHtmlToEn()" title="Chép nguyên khung Tiếng Việt sang Tiếng Anh">
                                                        <i class="feather icon-copy"></i> Copy khung từ VI sang
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-primary py-1 px-2 ml-1" onclick="copyPromptForAiTranslation()" title="Copy lệnh nhờ ChatGPT/Gemini dịch">
                                                        <i class="feather icon-cpu"></i> Copy lệnh dịch AI
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="lang-column-body">
                                                <div class="form-group">
                                                    <label class="font-weight-bold text-primary" for="question_en">Tiêu đề câu hỏi Tiếng Anh (English Title):</label>
                                                    <input type="text" class="form-control" id="question_en" placeholder="Ex: Contact Information & Store Locations"
                                                        name="question_en" value="{{ old('question_en') }}"
                                                        onblur="if(!document.getElementById('slug_en').value) generateSlugField('question_en', 'slug_en');">
                                                </div>

                                                <div class="form-row">
                                                    <div class="form-group col-md-7">
                                                        <label class="font-weight-bold" for="slug_en">Slug Tiếng Anh (URL EN):</label>
                                                        <div class="input-group input-group-sm">
                                                            <input type="text" class="form-control" id="slug_en" placeholder="Ex: contact-store-locations"
                                                                name="slug_en" value="{{ old('slug_en') }}">
                                                            <div class="input-group-append">
                                                                <button type="button" class="btn btn-outline-secondary" onclick="generateSlugField('question_en', 'slug_en')">Tạo slug</button>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="form-group col-md-5">
                                                        <label class="font-weight-bold" for="summary_en">Tóm tắt Tiếng Anh:</label>
                                                        <input type="text" class="form-control form-control-sm" id="summary_en" placeholder="Short summary..."
                                                            name="summary_en" value="{{ old('summary_en') }}">
                                                    </div>
                                                </div>

                                                <!-- Thanh công cụ trực quan Tiếng Anh -->
                                                <div class="ai-toolbar-box">
                                                    <button type="button" id="btn_direct_edit_en" class="btn btn-sm btn-success mr-1 mb-1" onclick="toggleDirectVisualEdit('en')">
                                                        <i class="feather icon-edit-2"></i> Đang bật Sửa trực tiếp chữ &amp; ảnh
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-info mr-1 mb-1" onclick="openImageManagerInsert('en')">
                                                        <i class="feather icon-image"></i> + Chèn ảnh mới
                                                    </button>
                                                    <button type="button" id="btn_toggle_code_en" class="btn btn-sm btn-outline-dark mr-1 mb-1" onclick="toggleRawCodeBox('en')">
                                                        <i class="feather icon-file-text"></i> Hiện / Dán mã HTML gốc
                                                    </button>
                                                    <button type="button" id="btn_ck_en" class="btn btn-sm btn-outline-secondary mb-1" onclick="toggleCkEditorMode('en')">
                                                        <i class="feather icon-type"></i> CKEditor
                                                    </button>
                                                    <div id="ai_notice_en" class="alert alert-success py-1 px-2 mt-2 mb-0" style="display:none; font-size:12.5px;"></div>
                                                </div>

                                                <!-- Danh sách Ảnh trong bài Tiếng Anh (Thay banner/ảnh tiếng Anh trong 1 click) -->
                                                <div id="img_strip_wrap_en" style="display:none;">
                                                    <small class="font-weight-bold text-primary d-block mb-1">
                                                        🖼️ Hình ảnh đang có trong bài Tiếng Anh (<span id="img_count_en">0</span> ảnh — Bấm nút để thay ảnh Tiếng Anh):
                                                    </small>
                                                    <div id="img_strip_en" class="img-quick-list"></div>
                                                </div>

                                                <!-- Khung mã HTML gốc Tiếng Anh (Ẩn gọn mặc định, chữ đen nền trắng rõ nét khi bấm mở) -->
                                                <div id="raw_code_wrap_en" class="mb-3" style="display:none;">
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <small class="font-weight-bold text-dark">Mã HTML gốc Tiếng Anh (Dán HTML từ AI vào đây):</small>
                                                        <button type="button" class="btn btn-xs btn-primary py-0 px-2" onclick="handleCleanAiButton('en')">Dọn mã thừa AI</button>
                                                    </div>
                                                    <textarea class="form-control ai-code-textarea" id="answer_en" rows="12" spellcheck="false"
                                                        name="answer_en" oninput="schedulePreview('en')">{{ old('answer_en') }}</textarea>
                                                </div>

                                                <!-- KHUNG GIAO DIỆN SỬA TRỰC TIẾP CHỮ & ẢNH (EN) -->
                                                <div id="preview_wrap_en" class="ai-preview-wrapper">
                                                    <div class="ai-preview-header">
                                                        <span><i class="feather icon-globe"></i> Nội dung hiển thị Tiếng Anh (EN)</span>
                                                        <span id="preview_status_en">💡 Click vào chữ để sửa ngay • <b>Click đúp vào ảnh</b> để thay hình</span>
                                                    </div>
                                                    <iframe id="preview_iframe_en" class="ai-preview-iframe"></iframe>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <hr class="mt-0">
                                <div class="d-flex align-items-center">
                                    <button type="submit" class="px-5 btn btn-primary btn-lg"><i class="feather icon-save"></i> Đăng bài viết</button>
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
        /* GHI ĐÈ TRIỆT ĐỂ CSS .form-control CỦA THEME PCODED ADMIN */
        textarea.ai-code-textarea,
        textarea.ai-code-textarea:focus {
            font-family: Consolas, Monaco, 'Courier New', monospace !important;
            font-size: 13px !important;
            line-height: 1.6 !important;
            background-color: #ffffff !important;
            color: #0f172a !important;
            border: 1px solid #94a3b8 !important;
            border-radius: 6px !important;
            padding: 12px !important;
            resize: vertical;
            box-shadow: inset 0 1px 2px rgba(0,0,0,0.04) !important;
        }
        textarea.ai-code-textarea:focus {
            border-color: #0159A0 !important;
            box-shadow: 0 0 0 3px rgba(1, 89, 160, 0.15) !important;
        }

        /* Bố cục hiển thị ngôn ngữ */
        .lang-layout-switcher .btn.active {
            background-color: #0159A0;
            color: #fff;
            border-color: #0159A0;
        }
        .lang-column-card {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            background: #ffffff;
            overflow: hidden;
            height: 100%;
        }
        .lang-column-card.card-vi {
            border-top: 4px solid #dc2626;
        }
        .lang-column-card.card-en {
            border-top: 4px solid #0159A0;
        }
        .lang-column-header {
            padding: 12px 16px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .lang-column-body {
            padding: 16px;
        }

        /* Khung Visual Editor (Mặc định mở sẵn Sửa trực tiếp chữ + Click đổi ảnh) */
        .ai-preview-wrapper {
            border: 2px solid #10b981;
            border-radius: 8px;
            background: #ffffff;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.08);
        }
        .ai-preview-wrapper.readonly-mode {
            border: 1px solid #cbd5e1;
            box-shadow: none;
        }
        .ai-preview-header {
            background: #ecfdf5;
            padding: 8px 14px;
            border-bottom: 1px solid #a7f3d0;
            font-size: 13px;
            font-weight: 600;
            color: #065f46;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }
        .ai-preview-wrapper.readonly-mode .ai-preview-header {
            background: #f1f5f9;
            border-bottom-color: #cbd5e1;
            color: #334155;
        }
        .ai-preview-iframe {
            width: 100%;
            min-height: 520px;
            border: 0;
            background: #fff;
            display: block;
        }

        /* Thanh quản lý nhanh danh sách hình ảnh trong bài */
        .img-quick-list {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 12px;
        }
        .img-quick-item {
            flex: 0 0 135px;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 6px;
            text-align: center;
            font-size: 11.5px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .img-quick-item img {
            max-width: 100%;
            height: 64px;
            object-fit: contain;
            background: #f1f5f9;
            border-radius: 4px;
            margin-bottom: 6px;
        }
        .ai-toolbar-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 12px;
        }
    </style>

    <script src="/templates/admin/ckeditor/ckeditor.js"></script>
    <script type="text/javascript">
        var ckInstances = { vi: null, en: null };
        // MẶC ĐỊNH BẬT SẴN CHẾ ĐỘ SỬA TRỰC QUAN (GÕ CHỮ & CLICK ĐỔI ẢNH NGAY TRÊN KHUNG NHÌN)
        var directEditState = { vi: true, en: true };
        var savedStylesCache = { vi: '', en: '' };
        var previewTimers = { vi: null, en: null };

        // Chuyển đổi chế độ hiển thị: Song song 2 cột (VI | EN) hoặc Xếp dọc rộng 100%
        function setLanguageViewMode(mode) {
            var colVi = document.getElementById('lang_col_vi');
            var colEn = document.getElementById('lang_col_en');
            var btnSplit = document.getElementById('btn_mode_split');
            var btnStack = document.getElementById('btn_mode_stack');
            var btnOnlyVi = document.getElementById('btn_mode_vi');
            var btnOnlyEn = document.getElementById('btn_mode_en');

            [btnSplit, btnStack, btnOnlyVi, btnOnlyEn].forEach(function(b) {
                if (b) b.classList.remove('active');
            });

            colVi.style.display = 'block';
            colEn.style.display = 'block';

            if (mode === 'split') {
                colVi.className = 'col-xl-6 col-lg-6 mb-4';
                colEn.className = 'col-xl-6 col-lg-6 mb-4';
                if (btnSplit) btnSplit.classList.add('active');
            } else if (mode === 'stack') {
                colVi.className = 'col-12 mb-4';
                colEn.className = 'col-12 mb-4';
                if (btnStack) btnStack.classList.add('active');
            } else if (mode === 'vi') {
                colVi.className = 'col-12 mb-4';
                colEn.style.display = 'none';
                if (btnOnlyVi) btnOnlyVi.classList.add('active');
            } else if (mode === 'en') {
                colVi.style.display = 'none';
                colEn.className = 'col-12 mb-4';
                if (btnOnlyEn) btnOnlyEn.classList.add('active');
            }

            try { localStorage.setItem('policy_lang_view_mode', mode); } catch (e) {}
        }

        // Bật / Ẩn khung mã HTML gốc (dành cho lúc cần paste nguyên cục HTML từ AI)
        function toggleRawCodeBox(lang) {
            var box = document.getElementById('raw_code_wrap_' + lang);
            var btn = document.getElementById('btn_toggle_code_' + lang);
            if (!box) return;

            if (box.style.display === 'none') {
                box.style.display = 'block';
                if (btn) {
                    btn.className = 'btn btn-sm btn-dark mr-1 mb-1';
                    btn.innerHTML = '<i class="feather icon-eye-off"></i> Ẩn khung mã HTML';
                }
            } else {
                box.style.display = 'none';
                if (btn) {
                    btn.className = 'btn btn-sm btn-outline-dark mr-1 mb-1';
                    btn.innerHTML = '<i class="feather icon-file-text"></i> Hiện / Dán mã HTML gốc';
                }
            }
        }

        function makeSlug(str) {
            if (!str) return '';
            str = str.toLowerCase();
            str = str.replace(/à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ/g, 'a');
            str = str.replace(/è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ/g, 'e');
            str = str.replace(/ì|í|ị|ỉ|ĩ/g, 'i');
            str = str.replace(/ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ/g, 'o');
            str = str.replace(/ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ/g, 'u');
            str = str.replace(/ỳ|ý|ỵ|ỷ|ỹ/g, 'y');
            str = str.replace(/đ/g, 'd');
            str = str.replace(/[^a-z0-9\s-]/g, '');
            str = str.replace(/[\s-]+/g, '-');
            return str.replace(/^-+|-+$/g, '');
        }

        function generateSlugField(sourceId, targetId) {
            var src = document.getElementById(sourceId);
            var dst = document.getElementById(targetId);
            if (src && dst) {
                dst.value = makeSlug(src.value);
            }
        }

        function cleanAiRawHtml(html) {
            if (!html) return '';
            var cleaned = html.trim();
            cleaned = cleaned.replace(/^[\x60]{3}(?:html|HTML)?\s*/i, '').replace(/\s*[\x60]{3}$/, '').trim();

            if (/<body[\s>]/i.test(cleaned)) {
                var bodyMatch = cleaned.match(/<body[^>]*>([\s\S]*?)<\/body>/i);
                if (bodyMatch) {
                    var beforeBody = cleaned.substring(0, cleaned.search(/<body[\s>]/i));
                    var styleMatches = beforeBody.match(/<style\b[^>]*>[\s\S]*?<\/style>/gi);
                    var styles = styleMatches ? styleMatches.join('\n') + '\n' : '';
                    cleaned = styles + bodyMatch[1].trim();
                }
            }
            return cleaned;
        }

        function handleCleanAiButton(lang) {
            if (ckInstances[lang]) {
                alert('Bạn đang bật CKEditor. Hãy tắt CKEditor trước.');
                return;
            }
            var textarea = document.getElementById('answer_' + lang);
            if (!textarea) return;
            textarea.value = cleanAiRawHtml(textarea.value);
            renderLivePreview(lang);
            showMiniNotice(lang, 'Đã làm sạch mã AI và bảo toàn 100% thẻ <style>!');
        }

        function schedulePreview(lang) {
            clearTimeout(previewTimers[lang]);
            previewTimers[lang] = setTimeout(function() {
                renderLivePreview(lang);
            }, 250);
        }

        function getEditorHtml(lang) {
            if (ckInstances[lang]) {
                return ckInstances[lang].getData();
            }
            var ta = document.getElementById('answer_' + lang);
            return ta ? ta.value : '';
        }

        // Quét toàn bộ thẻ <img> trong bài để hiện danh sách thumbnail "Đổi ảnh 1-click" ngay bên trên
        function buildQuickImageStrip(lang) {
            var strip = document.getElementById('img_strip_' + lang);
            var wrap = document.getElementById('img_strip_wrap_' + lang);
            if (!strip || !wrap) return;

            var rawHtml = getEditorHtml(lang);
            var parser = new DOMParser();
            var doc = parser.parseFromString(rawHtml || '', 'text/html');
            var imgs = doc.querySelectorAll('img');

            if (!imgs || imgs.length === 0) {
                wrap.style.display = 'none';
                strip.innerHTML = '';
                return;
            }

            wrap.style.display = 'block';
            var countBadge = document.getElementById('img_count_' + lang);
            if (countBadge) countBadge.textContent = imgs.length;

            var htmlItems = '';
            imgs.forEach(function(img, idx) {
                var src = img.getAttribute('src') || '';
                var alt = img.getAttribute('alt') || ('Ảnh #' + (idx + 1));
                var safeSrc = src.replace(/"/g, '&quot;');
                var safeAlt = alt.replace(/</g, '&lt;').replace(/>/g, '&gt;');
                htmlItems +=
                    '<div class="img-quick-item">' +
                        '<img src="' + safeSrc + '" alt="" onerror="this.style.opacity=0.3">' +
                        '<div class="text-truncate text-muted mb-1" title="' + safeSrc + '">' + (idx + 1) + '. ' + safeAlt + '</div>' +
                        '<button type="button" class="btn btn-xs btn-outline-primary py-1 px-2" style="font-size:11px;" onclick="replaceImageByIndex(\'' + lang + '\', ' + idx + ')">' +
                            '<i class="feather icon-refresh-cw"></i> Đổi ảnh này' +
                        '</button>' +
                    '</div>';
            });
            strip.innerHTML = htmlItems;
        }

        // Thay thế đúng tấm ảnh thứ idx trong bài viết bằng File Manager hoặc nhập URL
        function replaceImageByIndex(lang, imgIndex) {
            var routePrefix = '/laravel-filemanager?type=Images';
            var popup = window.open(routePrefix, 'FileManagerReplace', 'width=980,height=660');

            if (!popup) {
                var manualUrl = prompt('Trình duyệt chặn popup. Bạn có thể dán trực tiếp đường dẫn ảnh mới vào đây:');
                if (manualUrl && manualUrl.trim()) {
                    applyNewImageSrcAtIndex(lang, imgIndex, manualUrl.trim());
                }
                return;
            }

            window.SetUrl = function(items) {
                var fileUrl = '';
                if (Array.isArray(items) && items.length > 0) {
                    fileUrl = items[0].url || items[0];
                } else if (typeof items === 'string') {
                    fileUrl = items;
                }
                if (!fileUrl) return;
                applyNewImageSrcAtIndex(lang, imgIndex, fileUrl);
            };
        }

        function applyNewImageSrcAtIndex(lang, imgIndex, newUrl) {
            // Chuyển domain tuyệt đối cùng site về đường dẫn tương đối gọn đẹp nếu cần
            try {
                var origin = window.location.origin;
                if (newUrl.indexOf(origin) === 0) {
                    newUrl = newUrl.substring(origin.length);
                }
            } catch (e) {}

            // Nếu đang mở iframe trực quan thì đổi ngay trên iframe và đồng bộ ngược về textarea
            var iframe = document.getElementById('preview_iframe_' + lang);
            if (iframe && iframe.contentDocument) {
                var canvas = iframe.contentDocument.getElementById('ai-editable-canvas');
                if (canvas) {
                    var liveImgs = canvas.querySelectorAll('img');
                    if (liveImgs[imgIndex]) {
                        liveImgs[imgIndex].setAttribute('src', newUrl);
                        syncCanvasToTextarea(lang, canvas);
                        buildQuickImageStrip(lang);
                        showMiniNotice(lang, 'Đã thay ảnh #' + (imgIndex + 1) + ' thành: ' + newUrl);
                        return;
                    }
                }
            }

            // Fallback thay trực tiếp trong chuỗi HTML của textarea
            var ta = document.getElementById('answer_' + lang);
            if (!ta) return;
            var currentIdx = 0;
            ta.value = ta.value.replace(/<img\b([^>]*?)\bsrc\s*=\s*(["'])(.*?)\2([^>]*)>/gi, function(full, before, quote, oldSrc, after) {
                if (currentIdx === imgIndex) {
                    currentIdx++;
                    return '<img' + before + 'src=' + quote + newUrl + quote + after + '>';
                }
                currentIdx++;
                return full;
            });
            renderLivePreview(lang);
            showMiniNotice(lang, 'Đã thay ảnh #' + (imgIndex + 1) + ' thành: ' + newUrl);
        }

        function syncCanvasToTextarea(lang, canvasEl) {
            var ta = document.getElementById('answer_' + lang);
            if (!ta || ckInstances[lang] || !canvasEl) return;

            // Clone để gỡ bỏ các class/attribute phụ trợ lúc hover ảnh trước khi lưu vào textarea
            var clone = canvasEl.cloneNode(true);
            clone.querySelectorAll('[data-admin-img-idx]').forEach(function(el) {
                el.removeAttribute('data-admin-img-idx');
                if (el.getAttribute('title') === 'Click đúp vào ảnh để đổi hình khác') {
                    el.removeAttribute('title');
                }
            });

            ta.value = savedStylesCache[lang] + clone.innerHTML.trim();
        }

        function renderLivePreview(lang) {
            var iframe = document.getElementById('preview_iframe_' + lang);
            if (!iframe) return;

            var rawHtml = getEditorHtml(lang);
            var styleBlocks = [];
            var bodyContent = (rawHtml || '').replace(/<style\b[^>]*>[\s\S]*?<\/style>/gi, function(match) {
                styleBlocks.push(match);
                return '';
            });
            savedStylesCache[lang] = styleBlocks.length ? (styleBlocks.join('\n') + '\n') : '';

            var isEditable = directEditState[lang] && !ckInstances[lang];
            var editableAttr = isEditable ? 'contenteditable="true"' : '';

            var emptyState = '<div style="color:#64748b;text-align:center;padding:60px 20px;font-family:sans-serif;">' +
                '<p style="font-size:15px;font-weight:600;margin-bottom:6px;">Chưa có nội dung ' + (lang === 'en' ? 'Tiếng Anh (EN)' : 'Tiếng Việt (VI)') + '</p>' +
                '<p style="font-size:13px;margin:0;">Bạn có thể gõ trực tiếp vào đây, hoặc bấm nút <b>"Hiện / Dán mã HTML gốc"</b> ở trên để dán code từ AI.</p>' +
                '</div>';

            var innerHtml = (!rawHtml || rawHtml.trim() === '') ? (isEditable ? '<p><br></p>' : emptyState) : bodyContent;

            var helperCss =
                '<style>' +
                'body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;margin:0;padding:16px;color:#1e293b;line-height:1.6;background:#fff;}' +
                'img{max-width:100%;height:auto;transition:outline 0.15s ease, box-shadow 0.15s ease;}' +
                '#ai-editable-canvas[contenteditable="true"]{outline:none;min-height:460px;cursor:text;}' +
                '#ai-editable-canvas[contenteditable="true"] img:hover{outline:3px dashed #0159A0 !important;outline-offset:2px;cursor:pointer;box-shadow:0 4px 12px rgba(1,89,160,0.25);}' +
                '#ai-editable-canvas[contenteditable="true"] a{cursor:text;}' +
                '</style>';

            var docHtml = '<!DOCTYPE html><html><head><meta charset="utf-8">' +
                '<meta name="viewport" content="width=device-width, initial-scale=1">' +
                '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">' +
                '<link rel="stylesheet" href="/templates/laptopre/assets/css/policy.css">' +
                helperCss +
                savedStylesCache[lang] +
                '</head><body><div id="ai-editable-canvas" class="article-content th-policy-article" ' + editableAttr + '>' +
                innerHtml +
                '</div></body></html>';

            iframe.onload = function() {
                try {
                    var innerDoc = iframe.contentDocument || iframe.contentWindow.document;
                    var canvas = innerDoc.getElementById('ai-editable-canvas');
                    if (!canvas) return;

                    // Chặn click vào thẻ <a> trong lúc đang sửa bài để không bị chuyển trang trong iframe
                    canvas.addEventListener('click', function(e) {
                        var link = e.target.closest ? e.target.closest('a') : null;
                        if (link && isEditable) {
                            e.preventDefault();
                        }
                    });

                    if (isEditable) {
                        // Gắn sự kiện click đúp vào bất kỳ tấm ảnh nào trên giao diện để đổi ảnh ngay
                        var allImgs = canvas.querySelectorAll('img');
                        allImgs.forEach(function(imgEl, idx) {
                            imgEl.setAttribute('data-admin-img-idx', idx);
                            if (!imgEl.getAttribute('title')) {
                                imgEl.setAttribute('title', 'Click đúp vào ảnh để đổi hình khác');
                            }
                            imgEl.addEventListener('dblclick', function(ev) {
                                ev.preventDefault();
                                ev.stopPropagation();
                                replaceImageByIndex(lang, idx);
                            });
                        });

                        // Gõ chữ tới đâu tự động lưu ngầm vào textarea tới đó (Giữ nguyên 100% <style>)
                        canvas.addEventListener('input', function() {
                            syncCanvasToTextarea(lang, canvas);
                        });
                    }
                } catch (e) {}
            };

            iframe.srcdoc = docHtml;
            buildQuickImageStrip(lang);
        }

        function toggleDirectVisualEdit(lang) {
            if (ckInstances[lang]) {
                alert('Vui lòng tắt CKEditor trước khi bật chế độ Sửa trực tiếp trên khung giao diện.');
                return;
            }
            directEditState[lang] = !directEditState[lang];
            updateDirectEditButtonUI(lang);
            renderLivePreview(lang);
        }

        function updateDirectEditButtonUI(lang) {
            var btn = document.getElementById('btn_direct_edit_' + lang);
            var wrapper = document.getElementById('preview_wrap_' + lang);
            var statusBadge = document.getElementById('preview_status_' + lang);
            if (!btn || !wrapper) return;

            if (directEditState[lang]) {
                btn.className = 'btn btn-sm btn-success mr-1 mb-1';
                btn.innerHTML = '<i class="feather icon-edit-2"></i> Đang bật Sửa trực tiếp chữ & ảnh';
                wrapper.classList.remove('readonly-mode');
                if (statusBadge) {
                    statusBadge.innerHTML = '💡 Click vào chữ để sửa ngay • <b>Click đúp vào ảnh</b> để thay hình';
                }
            } else {
                btn.className = 'btn btn-sm btn-outline-secondary mr-1 mb-1';
                btn.innerHTML = '<i class="feather icon-lock"></i> Đang khóa sửa trực tiếp (Bấm để mở)';
                wrapper.classList.add('readonly-mode');
                if (statusBadge) {
                    statusBadge.innerHTML = 'Chế độ chỉ xem trước';
                }
            }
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
                directEditState[lang] = true;
                updateDirectEditButtonUI(lang);
                if (btn) {
                    btn.className = 'btn btn-sm btn-outline-secondary mb-1';
                    btn.innerHTML = '<i class="feather icon-type"></i> CKEditor';
                }
                renderLivePreview(lang);
            } else {
                var currentVal = document.getElementById(textareaId).value;
                if (/<style[\s>]/i.test(currentVal)) {
                    var ok = confirm('Bài viết này có thẻ <style> CSS riêng. Bạn chỉ cần click thẳng vào khung giao diện bên dưới để sửa chữ hoặc đổi ảnh mà không cần bật CKEditor.\nBạn vẫn muốn mở CKEditor?');
                    if (!ok) return;
                }
                if (rawWrap) rawWrap.style.display = 'block';
                directEditState[lang] = false;
                updateDirectEditButtonUI(lang);

                ckInstances[lang] = CKEDITOR.replace(textareaId, {
                    allowedContent: true,
                    extraAllowedContent: '*[*]{*}(*);style[*]{*}(*);div[*]{*}(*);span[*]{*}(*);section[*]{*}(*);svg[*]{*}(*);path[*]{*}(*)',
                    entities: false,
                    height: 360,
                    filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
                    filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token={{ csrf_token() }}',
                    filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
                    filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token={{ csrf_token() }}'
                });
                ckInstances[lang].on('change', function() {
                    clearTimeout(previewTimers[lang]);
                    previewTimers[lang] = setTimeout(function() {
                        renderLivePreview(lang);
                    }, 300);
                });
                if (btn) {
                    btn.className = 'btn btn-sm btn-warning mb-1';
                    btn.innerHTML = '<i class="feather icon-x"></i> Tắt CKEditor';
                }
            }
        }

        function openImageManagerInsert(lang) {
            var routePrefix = '/laravel-filemanager?type=Images';
            window.open(routePrefix, 'FileManagerInsert', 'width=980,height=660');
            window.SetUrl = function(items) {
                var fileUrl = '';
                if (Array.isArray(items) && items.length > 0) {
                    fileUrl = items[0].url || items[0];
                } else if (typeof items === 'string') {
                    fileUrl = items;
                }
                if (!fileUrl) return;

                var imgTag = '<img src="' + fileUrl + '" alt="" style="max-width:100%;height:auto;" />';
                if (ckInstances[lang]) {
                    ckInstances[lang].insertHtml(imgTag);
                } else {
                    var ta = document.getElementById('answer_' + lang);
                    if (ta) {
                        var box = document.getElementById('raw_code_wrap_' + lang);
                        if (box && box.style.display !== 'none') {
                            var start = ta.selectionStart || ta.value.length;
                            var end = ta.selectionEnd || ta.value.length;
                            ta.value = ta.value.substring(0, start) + imgTag + ta.value.substring(end);
                        } else {
                            ta.value = ta.value + '\n' + imgTag;
                        }
                        renderLivePreview(lang);
                    }
                }
                showMiniNotice(lang, 'Đã chèn thêm ảnh mới vào bài: ' + fileUrl);
            };
        }

        function copyViHtmlToEn() {
            var viHtml = getEditorHtml('vi');
            if (!viHtml || !viHtml.trim()) {
                alert('Nội dung Tiếng Việt đang trống!');
                return;
            }
            if (document.getElementById('answer_en').value.trim() !== '') {
                if (!confirm('Ô Tiếng Anh đang có sẵn nội dung. Bạn có chắc muốn chép đè khung Tiếng Việt sang không?')) {
                    return;
                }
            }
            if (ckInstances['en']) {
                ckInstances['en'].setData(viHtml);
            } else {
                document.getElementById('answer_en').value = viHtml;
            }
            var isEnSelect = document.getElementById('is_en_select');
            if (isEnSelect) isEnSelect.value = '1';
            renderLivePreview('en');
            showMiniNotice('en', 'Đã copy nguyên khung giao diện Tiếng Việt sang Tiếng Anh!');
        }

        function copyPromptForAiTranslation() {
            var viTitle = (document.getElementById('question_vi') || {}).value || '';
            var viSummary = (document.getElementById('summary_vi') || {}).value || '';
            var viHtml = getEditorHtml('vi');

            if (!viHtml.trim() && !viTitle.trim()) {
                alert('Hãy nhập nội dung Tiếng Việt trước khi copy lệnh dịch AI!');
                return;
            }

            var promptText =
                "Bạn là chuyên gia biên dịch website thương mại điện tử ngành Laptop/PC cho hệ thống Thanh Hương Technology (laptopre.vn).\n" +
                "Hãy dịch nội dung Chính sách / Câu hỏi thường gặp dưới đây sang tiếng Anh tự nhiên, rõ ràng, chuyên nghiệp dành cho khách nước ngoài (Expats) tại Việt Nam.\n\n" +
                "YÊU CẦU BẮT BUỘC:\n" +
                "1. Giữ nguyên 100% toàn bộ thẻ <style>...</style>, cấu trúc thẻ HTML, class, id, inline style, bảng biểu, icon FontAwesome và đường dẫn ảnh <img>.\n" +
                "2. Chỉ dịch phần chữ hiển thị cho người đọc sang tiếng Anh.\n" +
                "3. Xuất ra khối mã HTML hoàn chỉnh để dán thẳng vào hệ thống.\n\n" +
                "Tiêu đề gốc: " + viTitle + "\n" +
                "Tóm tắt gốc: " + viSummary + "\n" +
                "Mã HTML gốc:\n" + viHtml;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(promptText).then(function() {
                    showMiniNotice('en', 'Đã COPY câu lệnh + HTML gốc! Mở ChatGPT/Gemini nhấn Ctrl+V rồi dán kết quả vào khung HTML Tiếng Anh.');
                }).catch(function() {
                    fallbackCopyText(promptText);
                });
            } else {
                fallbackCopyText(promptText);
            }
        }

        function fallbackCopyText(text) {
            var temp = document.createElement('textarea');
            temp.value = text;
            document.body.appendChild(temp);
            temp.select();
            document.execCommand('copy');
            document.body.removeChild(temp);
            showMiniNotice('en', 'Đã COPY câu lệnh + HTML gốc! Mở ChatGPT/Gemini nhấn Ctrl+V.');
        }

        function showMiniNotice(lang, msg) {
            var box = document.getElementById('ai_notice_' + lang);
            if (!box) return;
            box.textContent = msg;
            box.style.display = 'block';
            setTimeout(function() {
                box.style.display = 'none';
            }, 5000);
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Mặc định ưu tiên soạn Tiếng Việt (đẩy cột Tiếng Anh sang nút mở khi cần)
            var savedMode = 'vi';
            try {
                savedMode = localStorage.getItem('policy_lang_view_mode') || 'vi';
            } catch (e) {}
            setLanguageViewMode(savedMode);

            ['vi', 'en'].forEach(function(lang) {
                updateDirectEditButtonUI(lang);
                var ta = document.getElementById('answer_' + lang);
                if (ta) {
                    ta.addEventListener('paste', function() {
                        setTimeout(function() {
                            if (/^[\x60]{3}/i.test(ta.value.trim()) || /<body[\s>]/i.test(ta.value)) {
                                ta.value = cleanAiRawHtml(ta.value);
                                showMiniNotice(lang, 'Đã tự động lọc bỏ vỏ thừa và giữ nguyên 100% CSS <style>!');
                            }
                            renderLivePreview(lang);
                        }, 80);
                    });
                }
                renderLivePreview(lang);
            });

            var qEn = document.getElementById('question_en');
            if (qEn) {
                qEn.addEventListener('input', function() {
                    var isEnSelect = document.getElementById('is_en_select');
                    if (this.value.trim() !== '' && isEnSelect && isEnSelect.value === '0') {
                        isEnSelect.value = '1';
                    }
                });
            }

            // Trước khi bấm Cập nhật / Đăng bài: Đảm bảo đồng bộ lần cuối từ khung sửa trực quan vào textarea
            var policyForm = document.getElementById('policyMainForm');
            if (policyForm) {
                policyForm.addEventListener('submit', function() {
                    ['vi', 'en'].forEach(function(lang) {
                        if (ckInstances[lang]) {
                            ckInstances[lang].updateElement();
                        } else if (directEditState[lang]) {
                            var iframe = document.getElementById('preview_iframe_' + lang);
                            if (iframe && iframe.contentDocument) {
                                var canvas = iframe.contentDocument.getElementById('ai-editable-canvas');
                                if (canvas) {
                                    syncCanvasToTextarea(lang, canvas);
                                }
                            }
                        }
                    });
                });
            }
        });
    </script>

@endsection
