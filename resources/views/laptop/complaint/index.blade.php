@extends('templates.laptop.master')

@section('header')
    <title>{{ ui('pages.contact_page_title', 'Liên hệ & Khiếu nại - Thanh Hương Technology') }}</title>
    <meta name="description" content="{{ ui('pages.contact_form_heading', 'Thanh Hương Technology xin hân hạnh được hỗ trợ Quý khách') }}">
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
@stop

@section('content')
<style>
    /* =====================================
       STYLE COMPLAINT PAGE CHUẨN MOBILE
       ===================================== */
    :root {
        --c-primary: #0159A0;
        --c-gold: #F5A623;
        --c-text: #333;
        --c-gray: #f8f9fa;
        --c-border: #e0e0e0;
    }
    .complaint-section {
        background: #fff;
        padding: 12px 12px 40px;
        margin-top: 0;
    }
    @media (min-width: 768px) and (max-width: 991.98px) { .complaint-section { padding: 14px 20px 44px; } }
    @media (min-width: 992px) { .complaint-section { padding: 12px 0 48px; } }
    .complaint-bread-wrap {
        max-width: var(--th-container-max, 1140px);
        margin: 0 auto 12px;
    }
    .complaint-wrapper {
        max-width: var(--th-container-max, 1140px);
        margin: 0 auto;
        display: grid;
        grid-template-columns: 1fr;
        gap: 30px;
    }
    @media (min-width: 768px) {
        .complaint-wrapper { grid-template-columns: 6fr 4fr; gap: 40px; }
    }

    /* --- CỘT TRÁI: FORM --- */
    .c-form-box {
        background: #fff;
    }
    .c-form-title, h1.c-form-title {
        font-size: 20px;
        font-weight: 700;
        color: var(--c-text);
        text-transform: uppercase;
        border-left: 5px solid var(--c-gold);
        padding-left: 15px;
        margin-bottom: 25px;
        line-height: 1.4;
    }
    .c-form-group {
        display: flex;
        flex-direction: column;
        margin-bottom: 15px;
    }
    @media (min-width: 576px) {
        .c-form-group { flex-direction: row; align-items: flex-start; }
        .c-form-label { width: 140px; text-align: right; padding-right: 15px; margin-top: 8px; flex-shrink: 0; }
        .c-form-control-wrap { flex: 1; }
    }
    .c-form-label {
        font-weight: 500;
        color: var(--c-text);
        font-size: 14px;
        margin-bottom: 5px;
    }
    .c-form-label span { color: red; }
    .c-form-control {
        width: 100%;
        padding: 10px 15px;
        border: 1px solid var(--c-border);
        border-radius: 4px;
        font-size: 14px;
        color: #495057;
        transition: border-color 0.2s;
    }
    .c-form-control:focus { border-color: var(--c-primary); outline: none; }
    textarea.c-form-control { resize: vertical; min-height: 120px; }
    .c-btn-submit {
        background: var(--c-primary);
        color: #fff;
        border: none;
        padding: 12px 20px;
        font-size: 15px;
        font-weight: 600;
        border-radius: 4px;
        width: 100%;
        cursor: pointer;
        text-transform: uppercase;
        transition: background 0.3s;
    }
    .c-btn-submit:hover { background: #00447c; }

    /* --- CỘT PHẢI: INFO --- */
    .c-info-box {
        border-top: 2px solid var(--c-border);
        padding-top: 20px;
    }
    @media (min-width: 768px) {
        .c-info-box { border-top: none; padding-top: 0; }
    }
    .c-info-title {
        font-size: 18px;
        font-weight: 700;
        color: var(--c-text);
        text-transform: uppercase;
        margin-bottom: 15px;
    }
    .c-quote {
        display: flex;
        gap: 15px;
        margin-bottom: 20px;
    }
    .c-quote i { font-size: 32px; color: #ddd; }
    .c-quote p { font-size: 14px; color: #666; margin: 0; line-height: 1.5; }
    .c-info-list p { font-size: 14px; margin-bottom: 10px; color: #333; }
    .c-info-list strong { color: #d0021b; font-size: 15px; }
    .c-info-list a { color: var(--c-primary); text-decoration: none; }

    .c-company-card {
        background: var(--c-gray);
        border: 1px solid var(--c-border);
        padding: 20px;
        margin-top: 25px;
        border-radius: 4px;
    }
    .c-company-card h4 {
        font-size: 16px;
        font-weight: 700;
        margin: 0 0 15px;
        color: var(--c-text);
        text-transform: uppercase;
    }
    .c-company-card p { font-size: 13px; color: #555; margin-bottom: 8px; line-height: 1.5; }
    .c-company-card strong { color: var(--c-primary); }

    /* Bản đồ nhỏ */
    .c-map-iframe {
        width: 100%;
        height: 200px;
        border: none;
        border-radius: 4px;
        margin-top: 15px;
    }
</style>

<div class="complaint-section">
    <div class="complaint-bread-wrap">
        <nav class="breadcrumb" aria-label="breadcrumb">
            <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
            <span class="separator">›</span>
            <a class="unactive">{{ ui('pages.contact_breadcrumb', 'Liên hệ & Khiếu nại') }}</a>
        </nav>
    </div>
    <div class="complaint-wrapper">
        
        <!-- CỘT TRÁI: FORM LIÊN HỆ -->
        <div class="c-form-box">
            <h1 class="c-form-title">{{ ui('pages.contact_form_heading', 'Thanh Hương Technology xin hân hạnh được hỗ trợ Quý khách') }}</h1>
            
            @if(session('success'))
                <div class="alert alert-success" style="background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
                    <i class="fas fa-check-circle"></i> {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger" style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
                    <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
                </div>
            @endif

            <form action="{{ route('laptop.complaint.store') }}" method="POST">
                @csrf
                <div class="c-form-group">
                    <label class="c-form-label">{{ ui('pages.contact_topic_label', 'Quý khách đang quan tâm về:') }} <span>*</span></label>
                    <div class="c-form-control-wrap">
                        <select name="topic" class="c-form-control" required>
                            <option value="">{{ ui('pages.contact_topic_placeholder', 'Chọn chủ đề') }}</option>
                            <option value="Tư vấn mua hàng" {{ old('topic') == 'Tư vấn mua hàng' ? 'selected' : '' }}>{{ ui('pages.contact_topic_buy', 'Tư vấn mua hàng') }}</option>
                            <option value="Khiếu nại dịch vụ" {{ old('topic') == 'Khiếu nại dịch vụ' ? 'selected' : '' }}>{{ ui('pages.contact_topic_complaint', 'Khiếu nại dịch vụ / thái độ nhân viên') }}</option>
                            <option value="Bảo hành sửa chữa" {{ old('topic') == 'Bảo hành sửa chữa' ? 'selected' : '' }}>{{ ui('pages.contact_topic_warranty', 'Bảo hành / Sửa chữa') }}</option>
                            <option value="Góp ý khác" {{ old('topic') == 'Góp ý khác' ? 'selected' : '' }}>{{ ui('pages.contact_topic_other', 'Góp ý khác') }}</option>
                        </select>
                        @error('topic') <small style="color:red">{{ $message }}</small> @enderror
                    </div>
                </div>

                <div class="c-form-group">
                    <label class="c-form-label">{{ ui('pages.contact_title_label', 'Tiêu đề') }} <span>*</span></label>
                    <div class="c-form-control-wrap">
                        <input type="text" name="title" class="c-form-control" value="{{ old('title') }}" required>
                        @error('title') <small style="color:red">{{ $message }}</small> @enderror
                    </div>
                </div>

                <div class="c-form-group">
                    <label class="c-form-label">{{ ui('pages.contact_content_label', 'Nội dung') }} <span>*</span></label>
                    <div class="c-form-control-wrap">
                        <textarea name="content" class="c-form-control" placeholder="{{ ui('pages.contact_content_placeholder', 'Xin quý khách vui lòng mô tả chi tiết') }}" required>{{ old('content') }}</textarea>
                        @error('content') <small style="color:red">{{ $message }}</small> @enderror
                    </div>
                </div>

                <div class="c-form-group">
                    <label class="c-form-label">{{ ui('pages.contact_fullname_label', 'Họ và tên') }} <span>*</span></label>
                    <div class="c-form-control-wrap">
                        <input type="text" name="fullname" class="c-form-control" value="{{ old('fullname') }}" required>
                        @error('fullname') <small style="color:red">{{ $message }}</small> @enderror
                    </div>
                </div>

                <div class="c-form-group">
                    <label class="c-form-label">{{ ui('pages.contact_email_label', 'Địa chỉ email') }}</label>
                    <div class="c-form-control-wrap">
                        <input type="email" name="email" class="c-form-control" value="{{ old('email') }}">
                    </div>
                </div>

                <div class="c-form-group">
                    <label class="c-form-label">{{ ui('pages.contact_phone_label', 'Số điện thoại') }} <span>*</span></label>
                    <div class="c-form-control-wrap">
                        <input type="text" name="phone" class="c-form-control" value="{{ old('phone') }}" required>
                        @error('phone') <small style="color:red">{{ $message }}</small> @enderror
                    </div>
                </div>

                <div class="c-form-group">
                    <div class="c-form-label"></div>
                    <div class="c-form-control-wrap">
                        <button type="submit" class="c-btn-submit">{{ ui('pages.contact_submit', 'Gửi liên hệ') }}</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- CỘT PHẢI: THÔNG TIN LIÊN HỆ -->
        <div class="c-info-box">
            <h3 class="c-info-title">{{ ui('pages.contact_other_info', 'THÔNG TIN LIÊN HỆ KHÁC') }}</h3>
            
            <div class="c-quote">
                <i class="fas fa-quote-left"></i>
                <p>{{ ui('pages.contact_branches_hint', 'Tìm chi nhánh Thanh Hương Technology? Xin mời ghé thăm trang') }} <a href="{{ locale_url('/cau-hoi-thuong-gap/chi-nhanh-cac-cua-hang-thanh-huong') }}">{{ ui('pages.contact_branches_link', 'Chi nhánh') }}</a> {{ ui('pages.contact_branches_tail', 'để xem bản đồ và địa chỉ các showroom trên toàn quốc.') }}</p>
            </div>

            <div class="c-info-list">
                <p>{{ ui('pages.contact_press', 'Báo chí, hợp tác: liên hệ') }} <a href="mailto:thanhhuong@laptopre.vn">thanhhuong@laptopre.vn</a></p>
                <p>{{ ui('pages.contact_sales_hotline', 'Tổng đài mua hàng (8:00 - 20:00):') }} <strong>096 888 63 63</strong></p>
                <p>{{ ui('pages.contact_complaints_hotline', 'Tổng đài khiếu nại (8:00 - 20:00):') }} <strong>096 888 63 63</strong></p>
                <p>Email: <a href="mailto:thanhhuong@laptopre.vn">thanhhuong@laptopre.vn</a></p>
            </div>

            <div class="c-company-card">
                <h4>{{ ui('footer.company_name', 'CÔNG TY TNHH THANH HƯƠNG TECHNOLOGY') }}</h4>
                <p>{{ ui('footer.business_license', 'GPĐKKD số 0401944862 Cấp ngày 20/12/2018 do sở KH & ĐT TP.Đà Nẵng.') }}</p>
                <p>{{ ui('footer.hq_address', 'Địa chỉ: 28 Lê Trọng Tấn, Phường Cẩm Lệ, Thành phố Đà Nẵng.') }}</p>
                <p><strong>{{ ui('footer.phone_label', 'Điện thoại:') }}</strong> 0931 978 999</p>

                <!-- Map Demo Hàm Nghi -->
                <iframe class="c-map-iframe" 
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3834.113063852504!2d108.2106364!3d16.0594411!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x314219b5c5e8fa29%3A0x6b2404e4eb8e30b6!2zMTQzIEjDoG0gTmdoaSwgVGjhuqFjIEdpw6FuLCBUaGFuaCBLaMOqLCDEkMOgIE7hurVuZw!5e0!3m2!1svi!2s!4v1692880000000" 
                        allowfullscreen="" loading="lazy">
                </iframe>
            </div>
        </div>

    </div>
</div>
@stop