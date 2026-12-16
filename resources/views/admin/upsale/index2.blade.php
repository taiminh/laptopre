@extends('templates.admin.master')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
    /* ==========================================================
       CSS ĐỘC LẬP CHO TRANG INDEX2 (THEO SẢN PHẨM CHÍNH)
       ========================================================== */
    .th-up-card {
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 10px !important;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05) !important;
        margin-bottom: 24px !important;
    }
    .th-up-card-header {
        padding: 15px 20px !important;
        border-bottom: 1px solid #e2e8f0 !important;
        background: #f8fafc !important;
        border-radius: 10px 10px 0 0 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        flex-wrap: wrap !important;
        gap: 10px !important;
    }
    .th-up-card-header h5 {
        margin: 0 !important;
        font-size: 15.5px !important;
        font-weight: 700 !important;
        color: #0f172a !important;
    }
    .th-up-card-body {
        padding: 20px !important;
    }

    /* Thanh chuyển đổi giữa Index (Theo SP Mua kèm) & Index2 (Theo SP Chính) */
    .th-view-switcher {
        display: inline-flex !important;
        background: #e2e8f0 !important;
        padding: 4px !important;
        border-radius: 8px !important;
        gap: 4px !important;
    }
    .th-view-switcher a {
        padding: 6px 14px !important;
        border-radius: 6px !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        text-decoration: none !important;
        color: #475569 !important;
        transition: all 0.15s ease !important;
    }
    .th-view-switcher a.active {
        background: #0284c7 !important;
        color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(2, 132, 199, 0.25) !important;
    }

    /* BƯỚC 1 & 2: Bộ lọc & Select2 thêm sản phẩm */
    .th-up-step-badge {
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        background: #0f172a !important;
        color: #ffffff !important;
        font-size: 11.5px !important;
        font-weight: 700 !important;
        padding: 3px 10px !important;
        border-radius: 5px !important;
        text-transform: uppercase !important;
    }
    .th-up-filter-bar {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 14px !important;
        background: #f8fafc !important;
        padding: 14px 16px !important;
        border-radius: 8px !important;
        margin-bottom: 16px !important;
        border: 1px solid #cbd5e1 !important;
    }
    .th-up-select-native {
        height: 38px !important;
        padding: 6px 12px !important;
        font-size: 14px !important;
        font-weight: 600 !important;
        color: #1e293b !important;
        background: #ffffff !important;
        border: 1.5px solid #94a3b8 !important;
        border-radius: 6px !important;
        outline: none !important;
        cursor: pointer !important;
    }
    .th-up-inv-check-wrap {
        display: inline-flex !important;
        align-items: center !important;
        gap: 8px !important;
        padding: 6px 12px !important;
        background: #ffffff !important;
        border: 1.5px solid #94a3b8 !important;
        border-radius: 6px !important;
        height: 38px !important;
        cursor: pointer !important;
        margin: 0 !important;
        font-weight: 600 !important;
        color: #0f172a !important;
        font-size: 13px !important;
    }

    .th-up-picker-box {
        background: #f0f9ff !important;
        border: 2px solid #0284c7 !important;
        border-radius: 10px !important;
        padding: 16px 18px !important;
        margin-bottom: 16px !important;
    }
    .th-up-picker-header {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        flex-wrap: wrap !important;
        gap: 10px !important;
        margin-bottom: 10px !important;
    }
    .th-up-picker-title {
        display: flex !important;
        align-items: center !important;
        gap: 8px !important;
        font-size: 14.5px !important;
        font-weight: 700 !important;
        color: #0369a1 !important;
    }
    .th-up-picker-sub {
        font-size: 12.5px !important;
        color: #475569 !important;
    }
    .th-up-picker-box .select2-container--default .select2-selection--multiple {
        background-color: #ffffff !important;
        border: 2px solid #38bdf8 !important;
        border-radius: 8px !important;
        min-height: 48px !important;
        padding: 6px 12px 6px 38px !important;
        position: relative !important;
    }
    .th-up-picker-box .select2-selection--multiple::before {
        content: "\f002" !important;
        font-family: "Font Awesome 5 Free" !important;
        font-weight: 900 !important;
        position: absolute !important;
        left: 14px !important;
        top: 13px !important;
        font-size: 16px !important;
        color: #0284c7 !important;
    }

    /* Custom Select2 item */
    .s2-item-row {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 10px !important;
        padding: 4px 2px !important;
        font-size: 13.5px !important;
    }
    .s2-item-name { font-weight: 600 !important; color: #1e293b !important; }
    .s2-item-meta { display: inline-flex !important; align-items: center !important; gap: 8px !important; white-space: nowrap !important; }
    .s2-badge-brand { background: #ede9fe !important; color: #6d28d9 !important; border: 1px solid #c4b5fd !important; font-weight: 700 !important; padding: 1px 6px !important; border-radius: 4px !important; font-size: 11px !important; margin-right: 4px !important; }
    .s2-badge-price { color: #0284c7 !important; font-weight: 700 !important; }
    .s2-badge-stock { background: #16a34a !important; color: #ffffff !important; font-weight: 700 !important; padding: 2px 8px !important; border-radius: 4px !important; font-size: 12px !important; }
    .s2-badge-stock.zero { background: #64748b !important; }
    .s2-badge-inv1 { background: #dc2626 !important; color: #ffffff !important; font-weight: 700 !important; padding: 2px 6px !important; border-radius: 4px !important; font-size: 11px !important; }

    /* KHỐI PHẠM VI ÁP DỤNG 3 CẤP */
    .th-up-scope-panel {
        display: none !important;
        background: #fffbeb !important;
        border: 2px solid #f59e0b !important;
        border-radius: 10px !important;
        padding: 14px 18px !important;
        margin-bottom: 16px !important;
        box-shadow: 0 6px 16px rgba(245, 158, 11, 0.12) !important;
    }
    .th-up-scope-panel.is-visible {
        display: block !important;
    }
    .th-up-scope-header {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        flex-wrap: wrap !important;
        gap: 10px !important;
        margin-bottom: 10px !important;
        padding-bottom: 10px !important;
        border-bottom: 1px dashed #fbbf24 !important;
    }
    .th-up-scope-title { font-size: 14px !important; font-weight: 700 !important; color: #92400e !important; }
    .th-up-scope-group {
        display: flex !important;
        align-items: flex-start !important;
        gap: 14px !important;
        padding: 12px 0 !important;
        border-bottom: 1px solid rgba(251, 191, 36, 0.35) !important;
    }
    .th-up-scope-group:last-child { border-bottom: none !important; padding-bottom: 2px !important; }
    .th-up-scope-parent {
        min-width: 195px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 8px !important;
        font-weight: 700 !important;
        color: #0f172a !important;
        font-size: 13.5px !important;
        padding-top: 4px !important;
        cursor: pointer !important;
    }
    .th-up-scope-right-col { flex: 1 !important; min-width: 0 !important; }
    .th-up-scope-children { display: flex !important; flex-wrap: wrap !important; gap: 8px 10px !important; }
    .th-up-brand-label {
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        margin: 0 !important;
        padding: 4px 10px !important;
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 6px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        color: #334155 !important;
        cursor: pointer !important;
        user-select: none !important;
    }
    .th-up-brand-label.is-checked {
        background: #0284c7 !important;
        border-color: #0284c7 !important;
        color: #ffffff !important;
    }

    .th-scope-subconfig-wrap { margin-top: 10px !important; }
    .th-btn-toggle-subconfig {
        display: inline-flex;
        align-items: center !important;
        gap: 6px !important;
        padding: 4px 12px !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        color: #6d28d9 !important;
        background: #f5f3ff !important;
        border: 1px dashed #a78bfa !important;
        border-radius: 6px !important;
        cursor: pointer !important;
    }
    .th-btn-toggle-subconfig.is-hidden,
    .th-scope-subconfig-wrap.is-hidden { display: none !important; }
    .th-scope-subconfig-box {
        display: none;
        margin-top: 8px !important;
        padding: 10px 14px !important;
        background: #ffffff !important;
        border: 1.5px dashed #8b5cf6 !important;
        border-radius: 8px !important;
    }
    .th-scope-subconfig-box.is-open { display: block !important; }
    .th-subconfig-head {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        flex-wrap: wrap !important;
        gap: 8px !important;
        margin-bottom: 8px !important;
        font-size: 12.5px !important;
    }
    .th-unchecked-brand-pill {
        display: inline-block !important;
        padding: 1px 7px !important;
        margin: 1px 2px !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        color: #6d28d9 !important;
        background: #ede9fe !important;
        border: 1px solid #ddd6fe !important;
        border-radius: 4px !important;
    }

    /* TABS SẢN PHẨM CHÍNH */
    .th-up-tabs {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 8px !important;
        border-bottom: 2px solid #cbd5e1 !important;
        margin-bottom: 16px !important;
        padding-left: 0 !important;
        list-style: none !important;
    }
    .th-up-tabs .nav-link {
        display: inline-flex !important;
        align-items: center !important;
        gap: 8px !important;
        padding: 10px 16px !important;
        font-size: 14px !important;
        font-weight: 700 !important;
        color: #475569 !important;
        background: #f8fafc !important;
        border-radius: 8px 8px 0 0 !important;
        border: 1px solid #e2e8f0 !important;
        border-bottom: none !important;
        text-decoration: none !important;
    }
    .th-up-tabs .nav-link.active {
        color: #0284c7 !important;
        background: #ffffff !important;
        border-color: #cbd5e1 #cbd5e1 #ffffff !important;
        border-top: 3px solid #0284c7 !important;
    }
    .th-up-badge-count {
        background: #0284c7 !important;
        color: #fff !important;
        font-size: 11.5px !important;
        font-weight: 700 !important;
        padding: 1px 8px !important;
        border-radius: 99px !important;
    }

    /* THANH LỌC THEO THƯƠNG HIỆU CỦA SẢN PHẨM CHÍNH TRONG MỖI TAB */
    .th-main-brand-filter-bar {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 8px !important;
        padding: 12px 16px !important;
        background: #f0f9ff !important;
        border: 1px solid #bae6fd !important;
        border-radius: 8px !important;
        margin-bottom: 14px !important;
    }
    .th-brand-pill-btn {
        display: inline-flex !important;
        align-items: center !important;
        gap: 5px !important;
        padding: 5px 12px !important;
        font-size: 12.5px !important;
        font-weight: 700 !important;
        color: #0369a1 !important;
        background: #ffffff !important;
        border: 1px solid #7dd3fc !important;
        border-radius: 99px !important;
        cursor: pointer !important;
        transition: all 0.15s ease !important;
    }
    .th-brand-pill-btn:hover {
        background: #e0f2fe !important;
    }
    .th-brand-pill-btn.active {
        background: #0284c7 !important;
        color: #ffffff !important;
        border-color: #0284c7 !important;
    }

    /* KHỐI SẢN PHẨM CHÍNH CỤ THỂ (TRONG TAB THEO SP CHÍNH LẺ) */
    .th-main-product-block {
        border: 2px solid #cbd5e1 !important;
        border-radius: 10px !important;
        margin-bottom: 20px !important;
        overflow: hidden !important;
        background: #ffffff !important;
    }
    .th-main-product-head {
        background: linear-gradient(90deg, #0f172a, #1e293b) !important;
        color: #ffffff !important;
        padding: 12px 18px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        flex-wrap: wrap !important;
        gap: 12px !important;
    }
    .th-main-product-info {
        display: flex !important;
        align-items: center !important;
        gap: 12px !important;
    }
    .th-main-product-thumb {
        width: 46px !important;
        height: 46px !important;
        border-radius: 6px !important;
        background: #ffffff !important;
        padding: 3px !important;
        object-fit: contain !important;
    }
    .th-main-product-title {
        font-size: 14.5px !important;
        font-weight: 700 !important;
        color: #ffffff !important;
        margin: 0 0 3px 0 !important;
    }
    .th-main-product-meta {
        font-size: 12px !important;
        color: #cbd5e1 !important;
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
    }

    /* TOOLBAR 2 HÀNG */
    .th-up-toolbar-2rows {
        display: flex !important;
        flex-direction: column !important;
        gap: 12px !important;
        padding: 14px 16px !important;
        margin-bottom: 14px !important;
        background: #f8fafc !important;
        border: 1.5px solid #cbd5e1 !important;
        border-radius: 8px !important;
    }
    .th-up-toolbar-row {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 14px !important;
        width: 100% !important;
    }
    .th-up-toolbar-row.row-top {
        padding-bottom: 12px !important;
        border-bottom: 1px dashed #cbd5e1 !important;
    }
    .th-up-toolbar-left {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 14px !important;
    }
    .th-up-field-group { display: inline-flex !important; align-items: center !important; gap: 8px !important; margin: 0 !important; }
    .th-up-field-label { font-size: 13.5px !important; font-weight: 700 !important; color: #dc2626 !important; margin: 0 !important; white-space: nowrap !important; }
    .th-up-datetime-input {
        height: 36px !important;
        padding: 4px 10px !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        color: #0f172a !important;
        background: #ffffff !important;
        border: 1.5px solid #7c3aed !important;
        border-radius: 6px !important;
        outline: none !important;
    }
    .th-up-discount-box {
        display: inline-flex !important;
        align-items: stretch !important;
        height: 36px !important;
        border: 2px solid #dc2626 !important;
        border-radius: 6px !important;
        overflow: hidden !important;
        background: #ffffff !important;
    }
    .th-up-discount-box input {
        border: none !important;
        outline: none !important;
        padding: 4px 10px !important;
        font-size: 14px !important;
        font-weight: 700 !important;
        color: #0f172a !important;
        background: #ffffff !important;
    }
    .th-up-discount-box .unit {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 10px !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        background: #fee2e2 !important;
        color: #dc2626 !important;
        border-left: 1px solid #fca5a5 !important;
    }

    /* Buttons */
    .th-up-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        height: 36px !important;
        padding: 0 14px !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        border-radius: 6px !important;
        border: none !important;
        cursor: pointer !important;
        white-space: nowrap !important;
    }
    .th-up-btn-red { background: #dc2626 !important; color: #ffffff !important; }
    .th-up-btn-purple { background: #7c3aed !important; color: #ffffff !important; }
    .th-up-btn-amber { background: #d97706 !important; color: #ffffff !important; }
    .th-up-btn-blue { background: #0284c7 !important; color: #ffffff !important; }
    .th-up-btn-blue.is-dirty { background: #f59e0b !important; }
    .th-up-btn-blue.is-saved { background: #16a34a !important; }

    /* Bảng sản phẩm */
    .th-up-table-wrap {
        width: 100% !important;
        overflow-x: auto !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 8px !important;
    }
    .th-up-table {
        width: 100% !important;
        border-collapse: collapse !important;
        background: #ffffff !important;
        margin: 0 !important;
    }
    .th-up-table thead th {
        background: #f1f5f9 !important;
        color: #334155 !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        padding: 11px 12px !important;
        border-bottom: 2px solid #cbd5e1 !important;
        white-space: nowrap !important;
    }
    .th-up-table tbody tr {
        border-bottom: 1px solid #e2e8f0 !important;
        cursor: grab !important;
    }
    .th-up-table tbody tr.th-row-selected {
        background-color: #f0f9ff !important;
    }
    .th-up-table tbody td {
        padding: 10px 12px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
    }

    /* DÒNG HẾT HẠN COUNTDOWN */
    .th-up-table tbody tr.is-expired-row {
        background-color: #fff5f5 !important;
        border: 1.5px solid #fca5a5 !important;
        border-left: 4px solid #ef4444 !important;
    }
    .th-up-table tbody tr.is-expired-row:hover {
        background-color: #fee2e2 !important;
    }
    .th-up-table tbody tr.is-expired-row .th-row-countdown-group {
        border-color: #ef4444 !important;
        background: #fff1f2 !important;
    }

    .th-row-countdown-group {
        display: inline-flex !important;
        align-items: stretch !important;
        height: 34px !important;
        border: 1.5px solid #94a3b8 !important;
        border-radius: 6px !important;
        overflow: hidden !important;
        background: #ffffff !important;
    }
    .th-row-countdown-input {
        border: none !important;
        outline: none !important;
        padding: 2px 8px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        color: #0f172a !important;
        background: transparent !important;
        width: 175px !important;
        cursor: pointer !important;
    }
    .th-row-countdown-clear {
        border: none !important;
        border-left: 1px solid #cbd5e1 !important;
        background: #f1f5f9 !important;
        color: #64748b !important;
        padding: 0 8px !important;
        font-size: 14px !important;
        font-weight: 700 !important;
        cursor: pointer !important;
    }
    .th-countdown-hint { display: block !important; font-size: 11px !important; font-weight: 600 !important; margin-top: 3px !important; }
    .th-countdown-hint.state-always { color: #64748b !important; }
    .th-countdown-hint.state-running { color: #15803d !important; }
    .th-countdown-hint.state-expired { color: #dc2626 !important; font-weight: 700 !important; }

    /* Ô nhập Giảm giá / Giảm % trong từng dòng */
    .th-row-discount-group {
        display: inline-flex !important;
        align-items: stretch !important;
        width: 155px !important;
        height: 34px !important;
        border: 1.5px solid #94a3b8 !important;
        border-radius: 6px !important;
        overflow: hidden !important;
        background: #ffffff !important;
    }
    .th-row-discount-input {
        flex: 1 !important;
        width: 100% !important;
        border: none !important;
        outline: none !important;
        padding: 4px 10px !important;
        font-size: 13.5px !important;
        font-weight: 700 !important;
        color: #0f172a !important;
        background: transparent !important;
        text-align: right !important;
    }
    .th-row-discount-unit {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        min-width: 32px !important;
        padding: 0 7px !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        background: #f1f5f9 !important;
        color: #0f172a !important;
        border-left: 1px solid #cbd5e1 !important;
        cursor: pointer !important;
    }
    .th-row-discount-unit.is-percent { background: #fef3c7 !important; color: #b45309 !important; }
    .th-row-discount-unit.is-fixed { background: #e0f2fe !important; color: #0369a1 !important; }
    .th-final-price-hint { display: block !important; font-size: 11.5px !important; color: #64748b !important; margin-top: 3px !important; }

    /* Badges phạm vi & phân loại */
    .th-upsale-cat-badge {
        display: inline-block !important;
        padding: 2px 8px !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        border-radius: 4px !important;
        background: #e0f2fe !important;
        color: #0369a1 !important;
        border: 1px solid #bae6fd !important;
        margin-bottom: 4px !important;
    }
    .th-scope-badge-group { display: flex !important; flex-direction: column !important; gap: 5px !important; }
    .th-scope-line { display: flex !important; flex-wrap: wrap !important; align-items: center !important; gap: 4px !important; }
    .th-scope-parent-tag { font-size: 11px !important; font-weight: 700 !important; padding: 2px 7px !important; border-radius: 4px !important; background: #334155 !important; color: #ffffff !important; }
    .th-scope-all-tag { display: inline-flex !important; align-items: center !important; gap: 4px !important; font-size: 11.5px !important; font-weight: 700 !important; padding: 2px 9px !important; border-radius: 99px !important; background: #dcfce7 !important; color: #15803d !important; border: 1px solid #86efac !important; }
    .th-scope-brand-tag { font-size: 11px !important; font-weight: 600 !important; padding: 2px 7px !important; border-radius: 4px !important; background: #f1f5f9 !important; color: #0f172a !important; border: 1px solid #cbd5e1 !important; }
    .th-scope-more-tag { font-size: 11px !important; font-weight: 700 !important; padding: 2px 7px !important; border-radius: 4px !important; background: #e0f2fe !important; color: #0369a1 !important; border: 1px solid #7dd3fc !important; cursor: help !important; }
    .th-scope-cfg-tag { font-size: 11px !important; font-weight: 700 !important; padding: 2px 7px !important; border-radius: 4px !important; background: #ede9fe !important; color: #6d28d9 !important; border: 1px solid #c4b5fd !important; cursor: help !important; }

    .th-compact-actions { display: inline-flex !important; align-items: center !important; gap: 5px !important; }
    .th-icon-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: 30px !important;
        padding: 0 9px !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        border-radius: 5px !important;
        border: none !important;
        cursor: pointer !important;
        gap: 4px !important;
    }
    .th-checkbox { width: 17px !important; height: 17px !important; cursor: pointer !important; accent-color: #dc2626 !important; margin: 0 !important; }

    #toast {
        position: fixed !important;
        top: 24px !important;
        right: 24px !important;
        min-width: 280px !important;
        max-width: 400px !important;
        padding: 13px 18px !important;
        border-radius: 10px !important;
        font-size: 14px !important;
        font-weight: 600 !important;
        color: #ffffff !important;
        background: #10b981 !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.18) !important;
        z-index: 99999 !important;
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
        opacity: 0 !important;
        visibility: hidden !important;
        transform: translateY(-15px) !important;
        transition: all 0.25s ease !important;
        pointer-events: none !important;
    }
    #toast.show { opacity: 1 !important; visibility: visible !important; transform: translateY(0) !important; }
    #toast.bg-danger { background: #ef4444 !important; }
    #toast.bg-success { background: #10b981 !important; }
</style>

@php
    $tabLabels = \App\Model\Upsale::getAllTabLabels();
    $scopedConfigNames = $scopedConfigNames ?? [];
    $upsaleMetaTexts = $upsaleMetaTexts ?? [];

    $parentGroupNames = [
        'laptop-moi'              => 'Laptop mới',
        'laptop-cu-re-hon-toi-70' => 'Laptop cũ',
        'laptop-moi-nhap-khau'    => 'Laptop nhập khẩu',
        'may-ban'                 => 'Máy bàn (PC)',
        'laptop'                  => 'Laptop (Cũ)',
    ];

    $brandNameMap = [];
    $totalBrandsCount = [];
    foreach ($scopeTree as $pKey => $pData) {
        $totalBrandsCount[$pKey] = count($pData['brands'] ?? []);
        foreach ($pData['brands'] as $bSlug => $bName) {
            $brandNameMap[$pKey][$bSlug] = $bName;
        }
    }
    $brandNameMap['laptop'] = $brandNameMap['laptop-moi'] ?? [];
    $totalBrandsCount['laptop'] = $totalBrandsCount['laptop-moi'] ?? 0;

    // Danh sách các Tab Sản Phẩm Chính hiển thị ở Index2
    $mainViewTabs = [
        'sp-chinh-le'             => ['title' => 'Theo SP Chính lẻ (Config)', 'icon' => 'fas fa-laptop-code', 'count' => $mainConfigBlocks->count()],
        'laptop-moi'              => ['title' => 'Laptop Mới', 'icon' => 'fas fa-laptop', 'count' => $mainScopeGroups['laptop-moi']->count()],
        'laptop-cu-re-hon-toi-70' => ['title' => 'Laptop Cũ', 'icon' => 'fas fa-history', 'count' => $mainScopeGroups['laptop-cu-re-hon-toi-70']->count()],
        'laptop-moi-nhap-khau'    => ['title' => 'Laptop Mới Nhập Khẩu', 'icon' => 'fas fa-globe-americas', 'count' => $mainScopeGroups['laptop-moi-nhap-khau']->count()],
        'may-ban'                 => ['title' => 'Máy Bàn (PC)', 'icon' => 'fas fa-desktop', 'count' => $mainScopeGroups['may-ban']->count()],
        'unassigned'              => ['title' => 'Chưa gán SP Chính', 'icon' => 'fas fa-question-circle', 'count' => $mainScopeGroups['unassigned']->count()],
    ];

    // Chọn Tab mở mặc định (ưu tiên tab đầu tiên có dữ liệu)
    $defaultActiveMainTab = 'laptop-moi';
    foreach ($mainViewTabs as $mKey => $mMeta) {
        if ($mMeta['count'] > 0) {
            $defaultActiveMainTab = $mKey;
            break;
        }
    }
@endphp

<div class="pcoded-main-container">
    <div class="pcoded-content">

        <!-- THANH CHUYỂN ĐỔI GIỮA INDEX 1 & INDEX 2 -->
        <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 10px;">
            <div>
                <h4 class="mb-0 font-weight-bold text-dark">Quản lý Upsale — Xem theo Sản Phẩm Chính (Index 2)</h4>
                <small class="text-muted">Hiển thị danh sách sản phẩm mua kèm (Upsale) được gom theo từng nhóm/hãng và từng cấu hình Sản phẩm chính</small>
            </div>
            <div class="th-view-switcher">
                <a href="{{ route('admin.upsale.index') }}">
                    <i class="fas fa-boxes mr-1"></i> Xem theo Loại SP Mua kèm (Index 1)
                </a>
                <a href="{{ url()->current() }}" class="active">
                    <i class="fas fa-laptop mr-1"></i> Xem theo Sản phẩm chính (Index 2)
                </a>
            </div>
        </div>

        <!-- 1. KHỐI LỌC & THÊM SẢN PHẨM VÀO UPSALE -->
        <div class="th-up-card">
            <div class="th-up-card-header">
                <h5>1. Tìm & Thêm cấu hình sản phẩm mua kèm mới vào Upsale</h5>
            </div>
            <div class="th-up-card-body">
                @include('errors.msg')
                @include('errors.toast')

                <form action="{{ route('admin.upsale.addProducts') }}" method="POST">
                    @csrf

                    <div class="th-up-filter-bar">
                        <div>
                            <span class="th-up-step-badge mb-1"><i class="fas fa-filter"></i> Bước 1: Lọc nguồn hàng</span>
                            <div class="d-flex flex-wrap align-items-center mt-1" style="gap: 12px;">
                                <div>
                                    <label style="font-size: 12px; font-weight: 700; color: #475569; display: block; margin-bottom: 3px;">Loại sản phẩm:</label>
                                    <select id="filter-upsale-type" class="th-up-select-native">
                                        @foreach(\App\Model\Upsale::UPSALE_TYPES as $typeSlug => $typeName)
                                            <option value="{{ $typeSlug }}">{{ $typeName }} ({{ $typeSlug }})</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div id="filter-acc-group-wrap">
                                    <label style="font-size: 12px; font-weight: 700; color: #475569; display: block; margin-bottom: 3px;">Nhóm phụ kiện:</label>
                                    <select id="filter-acc-group" class="th-up-select-native">
                                        <option value="">-- Tất cả nhóm phụ kiện (2.1 -> 2.17) --</option>
                                        @foreach(\App\Model\Upsale::ACCESSORY_GROUPS as $gSlug => $gName)
                                            <option value="{{ $gSlug }}">{{ $gName }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div style="padding-top: 19px;">
                                    <label class="th-up-inv-check-wrap">
                                        <input type="checkbox" id="filter-only-inventory" class="th-checkbox" checked>
                                        <span>Chỉ hiện SP có Tồn kho (Kho > 0 / Inventory = 1)</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="th-up-picker-box">
                        <div class="th-up-picker-header">
                            <div>
                                <div class="th-up-picker-title">
                                    <span class="th-up-step-badge" style="background: #0284c7 !important;"><i class="fas fa-hand-pointer"></i> Bước 2: Chọn sản phẩm</span>
                                    <span>Bấm vào ô bên dưới để tìm & chọn cấu hình sản phẩm cần đưa vào Upsale</span>
                                </div>
                                <div class="th-up-picker-sub mt-1">
                                    Đang tìm thấy <strong class="text-danger" id="s2-total-loaded">0</strong> cấu hình phù hợp.
                                </div>
                            </div>

                            <div style="display: flex; gap: 8px;">
                                <button type="button" id="btn-s2-select-all" class="th-up-btn th-up-btn-blue">
                                    <i class="fas fa-check-double"></i> Chọn tất cả (<span class="s2-total-loaded-btn">0</span>)
                                </button>
                                <button type="button" id="btn-s2-clear-all" class="th-up-btn" style="background: #64748b !important; color: #fff !important;">
                                    <i class="fas fa-times"></i> Xóa chọn
                                </button>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <select name="config_ids[]" id="upsale-config-select" class="form-control" multiple="multiple" style="width: 100%;"></select>
                        </div>

                        <button type="submit" class="th-up-btn" style="background: #16a34a !important; color: #fff !important; height: 42px !important; padding: 0 22px !important; font-size: 14px !important;">
                            <i class="feather icon-plus"></i> Thêm các sản phẩm đã chọn vào danh sách Upsale
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 2. KHỐI BẢNG QUẢN LÝ THEO SẢN PHẨM CHÍNH -->
        @php
            $upsaleGlobalEnabled = $upsaleGlobalEnabled ?? \App\Model\Upsale::isGlobalEnabled();
        @endphp
        <div class="th-up-card">
            <div class="th-up-card-header">
                <h5>2. Bảng Sản phẩm chính & Danh sách sản phẩm Upsale đi kèm</h5>

                <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                    <span id="upsale-global-status-badge"
                          class="badge {{ $upsaleGlobalEnabled ? 'badge-success' : 'badge-danger' }}"
                          style="font-size: 12.5px; padding: 7px 12px; border-radius: 6px;">
                        <i class="fas {{ $upsaleGlobalEnabled ? 'fa-eye' : 'fa-eye-slash' }} mr-1"></i>
                        {{ $upsaleGlobalEnabled ? 'Đang HIỂN THỊ toàn trang' : 'Đang ẨN toàn bộ Upsale' }}
                    </span>
                    <button type="button"
                            id="btn-toggle-global-upsale"
                            data-enabled="{{ $upsaleGlobalEnabled ? 1 : 0 }}"
                            class="th-up-btn {{ $upsaleGlobalEnabled ? 'th-up-btn-red' : '' }}"
                            style="{{ $upsaleGlobalEnabled ? '' : 'background: #16a34a !important; color: #fff !important;' }}">
                        <i class="fas {{ $upsaleGlobalEnabled ? 'fa-eye-slash' : 'fa-eye' }}"></i>
                        {{ $upsaleGlobalEnabled ? 'Ẩn toàn bộ Upsale' : 'Bật lại Upsale toàn trang' }}
                    </button>

                    <!-- INPUT TỔNG LƯU TIÊU ĐỀ KHỐI UPSALE VÀO META_DATA -->
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <label class="mb-0 font-weight-bold text-primary" style="font-size: 13px; white-space: nowrap;">
                            <i class="fas fa-heading"></i> Tiêu đề tổng ngoài Web:
                        </label>
                        <input type="text"
                               class="th-up-select-native upsale-meta-input"
                               style="width: 260px; border-color: #0284c7 !important;"
                               data-meta-key="upsale_main_title"
                               data-meta-name="Tiêu đề khối Upsale"
                               value="{{ $upsaleMetaTexts['upsale_main_title'] ?? 'Ưu đãi mua kèm giá sốc' }}"
                               placeholder="VD: Ưu đãi mua kèm giá sốc">
                    </div>
                </div>
            </div>

            <div class="th-up-card-body">

                <!-- KHỐI CẤU HÌNH PHẠM VI 3 CẤP (CHỈ HIỆN KHI TÍCH CHỌN CHECKBOX SẢN PHẨM UPSALE DƯỚI BẢNG) -->
                <div class="th-up-scope-panel" id="th-scope-panel">
                    <div class="th-up-scope-header">
                        <span class="th-up-scope-title">
                            <i class="fas fa-sitemap mr-1"></i> Cập nhật Phạm vi Sản phẩm chính (3 nhóm Laptop &rarr; Hãng &rarr; SP chính lẻ) cho <strong class="text-danger"><span class="global-selected-count">0</span> SP Upsale</strong> đang chọn:
                        </span>
                        <button type="button" id="btn-apply-bulk-scope" class="th-up-btn th-up-btn-amber">
                            <i class="fas fa-save"></i> Lưu Phạm vi (<span class="global-selected-count">0</span> SP)
                        </button>
                    </div>

                    @foreach($scopeTree as $parentSlug => $groupData)
                        <div class="th-up-scope-group" data-parent="{{ $parentSlug }}">
                            <label class="th-up-scope-parent">
                                <input type="checkbox"
                                       class="th-checkbox scope-parent-cb"
                                       id="scope_parent_{{ $parentSlug }}"
                                       data-parent="{{ $parentSlug }}">
                                <span>Tất cả {{ $groupData['name'] }}</span>
                            </label>

                            <div class="th-up-scope-right-col">
                                <div class="th-up-scope-children">
                                    @forelse($groupData['brands'] as $brandSlug => $brandName)
                                        <label class="th-up-brand-label">
                                            <input type="checkbox"
                                                   class="th-checkbox scope-child-cb scope-child-of-{{ $parentSlug }}"
                                                   data-parent="{{ $parentSlug }}"
                                                   data-brand-name="{{ $brandName }}"
                                                   value="{{ $brandSlug }}">
                                            <span>{{ $brandName }}</span>
                                        </label>
                                    @empty
                                        <span class="text-muted small">Chưa có thương hiệu con</span>
                                    @endforelse
                                </div>

                                @if(!empty($groupData['is_laptop']))
                                    <div class="th-scope-subconfig-wrap" id="subconfig-wrap-{{ $parentSlug }}">
                                        <button type="button"
                                                class="th-btn-toggle-subconfig"
                                                id="btn-open-subconfig-{{ $parentSlug }}"
                                                data-parent="{{ $parentSlug }}">
                                            <i class="fas fa-laptop-medical"></i> + Chọn sản phẩm lẻ (config_id) của các hãng không tích chọn trong {{ $groupData['name'] }}
                                        </button>

                                        <div class="th-scope-subconfig-box" id="subconfig-box-{{ $parentSlug }}" data-parent="{{ $parentSlug }}">
                                            <div class="th-subconfig-head">
                                                <div>
                                                    <strong style="color: #5b21b6;"><i class="fas fa-level-up-alt fa-rotate-90 mr-1"></i> Chọn SP lẻ ({{ $groupData['name'] }}) của hãng chưa tích:</strong>
                                                    <span id="unchecked-brands-list-{{ $parentSlug }}"></span>
                                                </div>
                                                <span class="text-muted" style="font-size: 11.5px;">
                                                    Tìm thấy <strong class="text-danger" id="subconfig-count-{{ $parentSlug }}">0</strong> cấu hình khả dụng
                                                </span>
                                            </div>

                                            <select class="form-control scope-config-select"
                                                    id="scope-config-select-{{ $parentSlug }}"
                                                    data-parent="{{ $parentSlug }}"
                                                    multiple="multiple"
                                                    style="width: 100%;"></select>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- DANH SÁCH TABS THEO SẢN PHẨM CHÍNH -->
                <ul class="th-up-tabs nav" id="mainProductTabs" role="tablist">
                    @foreach($mainViewTabs as $mTabKey => $mTabInfo)
                        <li class="nav-item">
                            <a class="nav-link {{ $defaultActiveMainTab === $mTabKey ? 'active' : '' }}"
                               id="maintab-{{ $mTabKey }}-link"
                               data-toggle="tab"
                               href="#maintab-{{ $mTabKey }}"
                               role="tab">
                                <i class="{{ $mTabInfo['icon'] }}"></i>
                                <span>{{ $mTabInfo['title'] }}</span>
                                <span class="th-up-badge-count">{{ $mTabInfo['count'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <!-- NỘI DUNG TỪNG TAB SẢN PHẨM CHÍNH -->
                <div class="tab-content" id="mainProductTabsContent">

                    <!-- =========================================================================
                         TAB 1: THEO TỪNG SẢN PHẨM CHÍNH LẺ (CONFIG_ID) CÓ CHỨA DANH SÁCH UPSALE
                         ========================================================================= -->
                    <div class="tab-pane fade {{ $defaultActiveMainTab === 'sp-chinh-le' ? 'show active' : '' }}" id="maintab-sp-chinh-le" role="tabpanel">
                        @if($mainConfigBlocks->count() > 0)
                            @foreach($mainConfigBlocks as $blockIndex => $block)
                                @php
                                    $mCfg = $block['main_config'];
                                    $mProd = $mCfg->color->product ?? null;
                                    $mPrice = ($mCfg->price_promotion > 0) ? $mCfg->price_promotion : $mCfg->price;
                                    $mUpsales = $block['items'];
                                    $paneKey = 'maincfg_' . $mCfg->id;
                                @endphp
                                <div class="th-main-product-block" id="main-block-{{ $mCfg->id }}">
                                    <!-- Header thông tin Sản phẩm chính -->
                                    <div class="th-main-product-head">
                                        <div class="th-main-product-info">
                                            @if($mProd && $mProd->picture)
                                                <img src="/upload/{{ $mProd->picture }}" class="th-main-product-thumb" alt="{{ $mCfg->name }}">
                                            @endif
                                            <div>
                                                <h6 class="th-main-product-title">
                                                    <span class="badge badge-warning mr-1">SP Chính #{{ $mCfg->id }}</span>
                                                    {{ $mCfg->name }}
                                                </h6>
                                                <div class="th-main-product-meta">
                                                    <span>Giá máy: <strong class="text-warning">{{ number_format($mPrice, 0, ',', '.') }}đ</strong></span>
                                                    <span>|</span>
                                                    <span>Tồn kho máy: <strong class="text-success">{{ $mCfg->sl_inventory ?? 0 }}</strong></span>
                                                    <span>|</span>
                                                    <span>Nhóm:
                                                        @foreach($block['parent_groups'] as $pg)
                                                            <span class="badge badge-info">{{ $parentGroupNames[$pg] ?? $pg }}</span>
                                                        @endforeach
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <div>
                                            <span class="badge badge-light p-2" style="font-size: 13px;">
                                                Đang gắn <strong class="text-danger">{{ $mUpsales->count() }}</strong> SP Upsale
                                            </span>
                                        </div>
                                    </div>

                                    <div class="p-3">
                                        <!-- Thanh công cụ Giảm giá / Countdown hàng loạt cho SP chính này -->
                                        <div class="th-up-toolbar-2rows" data-type="{{ $paneKey }}">
                                            <div class="th-up-toolbar-row row-top">
                                                <div class="th-up-toolbar-left">
                                                    <div class="th-up-field-group">
                                                        <span class="th-up-field-label" style="color: #7c3aed !important;">
                                                            <i class="far fa-clock"></i> Countdown hàng loạt:
                                                        </span>
                                                        <input type="datetime-local" class="th-up-datetime-input input-bulk-countdown" data-type="{{ $paneKey }}">
                                                    </div>
                                                    <button type="button" class="th-up-btn th-up-btn-purple btn-apply-bulk-countdown" data-type="{{ $paneKey }}">
                                                        <i class="fas fa-clock"></i> Áp dụng giờ (<span class="selected-count" data-type="{{ $paneKey }}">0</span> SP)
                                                    </button>
                                                    <button type="button" class="th-up-btn btn-clear-bulk-countdown" style="background: #64748b !important; color: #fff !important;" data-type="{{ $paneKey }}">
                                                        <i class="fas fa-infinity"></i> Xóa giờ
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="th-up-toolbar-row row-bottom">
                                                <div class="th-up-toolbar-left">
                                                    <div class="th-up-field-group">
                                                        <span class="th-up-field-label">Giảm %</span>
                                                        <div class="th-up-discount-box">
                                                            <input type="number" min="0" max="100" step="0.5" style="width: 85px;" class="input-bulk-percent" data-type="{{ $paneKey }}" placeholder="VD: 5">
                                                            <span class="unit">%</span>
                                                        </div>
                                                    </div>
                                                    <div class="th-up-field-group">
                                                        <span class="th-up-field-label">Giảm tiền</span>
                                                        <div class="th-up-discount-box">
                                                            <input type="text" style="width: 130px;" class="format-price input-bulk-fixed" data-type="{{ $paneKey }}" placeholder="VD: 200.000">
                                                            <span class="unit">đ</span>
                                                        </div>
                                                    </div>
                                                    <button type="button" class="th-up-btn th-up-btn-red btn-apply-bulk" data-type="{{ $paneKey }}">
                                                        <i class="fas fa-bolt"></i> Áp dụng mức giảm (<span class="selected-count" data-type="{{ $paneKey }}">0</span> SP)
                                                    </button>
                                                </div>

                                                <div style="margin-left: auto;">
                                                    <button type="button" class="th-up-btn th-up-btn-blue btn-save-position" data-type="{{ $paneKey }}" data-label="SP #{{ $mCfg->id }}">
                                                        <i class="fas fa-save"></i> Lưu vị trí (SP #{{ $mCfg->id }})
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Bảng các SP Upsale thuộc chiếc Laptop chính này -->
                                        <div class="th-up-table-wrap">
                                            <table class="th-up-table">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 55px;" class="text-center">
                                                            <input type="checkbox" class="th-checkbox check-all-tab" data-type="{{ $paneKey }}">
                                                        </th>
                                                        <th style="width: 28%;">SP MUA KÈM (UPSALE) / TỒN KHO</th>
                                                        <th style="width: 20%;">PHẠM VI HIỆN TẠI</th>
                                                        <th style="width: 15%;">GIẢM GIÁ / GIẢM %</th>
                                                        <th style="width: 17%;">THỜI GIAN COUNTDOWN</th>
                                                        <th style="width: 15%;" class="text-center">THAO TÁC</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="sortable-list" data-type="{{ $paneKey }}">
                                                    @foreach($mUpsales as $item)
                                                        @php
                                                            $cfg = $item->config;
                                                            $product = $cfg->color->product ?? null;
                                                            $upCatKey = \App\Model\Upsale::resolveGroupKey($product);
                                                            $upCatLabel = $tabLabels[$upCatKey] ?? $upCatKey;
                                                            $isPercent = $item->discount_type === 'percent';
                                                            $displayDiscountVal = $isPercent
                                                                ? rtrim(rtrim(number_format($item->discount_value, 2, '.', ''), '0'), '.')
                                                                : number_format($item->discount_value, 0, ',', '.');
                                                            $rules = is_array($item->scope_rules) ? $item->scope_rules : [];

                                                            $hasCountdown = !empty($item->countdown_at);
                                                            $isRowExpired = false;
                                                            $formattedRowCountdown = '';
                                                            if ($hasCountdown) {
                                                                try {
                                                                    $dtRow = \Carbon\Carbon::parse($item->countdown_at);
                                                                    $formattedRowCountdown = $dtRow->format('Y-m-d\TH:i');
                                                                    $isRowExpired = $dtRow->isPast();
                                                                } catch (\Exception $e) {
                                                                    $hasCountdown = false;
                                                                }
                                                            }
                                                        @endphp
                                                        <tr data-id="{{ $item->id }}"
                                                            class="upsale-row-item {{ $isRowExpired ? 'is-expired-row' : '' }}"
                                                            data-scope='@json($rules)'>
                                                            <td class="text-center" style="white-space: nowrap;">
                                                                <i class="fas fa-grip-lines text-muted mr-2 drag-handle" style="cursor: grab;"></i>
                                                                <input type="checkbox" class="th-checkbox row-checkbox" data-type="{{ $paneKey }}" value="{{ $item->id }}">
                                                            </td>
                                                            <td>
                                                                <span class="th-upsale-cat-badge">{{ $upCatLabel }}</span><br>
                                                                <strong class="text-primary">{{ number_format($cfg->price_promotion, 0, ',', '.') }}đ</strong>
                                                                @if($cfg->inventory == 1)
                                                                    <span class="s2-badge-inv1 ml-1">Inventory: 1</span>
                                                                @endif
                                                                <div style="font-size: 13px; color: #334155; margin: 2px 0;">{{ $cfg->name ?? '' }}</div>
                                                                <span class="s2-badge-stock">Kho: {{ $cfg->sl_inventory ?? 0 }}</span>
                                                            </td>
                                                            <td class="scope-cell-item" data-id="{{ $item->id }}">
                                                                <span class="th-scope-cfg-tag"><i class="fas fa-link"></i> Gắn riêng cho máy #{{ $mCfg->id }}</span>
                                                            </td>
                                                            <td>
                                                                <div class="th-row-discount-group">
                                                                    <input type="text"
                                                                           class="th-row-discount-input row-discount-ajax"
                                                                           data-id="{{ $item->id }}"
                                                                           data-discount-type="{{ $item->discount_type }}"
                                                                           value="{{ $displayDiscountVal }}">
                                                                    <span class="th-row-discount-unit {{ $isPercent ? 'is-percent' : 'is-fixed' }}"
                                                                          data-id="{{ $item->id }}"
                                                                          title="Bấm để đổi giữa % và đ">
                                                                        {{ $isPercent ? '%' : 'đ' }}
                                                                    </span>
                                                                </div>
                                                                <span class="th-final-price-hint final-price-item" data-id="{{ $item->id }}">
                                                                    Giá sau giảm: <strong class="text-danger">{{ number_format($item->upsale_price, 0, ',', '.') }}đ</strong>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <div class="th-row-countdown-group">
                                                                    <input type="datetime-local"
                                                                           class="th-row-countdown-input row-countdown-ajax"
                                                                           data-id="{{ $item->id }}"
                                                                           value="{{ $formattedRowCountdown }}">
                                                                    <button type="button" class="th-row-countdown-clear btn-clear-row-countdown" data-id="{{ $item->id }}">&times;</button>
                                                                </div>
                                                                <span class="th-countdown-hint countdown-hint-item {{ !$hasCountdown ? 'state-always' : ($isRowExpired ? 'state-expired' : 'state-running') }}"
                                                                      data-id="{{ $item->id }}">
                                                                    @if(!$hasCountdown)
                                                                        <i class="fas fa-infinity"></i> Luôn hiển thị
                                                                    @elseif($isRowExpired)
                                                                        <i class="fas fa-exclamation-triangle"></i> Đã hết hạn KM
                                                                    @else
                                                                        <i class="fas fa-clock"></i> Đang chạy KM
                                                                    @endif
                                                                </span>
                                                            </td>
                                                            <td class="text-center">
                                                                <div class="th-compact-actions">
                                                                    <button type="button"
                                                                            class="th-icon-btn btn-item-hot-toggle {{ $item->is_hot ? 'btn-warning' : 'btn-light border' }}"
                                                                            data-id="{{ $item->id }}"
                                                                            data-status="{{ $item->is_hot ? 1 : 0 }}">
                                                                        <i class="fas fa-star"></i> {{ $item->is_hot ? 'Hot' : 'Thường' }}
                                                                    </button>
                                                                    <button type="button"
                                                                            class="th-icon-btn btn-item-toggle {{ $item->is_active ? 'btn-success' : 'btn-secondary' }}"
                                                                            data-id="{{ $item->id }}"
                                                                            data-status="{{ $item->is_active ? 1 : 0 }}">
                                                                        <i class="fas fa-power-off"></i> {{ $item->is_active ? 'Bật' : 'Tắt' }}
                                                                    </button>
                                                                    <button type="button"
                                                                            class="th-icon-btn btn-warning btn-detach-main-cfg"
                                                                            data-id="{{ $item->id }}"
                                                                            data-main-cfg="{{ $mCfg->id }}"
                                                                            title="Gỡ SP mua kèm này khỏi máy #{{ $mCfg->id }}">
                                                                        <i class="fas fa-unlink"></i> Gỡ
                                                                    </button>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="alert alert-info mb-0">
                                Hiện chưa có sản phẩm chính lẻ (`config_id`) nào được gán riêng. Bạn có thể tích chọn SP Upsale ở các tab bên cạnh để gán vào từng máy Laptop cụ thể.
                            </div>
                        @endif
                    </div>

                    <!-- =========================================================================
                         TABS 2, 3, 4, 5, 6: THEO NHÓM SẢN PHẨM CHÍNH (LAPTOP MỚI / CŨ / NHẬP KHẨU / PC / CHƯA GÁN)
                         ========================================================================= -->
                    @foreach(['laptop-moi', 'laptop-cu-re-hon-toi-70', 'laptop-moi-nhap-khau', 'may-ban', 'unassigned'] as $mainGroupKey)
                        @php
                            $groupItems = $mainScopeGroups[$mainGroupKey] ?? collect();
                            $groupTitle = $mainViewTabs[$mainGroupKey]['title'] ?? $mainGroupKey;
                            $availableBrands = $scopeTree[$mainGroupKey]['brands'] ?? [];
                        @endphp

                        <div class="tab-pane fade {{ $defaultActiveMainTab === $mainGroupKey ? 'show active' : '' }}"
                             id="maintab-{{ $mainGroupKey }}"
                             role="tabpanel">

                            @if($groupItems->count() > 0)
                                <!-- Thanh lọc nhanh theo Thương hiệu của Sản phẩm chính & Loại SP Upsale -->
                                @if($mainGroupKey !== 'unassigned' && count($availableBrands) > 0)
                                    <div class="th-main-brand-filter-bar" data-group="{{ $mainGroupKey }}">
                                        <span class="font-weight-bold text-dark mr-1" style="font-size: 13px;">
                                            <i class="fas fa-filter text-primary"></i> Lọc theo Hãng {{ $groupTitle }}:
                                        </span>
                                        <button type="button" class="th-brand-pill-btn active" data-group="{{ $mainGroupKey }}" data-brand="all">
                                            Tất cả ({{ $groupItems->count() }})
                                        </button>
                                        @foreach($availableBrands as $bSlug => $bName)
                                            <button type="button" class="th-brand-pill-btn" data-group="{{ $mainGroupKey }}" data-brand="{{ $bSlug }}">
                                                {{ $bName }}
                                            </button>
                                        @endforeach
                                        @if($mainGroupKey !== 'may-ban')
                                            <button type="button" class="th-brand-pill-btn" data-group="{{ $mainGroupKey }}" data-brand="__only_specific_cfg__">
                                                <i class="fas fa-laptop-code"></i> Chỉ gắn SP lẻ (config_id)
                                            </button>
                                        @endif

                                        <!-- Lọc phụ theo loại sản phẩm Upsale + Sửa nhanh Text hiển thị của loại đó -->
                                        <div style="margin-left: auto; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                            <select class="th-up-select-native filter-sub-upsale-cat" data-group="{{ $mainGroupKey }}" style="height: 32px !important; font-size: 12.5px !important; padding: 2px 10px !important;">
                                                <option value="all">-- Tất cả loại SP mua kèm --</option>
                                                @foreach($tabLabels as $uCatKey => $uCatName)
                                                    <option value="{{ $uCatKey }}" data-saved-title="{{ $upsaleMetaTexts['upsale_tab_' . $uCatKey] ?? '' }}">{{ $uCatName }}</option>
                                                @endforeach
                                            </select>

                                            <!-- Ô sửa nhanh Text hiển thị của Loại SP mua kèm đang chọn (Lưu vào MetaData giống bên Index 1) -->
                                            <div class="subcat-meta-editor-{{ $mainGroupKey }}" style="display: none; align-items: center; gap: 6px;">
                                                <input type="text"
                                                       class="th-up-select-native upsale-meta-input subcat-meta-input-{{ $mainGroupKey }}"
                                                       style="width: 240px; height: 32px !important; font-size: 12.5px !important; border-color: #0284c7 !important;"
                                                       data-meta-key=""
                                                       data-meta-name=""
                                                       placeholder="Text hiển thị ưu đãi của nhóm này...">
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <!-- Thanh công cụ 2 hàng: Countdown hàng loạt + Giảm giá hàng loạt + Lưu vị trí -->
                                <div class="th-up-toolbar-2rows" data-type="{{ $mainGroupKey }}">
                                    <div class="th-up-toolbar-row row-top">
                                        <div class="th-up-toolbar-left">
                                            <div class="th-up-field-group">
                                                <span class="th-up-field-label" style="color: #7c3aed !important;">
                                                    <i class="far fa-clock"></i> Countdown hàng loạt:
                                                </span>
                                                <input type="datetime-local" class="th-up-datetime-input input-bulk-countdown" data-type="{{ $mainGroupKey }}">
                                            </div>

                                            <button type="button" class="th-up-btn th-up-btn-purple btn-apply-bulk-countdown" data-type="{{ $mainGroupKey }}">
                                                <i class="fas fa-clock"></i> Áp dụng giờ (<span class="selected-count" data-type="{{ $mainGroupKey }}">0</span> SP)
                                            </button>

                                            <button type="button" class="th-up-btn btn-clear-bulk-countdown" style="background: #64748b !important; color: #fff !important;" data-type="{{ $mainGroupKey }}">
                                                <i class="fas fa-infinity"></i> Xóa giờ (Luôn hiện)
                                            </button>
                                        </div>
                                    </div>

                                    <div class="th-up-toolbar-row row-bottom">
                                        <div class="th-up-toolbar-left">
                                            <div class="th-up-field-group">
                                                <span class="th-up-field-label">Giảm %</span>
                                                <div class="th-up-discount-box">
                                                    <input type="number" min="0" max="100" step="0.5" style="width: 90px;" class="input-bulk-percent" data-type="{{ $mainGroupKey }}" placeholder="VD: 5">
                                                    <span class="unit">%</span>
                                                </div>
                                            </div>

                                            <div class="th-up-field-group">
                                                <span class="th-up-field-label">Giảm tiền</span>
                                                <div class="th-up-discount-box">
                                                    <input type="text" style="width: 135px;" class="format-price input-bulk-fixed" data-type="{{ $mainGroupKey }}" placeholder="VD: 200.000">
                                                    <span class="unit">đ</span>
                                                </div>
                                            </div>

                                            <button type="button" class="th-up-btn th-up-btn-red btn-apply-bulk" data-type="{{ $mainGroupKey }}">
                                                <i class="fas fa-bolt"></i> Áp dụng mức giảm (<span class="selected-count" data-type="{{ $mainGroupKey }}">0</span> SP)
                                            </button>
                                        </div>

                                        <div style="margin-left: auto; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                            <button type="button" class="th-up-btn th-up-btn-blue btn-save-position" data-type="{{ $mainGroupKey }}" data-label="{{ $groupTitle }}">
                                                <i class="fas fa-save"></i> Lưu vị trí ({{ $groupTitle }})
                                            </button>
                                            <button type="button"
                                                    class="th-up-btn th-up-btn-red btn-delete-upsale-category"
                                                    data-mode="main_scope"
                                                    data-group-key="{{ $mainGroupKey }}"
                                                    data-label="{{ $groupTitle }}"
                                                    title="Xóa toàn bộ sản phẩm Upsale thuộc nhóm/danh mục đang lọc">
                                                <i class="fas fa-trash-alt"></i> Xóa cả danh mục này
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Bảng danh sách sản phẩm Upsale nằm trong nhóm Sản phẩm chính này -->
                                <div class="th-up-table-wrap">
                                    <table class="th-up-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 55px;" class="text-center">
                                                    <input type="checkbox" class="th-checkbox check-all-tab" data-type="{{ $mainGroupKey }}">
                                                </th>
                                                <th style="width: 27%;">SP MUA KÈM (UPSALE) / TỒN KHO</th>
                                                <th style="width: 21%;">PHẠM VI HIỆN TẠI (HÃNG / MÁY LẺ)</th>
                                                <th style="width: 15%;">GIẢM GIÁ / GIẢM %</th>
                                                <th style="width: 17%;">THỜI GIAN COUNTDOWN</th>
                                                <th style="width: 15%;" class="text-center">THAO TÁC</th>
                                            </tr>
                                        </thead>
                                        <tbody class="sortable-list" data-type="{{ $mainGroupKey }}">
                                            @foreach($groupItems as $item)
                                                @php
                                                    $cfg = $item->config;
                                                    $product = $cfg->color->product ?? null;
                                                    $upCatKey = \App\Model\Upsale::resolveGroupKey($product);
                                                    $upCatLabel = $tabLabels[$upCatKey] ?? $upCatKey;
                                                    $isPercent = $item->discount_type === 'percent';
                                                    $displayDiscountVal = $isPercent
                                                        ? rtrim(rtrim(number_format($item->discount_value, 2, '.', ''), '0'), '.')
                                                        : number_format($item->discount_value, 0, ',', '.');
                                                    $rules = is_array($item->scope_rules) ? $item->scope_rules : [];

                                                    // Lấy danh sách hãng của nhóm hiện tại để phục vụ bộ lọc nhanh bằng JS
                                                    $ruleForThisGroup = $rules[$mainGroupKey] ?? ($mainGroupKey === 'laptop-moi' && isset($rules['laptop']) ? $rules['laptop'] : []);
                                                    $brandsInThisGroup = isset($ruleForThisGroup['brands']) && is_array($ruleForThisGroup['brands'])
                                                        ? $ruleForThisGroup['brands']
                                                        : (is_array($ruleForThisGroup) && !isset($ruleForThisGroup['config_ids']) ? $ruleForThisGroup : []);
                                                    $cfgsInThisGroup = isset($ruleForThisGroup['config_ids']) && is_array($ruleForThisGroup['config_ids'])
                                                        ? $ruleForThisGroup['config_ids']
                                                        : [];

                                                    $hasCountdown = !empty($item->countdown_at);
                                                    $isRowExpired = false;
                                                    $formattedRowCountdown = '';
                                                    if ($hasCountdown) {
                                                        try {
                                                            $dtRow = \Carbon\Carbon::parse($item->countdown_at);
                                                            $formattedRowCountdown = $dtRow->format('Y-m-d\TH:i');
                                                            $isRowExpired = $dtRow->isPast();
                                                        } catch (\Exception $e) {
                                                            $hasCountdown = false;
                                                        }
                                                    }
                                                @endphp
                                                <tr data-id="{{ $item->id }}"
                                                    class="upsale-row-item {{ $isRowExpired ? 'is-expired-row' : '' }}"
                                                    data-scope='@json($rules)'
                                                    data-group-brands='@json(array_values($brandsInThisGroup))'
                                                    data-has-specific-cfg="{{ count($cfgsInThisGroup) > 0 ? '1' : '0' }}"
                                                    data-upsale-cat="{{ $upCatKey }}">
                                                    <td class="text-center" style="white-space: nowrap;">
                                                        <i class="fas fa-grip-lines text-muted mr-2 drag-handle" style="cursor: grab;"></i>
                                                        <input type="checkbox" class="th-checkbox row-checkbox" data-type="{{ $mainGroupKey }}" value="{{ $item->id }}">
                                                    </td>
                                                    <td>
                                                        <span class="th-upsale-cat-badge">{{ $upCatLabel }}</span><br>
                                                        <strong class="text-primary">{{ number_format($cfg->price_promotion, 0, ',', '.') }}đ</strong>
                                                        @if($cfg->inventory == 1)
                                                            <span class="s2-badge-inv1 ml-1">Inventory: 1</span>
                                                        @endif
                                                        <div style="font-size: 13px; color: #334155; margin: 2px 0;">{{ $cfg->name ?? '' }}</div>
                                                        <span class="s2-badge-stock">Kho: {{ $cfg->sl_inventory ?? 0 }}</span>
                                                    </td>

                                                    <!-- CỘT HIỂN THỊ PHẠM VI HIỆN TẠI -->
                                                    <td class="scope-cell-item" data-id="{{ $item->id }}">
                                                        @php $hasValidRule = false; @endphp
                                                        @if(!empty($rules))
                                                            <div class="th-scope-badge-group">
                                                                @foreach($rules as $pKey => $pRuleData)
                                                                    @php
                                                                        $bSlugs = isset($pRuleData['brands']) && is_array($pRuleData['brands'])
                                                                            ? $pRuleData['brands']
                                                                            : (is_array($pRuleData) && !isset($pRuleData['config_ids']) ? $pRuleData : []);
                                                                        $cIds = isset($pRuleData['config_ids']) && is_array($pRuleData['config_ids'])
                                                                            ? $pRuleData['config_ids']
                                                                            : [];
                                                                        $parentLabel = $parentGroupNames[$pKey] ?? $pKey;
                                                                        $maxBrands = $totalBrandsCount[$pKey] ?? 0;
                                                                        $selectedCount = count($bSlugs);
                                                                        $cfgCount = count($cIds);
                                                                    @endphp

                                                                    @if($selectedCount > 0 || $cfgCount > 0)
                                                                        @php
                                                                            $hasValidRule = true;
                                                                            $fullNames = array_map(function($s) use ($brandNameMap, $pKey) {
                                                                                return $brandNameMap[$pKey][$s] ?? $s;
                                                                            }, $bSlugs);
                                                                            $cfgTooltipList = array_map(function($cid) use ($scopedConfigNames) {
                                                                                return isset($scopedConfigNames[$cid]) ? ('#' . $cid . ': ' . $scopedConfigNames[$cid]) : ('Config #' . $cid);
                                                                            }, $cIds);
                                                                        @endphp
                                                                        <div class="th-scope-line">
                                                                            @if($maxBrands > 0 && $selectedCount >= $maxBrands)
                                                                                <span class="th-scope-all-tag" title="Áp dụng cho toàn bộ {{ $selectedCount }} hãng {{ $parentLabel }}">
                                                                                    <i class="fas fa-check-circle"></i> Tất cả {{ $parentLabel }}
                                                                                </span>
                                                                            @else
                                                                                <span class="th-scope-parent-tag">{{ $parentLabel }}:</span>
                                                                                @foreach(array_slice($fullNames, 0, 3) as $bName)
                                                                                    <span class="th-scope-brand-tag">{{ $bName }}</span>
                                                                                @endforeach
                                                                                @if($selectedCount > 3)
                                                                                    <span class="th-scope-more-tag" title="{{ implode(', ', $fullNames) }}">
                                                                                        +{{ $selectedCount - 3 }} hãng
                                                                                    </span>
                                                                                @endif
                                                                            @endif

                                                                            @if($cfgCount > 0)
                                                                                <span class="th-scope-cfg-tag" title="{{ implode(' | ', $cfgTooltipList) }}">
                                                                                    <i class="fas fa-laptop"></i> +{{ $cfgCount }} SP lẻ
                                                                                </span>
                                                                            @endif
                                                                        </div>
                                                                    @endif
                                                                @endforeach
                                                            </div>
                                                        @endif

                                                        @if(!$hasValidRule)
                                                            <span class="text-muted small"><i>Chưa gán phạm vi</i></span>
                                                        @endif
                                                    </td>

                                                    <!-- CỘT GIẢM GIÁ / GIẢM % -->
                                                    <td>
                                                        <div class="th-row-discount-group">
                                                            <input type="text"
                                                                   class="th-row-discount-input row-discount-ajax"
                                                                   data-id="{{ $item->id }}"
                                                                   data-discount-type="{{ $item->discount_type }}"
                                                                   value="{{ $displayDiscountVal }}">
                                                            <span class="th-row-discount-unit {{ $isPercent ? 'is-percent' : 'is-fixed' }}"
                                                                  data-id="{{ $item->id }}"
                                                                  title="Bấm để đổi giữa % và đ">
                                                                {{ $isPercent ? '%' : 'đ' }}
                                                            </span>
                                                        </div>
                                                        <span class="th-final-price-hint final-price-item" data-id="{{ $item->id }}">
                                                            Giá sau giảm: <strong class="text-danger">{{ number_format($item->upsale_price, 0, ',', '.') }}đ</strong>
                                                        </span>
                                                    </td>

                                                    <!-- CỘT THỜI GIAN COUNTDOWN -->
                                                    <td>
                                                        <div class="th-row-countdown-group">
                                                            <input type="datetime-local"
                                                                   class="th-row-countdown-input row-countdown-ajax"
                                                                   data-id="{{ $item->id }}"
                                                                   value="{{ $formattedRowCountdown }}">
                                                            <button type="button"
                                                                    class="th-row-countdown-clear btn-clear-row-countdown"
                                                                    data-id="{{ $item->id }}"
                                                                    title="Xóa thời gian đếm ngược (Luôn hiển thị)">
                                                                &times;
                                                            </button>
                                                        </div>

                                                        <span class="th-countdown-hint countdown-hint-item {{ !$hasCountdown ? 'state-always' : ($isRowExpired ? 'state-expired' : 'state-running') }}"
                                                              data-id="{{ $item->id }}">
                                                            @if(!$hasCountdown)
                                                                <i class="fas fa-infinity"></i> Luôn hiển thị
                                                            @elseif($isRowExpired)
                                                                <i class="fas fa-exclamation-triangle"></i> Đã hết hạn KM
                                                            @else
                                                                <i class="fas fa-clock"></i> Đang chạy KM
                                                            @endif
                                                        </span>
                                                    </td>

                                                    <!-- CỘT THAO TÁC THU GỌN -->
                                                    <td class="text-center">
                                                        <div class="th-compact-actions">
                                                            <button type="button"
                                                                    class="th-icon-btn btn-item-hot-toggle {{ $item->is_hot ? 'btn-warning' : 'btn-light border' }}"
                                                                    data-id="{{ $item->id }}"
                                                                    data-status="{{ $item->is_hot ? 1 : 0 }}">
                                                                <i class="fas fa-star"></i> {{ $item->is_hot ? 'Hot' : 'Thường' }}
                                                            </button>

                                                            <button type="button"
                                                                    class="th-icon-btn btn-item-toggle {{ $item->is_active ? 'btn-success' : 'btn-secondary' }}"
                                                                    data-id="{{ $item->id }}"
                                                                    data-status="{{ $item->is_active ? 1 : 0 }}">
                                                                <i class="fas fa-power-off"></i> {{ $item->is_active ? 'Bật' : 'Tắt' }}
                                                            </button>

                                                            <button type="button"
                                                                    class="th-icon-btn btn-danger btn-delete-item"
                                                                    data-id="{{ $item->id }}">
                                                                <i class="feather icon-trash-2"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="alert alert-info mb-0">
                                    Chưa có sản phẩm Upsale nào trong nhóm <strong>{{ $groupTitle }}</strong>.
                                </div>
                            @endif

                        </div>
                    @endforeach

                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>

<script>
$(document).ready(function() {
    const brandNameMap = @json($brandNameMap);
    const totalBrandsCount = @json($totalBrandsCount);
    const parentGroupNames = @json($parentGroupNames);
    const laptopGroups = ['laptop-moi', 'laptop-cu-re-hon-toi-70', 'laptop-moi-nhap-khau'];
    let scopedConfigNames = @json($scopedConfigNames);
    let toastTimer = null;
    let ajaxBrandTimers = {};
    let pendingSelectedConfigIds = {
        'laptop-moi': [],
        'laptop-cu-re-hon-toi-70': [],
        'laptop-moi-nhap-khau': []
    };

    function showToast(msg, bgClass = "bg-success") {
        let x = document.getElementById("toast");
        if (!x) {
            x = document.createElement("div");
            x.id = "toast";
            document.body.appendChild(x);
        }
        let icon = bgClass === "bg-danger"
            ? '<i class="fas fa-trash-alt" style="font-size:16px;"></i>'
            : '<i class="fas fa-check-circle" style="font-size:16px;"></i>';

        x.innerHTML = icon + '<span>' + msg + '</span>';
        x.className = "show " + bgClass;

        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(function() {
            x.className = x.className.replace("show", "").trim();
        }, 2800);
    }

    function formatDotNumber(val) {
        let digits = String(val).replace(/\D/g, "");
        if (!digits) return "";
        return parseInt(digits, 10).toLocaleString('vi-VN');
    }

    // =========================================================================
    // 1. SELECT2 THÊM SẢN PHẨM UPSALE & SELECT2 CHỌN SP CHÍNH LẺ
    // =========================================================================
    function formatConfigResult(item) {
        if (!item.id) return item.text;
        let el = $(item.element);
        let name = el.data('name') || item.text;
        let brand = el.data('brand') || '';
        let color = el.data('color') || 'N/A';
        let price = el.data('price') || '0đ';
        let sl = parseInt(el.data('sl') || 0, 10);
        let inv = parseInt(el.data('inv') || 0, 10);

        let brandBadge = brand ? `<span class="s2-badge-brand">${brand}</span>` : '';
        let invBadge = inv === 1 ? `<span class="s2-badge-inv1">Inventory: 1</span>` : '';
        let stockClass = sl > 0 ? 's2-badge-stock' : 's2-badge-stock zero';

        return $(`
            <div class="s2-item-row">
                <div class="s2-item-name">${brandBadge}${name} <small class="text-muted">(Màu: ${color})</small></div>
                <div class="s2-item-meta">
                    <span class="s2-badge-price">${price}</span>
                    ${invBadge}
                    <span class="${stockClass}">Kho: ${sl}</span>
                </div>
            </div>
        `);
    }

    function formatConfigSelection(item) {
        if (!item.id) return item.text;
        let el = $(item.element);
        let name = el.data('name') || item.text;
        let brand = el.data('brand') || '';
        let sl = parseInt(el.data('sl') || 0, 10);
        let prefix = brand ? `[${brand}] ` : '';
        return $(`<span><strong>${prefix}</strong>${name} <strong style="color:#15803d;">[Kho: ${sl}]</strong></span>`);
    }

    $('#upsale-config-select').select2({
        placeholder: "Bấm vào đây để chọn hoặc gõ tên sản phẩm cần thêm vào Upsale...",
        allowClear: true,
        closeOnSelect: false,
        templateResult: formatConfigResult,
        templateSelection: formatConfigSelection
    });

    $('.scope-config-select').select2({
        placeholder: "Gõ tên Laptop hoặc chọn các cấu hình lẻ thuộc những hãng chưa tích ở trên...",
        allowClear: true,
        closeOnSelect: false,
        templateResult: formatConfigResult,
        templateSelection: formatConfigSelection
    });

    function loadFilteredConfigs() {
        let type = $('#filter-upsale-type').val();
        let accGroup = $('#filter-acc-group').val();
        let onlyInv = $('#filter-only-inventory').is(':checked') ? 1 : 0;

        if (type === 'phu-kien') {
            $('#filter-acc-group-wrap').show();
        } else {
            $('#filter-acc-group-wrap').hide();
            accGroup = '';
        }

        let $select = $('#upsale-config-select');
        $select.empty().trigger('change');
        $('#s2-total-loaded, .s2-total-loaded-btn').text('...');

        $.ajax({
            url: "{{ route('admin.upsale.ajaxGetConfigs') }}",
            type: "GET",
            data: { type: type, acc_group: accGroup, only_inventory: onlyInv },
            success: function(res) {
                $select.empty();
                let list = res.results || [];
                $('#s2-total-loaded, .s2-total-loaded-btn').text(list.length);

                list.forEach(function(item) {
                    let option = new Option(item.text, item.id, false, false);
                    $(option).attr({
                        'data-name': item.name,
                        'data-color': item.color,
                        'data-price': item.price,
                        'data-sl': item.sl_inventory,
                        'data-inv': item.inventory
                    });
                    $select.append(option);
                });
                $select.trigger('change');
            }
        });
    }

    loadFilteredConfigs();
    $('#filter-upsale-type, #filter-acc-group, #filter-only-inventory').on('change', loadFilteredConfigs);

    $('#btn-s2-select-all').on('click', function() {
        let allValues = [];
        $('#upsale-config-select option').each(function() { allValues.push($(this).val()); });
        $('#upsale-config-select').val(allValues).trigger('change');
    });

    $('#btn-s2-clear-all').on('click', function() {
        $('#upsale-config-select').val(null).trigger('change');
    });

    // =========================================================================
    // 2. BỘ LỌC NHANH THEO HÃNG SẢN PHẨM CHÍNH & LOẠI UPSALE TRONG MỖI TAB
    // =========================================================================
    function filterMainGroupTable(groupKey) {
        let activeBrand = $('.th-brand-pill-btn.active[data-group="' + groupKey + '"]').data('brand') || 'all';
        let activeUpCat = $('.filter-sub-upsale-cat[data-group="' + groupKey + '"]').val() || 'all';

        $('#maintab-' + groupKey + ' tbody tr.upsale-row-item').each(function() {
            let $tr = $(this);
            let rowUpCat = $tr.attr('data-upsale-cat') || '';
            let hasSpecificCfg = $tr.attr('data-has-specific-cfg') === '1';
            let rowBrands = [];
            try {
                rowBrands = JSON.parse($tr.attr('data-group-brands') || '[]');
            } catch (e) {}

            let matchBrand = false;
            if (activeBrand === 'all') {
                matchBrand = true;
            } else if (activeBrand === '__only_specific_cfg__') {
                matchBrand = hasSpecificCfg;
            } else {
                matchBrand = Array.isArray(rowBrands) && rowBrands.includes(activeBrand);
            }

            let matchUpCat = (activeUpCat === 'all') || (rowUpCat === activeUpCat);

            $tr.toggle(matchBrand && matchUpCat);
        });
    }

    $(document).on('click', '.th-brand-pill-btn', function() {
        let groupKey = $(this).data('group');
        $('.th-brand-pill-btn[data-group="' + groupKey + '"]').removeClass('active');
        $(this).addClass('active');
        filterMainGroupTable(groupKey);
    });

    $(document).on('change', '.filter-sub-upsale-cat', function() {
        let groupKey = $(this).data('group');
        let selectedVal = $(this).val();
        let $editorWrap = $('.subcat-meta-editor-' + groupKey);
        let $editorInput = $('.subcat-meta-input-' + groupKey);

        if (selectedVal && selectedVal !== 'all') {
            let $opt = $(this).find('option:selected');
            let savedTitle = $opt.attr('data-saved-title') || '';
            let cleanLabel = $opt.text().replace(/^[0-9.]+\s*/, '');
            $editorInput.attr('data-meta-key', 'upsale_tab_' + selectedVal)
                        .attr('data-meta-name', 'Tiêu đề Upsale ' + cleanLabel)
                        .attr('placeholder', 'VD: Mua kèm ' + cleanLabel + ' giảm đến 8%')
                        .val(savedTitle);
            $editorWrap.css('display', 'inline-flex');
        } else {
            $editorWrap.hide();
        }

        filterMainGroupTable(groupKey);
    });

    // =========================================================================
    // 3. LOGIC PHẠM VI 3 NHÓM LAPTOP + ẨN NÚT KHI CHỌN TẤT CẢ HÃNG
    // =========================================================================
    function loadUncheckedBrandConfigs(parentSlug, forceOpen = false) {
        if (!laptopGroups.includes(parentSlug)) return;

        let $wrap = $('#subconfig-wrap-' + parentSlug);
        let $checkedChildren = $('.scope-child-of-' + parentSlug + ':checked');
        let $uncheckedChildren = $('.scope-child-of-' + parentSlug + ':not(:checked)');

        let $btnOpen = $('#btn-open-subconfig-' + parentSlug);
        let $box = $('#subconfig-box-' + parentSlug);
        let $select = $('#scope-config-select-' + parentSlug);
        let $brandPills = $('#unchecked-brands-list-' + parentSlug);
        let $countEl = $('#subconfig-count-' + parentSlug);

        let currentSelected = $select.val() || [];
        let preservedIds = Array.from(new Set([...currentSelected, ...(pendingSelectedConfigIds[parentSlug] || [])])).map(String);

        if ($uncheckedChildren.length === 0) {
            $wrap.addClass('is-hidden');
            $btnOpen.addClass('is-hidden');
            $box.removeClass('is-open');
            $select.empty().val(null).trigger('change.select2');
            pendingSelectedConfigIds[parentSlug] = [];
            return;
        }

        $wrap.removeClass('is-hidden');

        if ($checkedChildren.length === 0 && preservedIds.length === 0 && !forceOpen && !$box.hasClass('is-open')) {
            $btnOpen.removeClass('is-hidden');
            $box.removeClass('is-open');
            return;
        }

        $btnOpen.addClass('is-hidden');
        $box.addClass('is-open');

        let uncheckedSlugs = [];
        let pillsHtml = '';
        $uncheckedChildren.each(function() {
            let bSlug = $(this).val();
            let bName = $(this).data('brand-name') || bSlug;
            uncheckedSlugs.push(bSlug);
            pillsHtml += `<span class="th-unchecked-brand-pill">${bName}</span>`;
        });

        if ($checkedChildren.length === 0) {
            $brandPills.html('<span class="th-unchecked-brand-pill">Tất cả các hãng (Chưa tích hãng nào)</span>');
        } else {
            $brandPills.html(pillsHtml);
        }

        if (ajaxBrandTimers[parentSlug]) clearTimeout(ajaxBrandTimers[parentSlug]);
        $countEl.text('...');

        ajaxBrandTimers[parentSlug] = setTimeout(function() {
            $.ajax({
                url: "{{ route('admin.upsale.ajaxGetConfigs') }}",
                type: "GET",
                data: { scope_mode: 1, laptop_group: parentSlug, unchecked_brands: uncheckedSlugs },
                success: function(res) {
                    let list = res.results || [];
                    $countEl.text(list.length);
                    $select.empty();

                    let validIdsToSelect = [];
                    list.forEach(function(item) {
                        let idStr = String(item.id);
                        let isSelected = preservedIds.includes(idStr);
                        if (isSelected) validIdsToSelect.push(idStr);
                        scopedConfigNames[item.id] = item.name;

                        let option = new Option(item.text, item.id, isSelected, isSelected);
                        $(option).attr({
                            'data-name': item.name,
                            'data-brand': item.brand_name,
                            'data-color': item.color,
                            'data-price': item.price,
                            'data-sl': item.sl_inventory,
                            'data-inv': item.inventory
                        });
                        $select.append(option);
                    });

                    pendingSelectedConfigIds[parentSlug] = validIdsToSelect;
                    $select.val(validIdsToSelect).trigger('change.select2');
                }
            });
        }, 180);
    }

    function syncParentScopeCheckbox(parentSlug, forceOpenSubconfig = false) {
        let $parentCb = $('#scope_parent_' + parentSlug);
        let $allChildren = $('.scope-child-of-' + parentSlug);
        let $checkedChildren = $('.scope-child-of-' + parentSlug + ':checked');

        $allChildren.each(function() {
            $(this).closest('.th-up-brand-label').toggleClass('is-checked', this.checked);
        });

        if ($checkedChildren.length === 0) {
            $parentCb.prop('checked', false).prop('indeterminate', false);
        } else if ($checkedChildren.length === $allChildren.length) {
            $parentCb.prop('checked', true).prop('indeterminate', false);
        } else {
            $parentCb.prop('checked', true).prop('indeterminate', true);
        }

        if (laptopGroups.includes(parentSlug)) {
            loadUncheckedBrandConfigs(parentSlug, forceOpenSubconfig);
        }
    }

    $('.scope-parent-cb').on('change', function() {
        let parentSlug = $(this).data('parent');
        let isChecked = $(this).is(':checked');
        $('.scope-child-of-' + parentSlug).prop('checked', isChecked);
        syncParentScopeCheckbox(parentSlug, false);
    });

    $('.scope-child-cb').on('change', function() {
        let parentSlug = $(this).data('parent');
        syncParentScopeCheckbox(parentSlug, false);
    });

    $('.th-btn-toggle-subconfig').on('click', function() {
        let parentSlug = $(this).data('parent');
        loadUncheckedBrandConfigs(parentSlug, true);
    });

    $('.scope-config-select').on('change', function() {
        let parentSlug = $(this).data('parent');
        pendingSelectedConfigIds[parentSlug] = ($(this).val() || []).map(String);
    });

    function clearAllRowSelections() {
        $('.row-checkbox, .check-all-tab').prop('checked', false);
        $('.th-row-selected').removeClass('th-row-selected');
        $('.scope-parent-cb, .scope-child-cb').prop('checked', false).prop('indeterminate', false);
        $('.th-up-brand-label').removeClass('is-checked');

        laptopGroups.forEach(function(pSlug) {
            pendingSelectedConfigIds[pSlug] = [];
            $('#scope-config-select-' + pSlug).empty().val(null).trigger('change.select2');
            $('#subconfig-box-' + pSlug).removeClass('is-open');
            $('#subconfig-wrap-' + pSlug).removeClass('is-hidden');
            $('#btn-open-subconfig-' + pSlug).removeClass('is-hidden');
        });

        $('.selected-count, .global-selected-count').text(0);
        $('#th-scope-panel').removeClass('is-visible');
    }

    function renderScopeBadgesHtml(rules) {
        if (!rules || Object.keys(rules).length === 0) {
            return '<span class="text-muted small"><i>Chưa gán phạm vi</i></span>';
        }
        let html = '<div class="th-scope-badge-group">';
        let hasAny = false;

        $.each(rules, function(pKey, pRuleData) {
            let bSlugs = (pRuleData && Array.isArray(pRuleData.brands))
                ? pRuleData.brands
                : (Array.isArray(pRuleData) ? pRuleData : []);
            let cIds = (pRuleData && Array.isArray(pRuleData.config_ids))
                ? pRuleData.config_ids
                : [];

            if (bSlugs.length > 0 || cIds.length > 0) {
                hasAny = true;
                let pTitle = parentGroupNames[pKey] || pKey;
                let maxBrands = parseInt(totalBrandsCount[pKey] || 0, 10);
                let selectedCount = bSlugs.length;
                let fullNames = bSlugs.map(function(slug) {
                    return (brandNameMap[pKey] && brandNameMap[pKey][slug]) ? brandNameMap[pKey][slug] : slug;
                });

                let cfgTooltips = cIds.map(function(cid) {
                    return scopedConfigNames[cid] ? ('#' + cid + ': ' + scopedConfigNames[cid]) : ('Config #' + cid);
                });

                html += `<div class="th-scope-line">`;
                if (maxBrands > 0 && selectedCount >= maxBrands) {
                    html += `<span class="th-scope-all-tag"><i class="fas fa-check-circle"></i> Tất cả ${pTitle}</span>`;
                } else {
                    html += `<span class="th-scope-parent-tag">${pTitle}:</span>`;
                    fullNames.slice(0, 3).forEach(function(bName) {
                        html += `<span class="th-scope-brand-tag">${bName}</span>`;
                    });
                    if (selectedCount > 3) {
                        html += `<span class="th-scope-more-tag" title="${fullNames.join(', ')}">+${selectedCount - 3} hãng</span>`;
                    }
                }

                if (cIds.length > 0) {
                    html += `<span class="th-scope-cfg-tag" title="${cfgTooltips.join(' | ')}"><i class="fas fa-laptop"></i> +${cIds.length} SP lẻ</span>`;
                }
                html += `</div>`;
            }
        });
        html += '</div>';

        return hasAny ? html : '<span class="text-muted small"><i>Chưa gán phạm vi</i></span>';
    }

    // Lưu Phạm vi hàng loạt (Lấy danh sách ID duy nhất dù SP xuất hiện ở nhiều bảng)
    function getUniqueCheckedIds(typeFilter = null) {
        let selector = typeFilter ? '.row-checkbox[data-type="' + typeFilter + '"]:checked' : '.row-checkbox:checked';
        let ids = [];
        $(selector).each(function() {
            let val = $(this).val();
            if (!ids.includes(val)) ids.push(val);
        });
        return ids;
    }

    $('#btn-apply-bulk-scope').on('click', function() {
        let checkedIds = getUniqueCheckedIds();
        if (checkedIds.length === 0) {
            alert('Vui lòng tích chọn ít nhất 1 sản phẩm dưới bảng để gán Phạm vi!');
            return;
        }

        let scopeRules = {};
        laptopGroups.forEach(function(parentSlug) {
            let brands = [];
            $('.scope-child-of-' + parentSlug + ':checked').each(function() {
                brands.push($(this).val());
            });
            let configIds = $('#scope-config-select-' + parentSlug).val() || [];
            if (brands.length > 0 || configIds.length > 0) {
                scopeRules[parentSlug] = { brands: brands, config_ids: configIds };
            }
        });

        let pcBrands = [];
        $('.scope-child-of-may-ban:checked').each(function() {
            pcBrands.push($(this).val());
        });
        if (pcBrands.length > 0) {
            scopeRules['may-ban'] = pcBrands;
        }

        let $btn = $(this);
        let origHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Đang lưu...');

        $.ajax({
            url: "{{ route('admin.upsale.ajaxBulkScope') }}",
            type: "POST",
            data: { _token: '{{ csrf_token() }}', ids: checkedIds, scope_rules: scopeRules },
            success: function(res) {
                $btn.prop('disabled', false).html(origHtml);
                if (res.success) {
                    if (res.config_names) Object.assign(scopedConfigNames, res.config_names);
                    let badgeHtml = renderScopeBadgesHtml(res.scope_rules);
                    checkedIds.forEach(function(id) {
                        $('.scope-cell-item[data-id="' + id + '"]').html(badgeHtml);
                        $('.upsale-row-item[data-id="' + id + '"]').attr('data-scope', JSON.stringify(res.scope_rules));
                    });
                    clearAllRowSelections();
                    showToast(res.message);
                }
            },
            error: function() {
                $btn.prop('disabled', false).html(origHtml);
                alert('Có lỗi xảy ra khi lưu phạm vi!');
            }
        });
    });

    // =========================================================================
    // 4. QUẢN LÝ CHECKBOX DÒNG & NẠP DỮ LIỆU KHI TÍCH CHỌN 1 DÒNG
    // =========================================================================
    function updateSelectedCounters(type) {
        if (type) {
            let tabCount = getUniqueCheckedIds(type).length;
            $('.selected-count[data-type="' + type + '"]').text(tabCount);
        }
        let uniqueTotalIds = getUniqueCheckedIds();
        let totalCount = uniqueTotalIds.length;
        $('.global-selected-count').text(totalCount);

        if (totalCount > 0) {
            $('#th-scope-panel').addClass('is-visible');
        } else {
            clearAllRowSelections();
            return;
        }

        if (totalCount === 1) {
            let firstRow = $('.row-checkbox:checked').first().closest('tr');
            let savedScope = {};
            try {
                savedScope = JSON.parse(firstRow.attr('data-scope') || '{}');
            } catch (e) {}

            $('.scope-child-cb').prop('checked', false);

            if (savedScope['laptop'] && !savedScope['laptop-moi']) {
                savedScope['laptop-moi'] = Array.isArray(savedScope['laptop'])
                    ? { brands: savedScope['laptop'], config_ids: [] }
                    : savedScope['laptop'];
            }

            laptopGroups.forEach(function(pKey) {
                let groupData = savedScope[pKey] || {};
                let bSlugs = Array.isArray(groupData.brands)
                    ? groupData.brands
                    : (Array.isArray(groupData) ? groupData : []);
                let cIds = Array.isArray(groupData.config_ids)
                    ? groupData.config_ids.map(String)
                    : [];

                pendingSelectedConfigIds[pKey] = cIds;
                bSlugs.forEach(function(s) {
                    $('.scope-child-of-' + pKey + '[value="' + s + '"]').prop('checked', true);
                });
                syncParentScopeCheckbox(pKey, cIds.length > 0);
            });

            let pcData = savedScope['may-ban'] || [];
            let pcSlugs = Array.isArray(pcData.brands) ? pcData.brands : (Array.isArray(pcData) ? pcData : []);
            pcSlugs.forEach(function(s) {
                $('.scope-child-of-may-ban[value="' + s + '"]').prop('checked', true);
            });
            syncParentScopeCheckbox('may-ban', false);
        }
    }

    $('.check-all-tab').on('change', function() {
        let type = $(this).data('type');
        let isChecked = $(this).prop('checked');
        // Chỉ chọn các dòng đang hiển thị (không bị ẩn bởi bộ lọc hãng)
        $('.row-checkbox[data-type="' + type + '"]').each(function() {
            if ($(this).closest('tr').is(':visible')) {
                $(this).prop('checked', isChecked).trigger('change');
            }
        });
    });

    $(document).on('change', '.row-checkbox', function() {
        let type = $(this).data('type');
        $(this).closest('tr').toggleClass('th-row-selected', this.checked);
        updateSelectedCounters(type);
    });

    // =========================================================================
    // 5. LƯU TEXT META_DATA & CẬP NHẬT COUNTDOWN (ĐỒNG BỘ MỌI BẢNG)
    // =========================================================================
    $(document).on('change', '.upsale-meta-input', function() {
        let $input   = $(this);
        let metaKey  = $input.attr('data-meta-key') || $input.data('meta-key');
        let metaName = $input.attr('data-meta-name') || $input.data('meta-name');
        let val      = $input.val().trim();
        if (!metaKey) return;

        $.ajax({
            url: "{{ route('admin.upsale.ajaxUpdateItemField') }}",
            type: "POST",
            data: { _token: '{{ csrf_token() }}', field: 'upsale_meta_text', meta_key: metaKey, meta_name: metaName, value: val },
            success: function(res) {
                if (res.status === 'success') {
                    showToast(res.message);
                    if (metaKey.indexOf('upsale_tab_') === 0) {
                        let catKey = metaKey.replace('upsale_tab_', '');
                        $('.filter-sub-upsale-cat option[value="' + catKey + '"]').attr('data-saved-title', val);
                    }
                }
            }
        });
    });

    function updateRowCountdownUI(itemId, countdownVal, hasCountdown, isExpired) {
        let $rows   = $('.upsale-row-item[data-id="' + itemId + '"]');
        let $inputs = $('.row-countdown-ajax[data-id="' + itemId + '"]');
        let $hints  = $('.countdown-hint-item[data-id="' + itemId + '"]');

        $inputs.val(countdownVal || '');

        if (!hasCountdown) {
            $rows.removeClass('is-expired-row');
            $hints.removeClass('state-running state-expired').addClass('state-always')
                  .html('<i class="fas fa-infinity"></i> Luôn hiển thị');
        } else if (isExpired) {
            $rows.addClass('is-expired-row');
            $hints.removeClass('state-always state-running').addClass('state-expired')
                  .html('<i class="fas fa-exclamation-triangle"></i> Đã hết hạn KM');
        } else {
            $rows.removeClass('is-expired-row');
            $hints.removeClass('state-always state-expired').addClass('state-running')
                  .html('<i class="fas fa-clock"></i> Đang chạy KM');
        }
    }

    function saveRowCountdown(id, val) {
        $.ajax({
            url: "{{ route('admin.upsale.ajaxUpdateItemField') }}",
            type: "POST",
            data: { _token: '{{ csrf_token() }}', id: id, field: 'countdown_at', value: val },
            success: function(res) {
                if (res.status === 'success') {
                    updateRowCountdownUI(id, res.countdown_val, res.has_countdown, res.is_expired);
                    showToast(res.message);
                }
            }
        });
    }

    $(document).on('change', '.row-countdown-ajax', function() {
        saveRowCountdown($(this).data('id'), $(this).val());
    });

    $(document).on('click', '.btn-clear-row-countdown', function() {
        let id = $(this).data('id');
        saveRowCountdown(id, '');
    });

    function applyBulkCountdown(type, countdownVal) {
        let checkedIds = getUniqueCheckedIds(type);
        if (checkedIds.length === 0) {
            alert('Vui lòng tích chọn ít nhất 1 sản phẩm trong bảng này để áp dụng Countdown!');
            return;
        }

        $.ajax({
            url: "{{ route('admin.upsale.ajaxBulkDiscount') }}",
            type: "POST",
            data: { _token: '{{ csrf_token() }}', bulk_mode: 'countdown', ids: checkedIds, countdown_at: countdownVal },
            success: function(res) {
                if (res.success && Array.isArray(res.ids)) {
                    res.ids.forEach(function(itemId) {
                        updateRowCountdownUI(itemId, res.countdown_val, res.has_countdown, res.is_expired);
                    });
                    $('.input-bulk-countdown[data-type="' + type + '"]').val('');
                    clearAllRowSelections();
                    showToast(res.message);
                }
            }
        });
    }

    $('.btn-apply-bulk-countdown').on('click', function(e) {
        e.preventDefault();
        let type = $(this).data('type');
        let val = $('.input-bulk-countdown[data-type="' + type + '"]').val().trim();
        if (!val) {
            alert('Vui lòng chọn ngày giờ trong ô "Countdown hàng loạt" trước khi bấm Áp dụng!');
            return;
        }
        applyBulkCountdown(type, val);
    });

    $('.btn-clear-bulk-countdown').on('click', function(e) {
        e.preventDefault();
        applyBulkCountdown($(this).data('type'), '');
    });

    // =========================================================================
    // 6. GIẢM GIÁ / GIẢM % (ĐỒNG BỘ TRÊN MỌI BẢNG TRONG INDEX 2)
    // =========================================================================
    $(document).on('input', '.format-price', function() {
        $(this).val(formatDotNumber($(this).val()));
    });

    $('.input-bulk-percent').on('input', function() {
        let type = $(this).data('type');
        if ($(this).val() !== '') $('.input-bulk-fixed[data-type="' + type + '"]').val('');
    });

    $('.input-bulk-fixed').on('input', function() {
        let type = $(this).data('type');
        if ($(this).val() !== '') $('.input-bulk-percent[data-type="' + type + '"]').val('');
    });

    $('.btn-apply-bulk').on('click', function(e) {
        e.preventDefault();
        let btn = $(this);
        let type = btn.data('type');
        let checkedIds = getUniqueCheckedIds(type);

        if (checkedIds.length === 0) {
            alert('Vui lòng tích chọn ít nhất 1 sản phẩm trong bảng này!');
            return;
        }

        let percentVal = $('.input-bulk-percent[data-type="' + type + '"]').val().trim();
        let fixedValRaw = $('.input-bulk-fixed[data-type="' + type + '"]').val().replace(/\D/g, "").trim();

        let discountType = '';
        let discountValue = 0;

        if (percentVal !== '') {
            discountType = 'percent';
            discountValue = parseFloat(percentVal);
        } else if (fixedValRaw !== '') {
            discountType = 'fixed';
            discountValue = parseFloat(fixedValRaw);
        } else {
            alert('Vui lòng nhập số vào ô "Giảm %" hoặc "Giảm tiền"!');
            return;
        }

        let origHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Đang lưu...');

        $.ajax({
            url: "{{ route('admin.upsale.ajaxBulkDiscount') }}",
            type: "POST",
            data: { _token: '{{ csrf_token() }}', ids: checkedIds, discount_type: discountType, discount_value: discountValue },
            success: function(res) {
                btn.prop('disabled', false).html(origHtml);
                if (res.success && res.updated_items) {
                    $.each(res.updated_items, function(itemId, data) {
                        $('.row-discount-ajax[data-id="' + itemId + '"]')
                            .val(data.discount_value_fmt)
                            .attr('data-discount-type', data.discount_type);
                        $('.th-row-discount-unit[data-id="' + itemId + '"]')
                            .text(data.discount_type === 'percent' ? '%' : 'đ')
                            .removeClass('is-percent is-fixed')
                            .addClass(data.discount_type === 'percent' ? 'is-percent' : 'is-fixed');
                        $('.final-price-item[data-id="' + itemId + '"]')
                            .html('Giá sau giảm: <strong class="text-danger">' + data.upsale_price_fmt + '</strong>');
                    });
                    $('.input-bulk-percent[data-type="' + type + '"], .input-bulk-fixed[data-type="' + type + '"]').val('');
                    clearAllRowSelections();
                    showToast(res.message);
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origHtml);
                alert('Có lỗi xảy ra!');
            }
        });
    });

    $(document).on('input', '.row-discount-ajax', function() {
        if ($(this).attr('data-discount-type') === 'fixed') {
            $(this).val(formatDotNumber($(this).val()));
        }
    });

    function saveRowDiscount($inputEl) {
        let id = $inputEl.data('id');
        let dType = $inputEl.attr('data-discount-type');
        let rawVal = $inputEl.val();
        let cleanVal = dType === 'percent' ? parseFloat(rawVal) || 0 : parseFloat(String(rawVal).replace(/\D/g, "")) || 0;

        $.ajax({
            url: "{{ route('admin.upsale.ajaxUpdateItemField') }}",
            type: "POST",
            data: { _token: '{{ csrf_token() }}', id: id, field: 'discount_update', discount_type: dType, value: cleanVal },
            success: function(res) {
                if (res.status === 'success') {
                    $('.row-discount-ajax[data-id="' + id + '"]')
                        .val(res.discount_value_fmt)
                        .attr('data-discount-type', res.discount_type);
                    $('.th-row-discount-unit[data-id="' + id + '"]')
                        .text(res.discount_type === 'percent' ? '%' : 'đ')
                        .removeClass('is-percent is-fixed')
                        .addClass(res.discount_type === 'percent' ? 'is-percent' : 'is-fixed');
                    $('.final-price-item[data-id="' + id + '"]')
                        .html('Giá sau giảm: <strong class="text-danger">' + res.upsale_price_fmt + '</strong>');
                    showToast("Đã cập nhật mức giảm!");
                }
            }
        });
    }

    $(document).on('change', '.row-discount-ajax', function() {
        saveRowDiscount($(this));
    });

    $(document).on('click', '.th-row-discount-unit', function() {
        let $input = $(this).siblings('.row-discount-ajax');
        let currentType = $input.attr('data-discount-type');
        let nextType = currentType === 'percent' ? 'fixed' : 'percent';
        $input.attr('data-discount-type', nextType).val(0);
        saveRowDiscount($input);
    });

    // =========================================================================
    // 7. KÉO THẢ VỊ TRÍ, GỠ SP KHỎI MÁY CHÍNH LẺ, BẬT/TẮT, HOT, XÓA REALTIME
    // =========================================================================
    $('.sortable-list').each(function() {
        var el = this;
        Sortable.create(el, {
            filter: 'input, button, a',
            preventOnFilter: false,
            animation: 150,
            onUpdate: function () {
                let type = $(el).data('type');
                $('.btn-save-position[data-type="' + type + '"]')
                    .removeClass('is-saved')
                    .addClass('is-dirty')
                    .html('<i class="fas fa-exclamation-triangle"></i> Cần Lưu Vị Trí!');
            }
        });
    });

    $('.btn-save-position').click(function(e) {
        e.preventDefault();
        let btn = $(this);
        let type = btn.data('type');
        let label = btn.data('label');
        let sortedIds = [];
        $('.sortable-list[data-type="' + type + '"] tr').each(function() {
            sortedIds.push($(this).data('id'));
        });

        btn.html('<i class="fas fa-spinner fa-spin"></i> Đang lưu...');
        $.ajax({
            url: "{{ route('admin.upsale.updatePositions') }}",
            type: "POST",
            data: { _token: '{{ csrf_token() }}', ids: sortedIds },
            success: function(res) {
                if (res.success) {
                    btn.removeClass('is-dirty').addClass('is-saved').html('<i class="fas fa-check"></i> Đã Lưu');
                    showToast("Đã cập nhật vị trí!");
                    setTimeout(() => {
                        btn.removeClass('is-saved').html('<i class="fas fa-save"></i> Lưu vị trí (' + label + ')');
                    }, 2000);
                }
            }
        });
    });

    // Gỡ nhanh 1 SP Upsale khỏi 1 SP Chính lẻ (config_id)
    $(document).on('click', '.btn-detach-main-cfg', function() {
        let btn = $(this);
        let id = btn.data('id');
        let mainCfgId = btn.data('main-cfg');
        if (!confirm('Gỡ sản phẩm mua kèm này khỏi máy chính #' + mainCfgId + '?')) return;

        $.ajax({
            url: "{{ route('admin.upsale.ajaxUpdateItemField') }}",
            type: "POST",
            data: { _token: '{{ csrf_token() }}', id: id, field: 'detach_main_config', value: mainCfgId },
            success: function(res) {
                if (res.status === 'success') {
                    btn.closest('tr').fadeOut(200, function() { $(this).remove(); });
                    let badgeHtml = renderScopeBadgesHtml(res.scope_rules);
                    $('.scope-cell-item[data-id="' + id + '"]').html(badgeHtml);
                    $('.upsale-row-item[data-id="' + id + '"]').attr('data-scope', JSON.stringify(res.scope_rules));
                    showToast(res.message);
                }
            }
        });
    });

    $(document).on('click', '.btn-item-toggle', function() {
        let btn = $(this);
        let id = btn.data('id');
        let newStatus = btn.data('status') == 1 ? 0 : 1;

        $.ajax({
            url: "{{ route('admin.upsale.ajaxUpdateItemField') }}",
            type: "POST",
            data: { _token: '{{ csrf_token() }}', id: id, field: 'is_active', value: newStatus },
            success: function() {
                $('.btn-item-toggle[data-id="' + id + '"]')
                    .data('status', newStatus)
                    .toggleClass('btn-success', newStatus == 1)
                    .toggleClass('btn-secondary', newStatus == 0)
                    .html('<i class="fas fa-power-off"></i> ' + (newStatus == 1 ? 'Bật' : 'Tắt'));
                showToast("Đã cập nhật trạng thái!");
            }
        });
    });

    $(document).on('click', '.btn-item-hot-toggle', function() {
        let btn = $(this);
        let id = btn.data('id');
        let newStatus = btn.data('status') == 1 ? 0 : 1;

        $.ajax({
            url: "{{ route('admin.upsale.ajaxUpdateItemField') }}",
            type: "POST",
            data: { _token: '{{ csrf_token() }}', id: id, field: 'is_hot', value: newStatus },
            success: function() {
                $('.btn-item-hot-toggle[data-id="' + id + '"]')
                    .data('status', newStatus)
                    .toggleClass('btn-warning', newStatus == 1)
                    .toggleClass('btn-light border', newStatus == 0)
                    .html('<i class="fas fa-star"></i> ' + (newStatus == 1 ? 'Hot' : 'Thường'));
                showToast("Đã cập nhật độ nổi bật!");
            }
        });
    });

    $(document).on('click', '.btn-delete-item', function() {
        if (!confirm('Xóa hoàn toàn sản phẩm này khỏi danh sách Upsale?')) return;
        let id = $(this).data('id');

        $.ajax({
            url: "/admin/upsale/delete/" + id,
            type: "POST",
            data: { _token: '{{ csrf_token() }}', _method: 'DELETE' },
            success: function(res) {
                if (res.success) {
                    $('.upsale-row-item[data-id="' + id + '"]').fadeOut(200, function() {
                        $(this).remove();
                        updateSelectedCounters();
                    });
                    showToast(res.message, "bg-danger");
                }
            }
        });
    });

    $(document).on('click', '#btn-toggle-global-upsale', function() {
        let btn = $(this);
        let curEnabled = parseInt(btn.attr('data-enabled'), 10) === 1;
        let nextEnabled = curEnabled ? 0 : 1;
        let msg = nextEnabled === 0
            ? 'ẨN toàn bộ khối Upsale (Mua kèm) trên tất cả sản phẩm ngoài Website?'
            : 'BẬT HIỂN THỊ lại khối Upsale trên Website?';
        if (!confirm(msg)) return;

        let origHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Đang xử lý...');

        $.ajax({
            url: "{{ route('admin.upsale.ajaxToggleGlobal') }}",
            type: "POST",
            data: { _token: '{{ csrf_token() }}', enabled: nextEnabled },
            success: function(res) {
                btn.prop('disabled', false);
                if (res.success) {
                    let isOn = !!res.enabled;
                    btn.attr('data-enabled', isOn ? 1 : 0);
                    if (isOn) {
                        btn.addClass('th-up-btn-red').attr('style', '').html('<i class="fas fa-eye-slash"></i> Ẩn toàn bộ Upsale');
                        $('#upsale-global-status-badge').removeClass('badge-danger').addClass('badge-success').html('<i class="fas fa-eye mr-1"></i> Đang HIỂN THỊ toàn trang');
                    } else {
                        btn.removeClass('th-up-btn-red').attr('style', 'background: #16a34a !important; color: #fff !important;').html('<i class="fas fa-eye"></i> Bật lại Upsale toàn trang');
                        $('#upsale-global-status-badge').removeClass('badge-success').addClass('badge-danger').html('<i class="fas fa-eye-slash mr-1"></i> Đang ẨN toàn bộ Upsale');
                    }
                    showToast(res.message, isOn ? 'bg-success' : 'bg-danger');
                } else {
                    btn.html(origHtml);
                    alert(res.message || 'Không thể cập nhật trạng thái!');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origHtml);
                alert('Có lỗi kết nối máy chủ!');
            }
        });
    });

    $(document).on('click', '.btn-delete-upsale-category', function() {
        let btn = $(this);
        let mode = btn.data('mode') || 'main_scope';
        let groupKey = btn.data('group-key');
        let label = btn.data('label') || groupKey;
        let $subSelect = $('.filter-sub-upsale-cat[data-group="' + groupKey + '"]');
        let subCat = $subSelect.length ? ($subSelect.val() || 'all') : 'all';
        let subLabel = (subCat && subCat !== 'all') ? $subSelect.find('option:selected').text().trim() : '';

        let targetDesc = subLabel
            ? ('tất cả SP Upsale loại "' + subLabel + '" trong "' + label + '"')
            : ('TOÀN BỘ sản phẩm Upsale trong "' + label + '"');
        if (!confirm('Bạn có chắc muốn XÓA ' + targetDesc + ' khỏi danh sách Upsale?')) {
            return;
        }

        let origHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Đang xóa...');

        $.ajax({
            url: "{{ route('admin.upsale.deleteCategory') }}",
            type: "POST",
            data: { _token: '{{ csrf_token() }}', mode: mode, group_key: groupKey, sub_cat: subCat },
            success: function(res) {
                btn.prop('disabled', false).html(origHtml);
                if (res.success && Array.isArray(res.deleted_ids)) {
                    res.deleted_ids.forEach(function(delId) {
                        $('.upsale-row-item[data-id="' + delId + '"]').remove();
                    });
                    ['sp-chinh-le', 'laptop-moi', 'laptop-cu-re-hon-toi-70', 'laptop-moi-nhap-khau', 'may-ban', 'unassigned'].forEach(function(tk) {
                        let cnt = $('#maintab-' + tk + ' .upsale-row-item').length;
                        if (tk === 'sp-chinh-le') {
                            cnt = $('#maintab-sp-chinh-le .th-main-product-block').length;
                        }
                        $('#maintab-' + tk + '-link .th-up-badge-count').text(cnt);
                    });
                    if (typeof updateSelectedCounters === 'function') {
                        updateSelectedCounters();
                    }
                    showToast(res.message, 'bg-danger');
                } else {
                    alert(res.message || 'Không thể xóa danh mục!');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(origHtml);
                alert((xhr.responseJSON && xhr.responseJSON.message) || 'Có lỗi xảy ra khi xóa danh mục!');
            }
        });
    });
});
</script>
@endsection