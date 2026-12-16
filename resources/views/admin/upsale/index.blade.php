@extends('templates.admin.master')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
    /* ==========================================================
       CSS ĐỘC LẬP (th-up-*) CHỐNG GHI ĐÈ TỪ ADMIN TEMPLATE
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

    /* BƯỚC 1: Bộ lọc nguồn sản phẩm */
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
        letter-spacing: 0.3px !important;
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
    .th-up-select-native:focus {
        border-color: #0284c7 !important;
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

    /* BƯỚC 2: KHUNG CHỌN SẢN PHẨM NỔI BẬT (SELECT2) */
    .th-up-picker-box {
        background: #f0f9ff !important;
        border: 2px solid #0284c7 !important;
        border-radius: 10px !important;
        padding: 16px 18px !important;
        margin-bottom: 16px !important;
        box-shadow: 0 4px 15px rgba(2, 132, 199, 0.08) !important;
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
        font-weight: 500 !important;
    }

    .th-up-picker-box .select2-container--default .select2-selection--multiple {
        background-color: #ffffff !important;
        border: 2px solid #38bdf8 !important;
        border-radius: 8px !important;
        min-height: 50px !important;
        padding: 6px 12px 6px 38px !important;
        position: relative !important;
        box-shadow: inset 0 1px 3px rgba(0,0,0,0.05) !important;
        transition: all 0.2s ease !important;
    }
    .th-up-picker-box .select2-container--default.select2-container--focus .select2-selection--multiple {
        border-color: #0284c7 !important;
        box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.15) !important;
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
        pointer-events: none !important;
    }
    .th-up-picker-box .select2-search__field {
        font-size: 14.5px !important;
        font-weight: 600 !important;
        color: #0f172a !important;
        margin-top: 5px !important;
    }
    .th-up-picker-box .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #e0f2fe !important;
        border: 1px solid #7dd3fc !important;
        color: #0369a1 !important;
        border-radius: 6px !important;
        padding: 4px 10px !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        margin-top: 4px !important;
    }
    .th-up-picker-box .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: #dc2626 !important;
        font-weight: 700 !important;
        margin-right: 6px !important;
    }

    /* Custom màu sắc nổi bật Tồn kho trong Select2 */
    .s2-item-row {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 10px !important;
        padding: 4px 2px !important;
        font-size: 13.5px !important;
    }
    .s2-item-name {
        font-weight: 600 !important;
        color: #1e293b !important;
    }
    .s2-item-meta {
        display: inline-flex !important;
        align-items: center !important;
        gap: 8px !important;
        white-space: nowrap !important;
    }
    .s2-badge-brand {
        background: #ede9fe !important;
        color: #6d28d9 !important;
        border: 1px solid #c4b5fd !important;
        font-weight: 700 !important;
        padding: 1px 6px !important;
        border-radius: 4px !important;
        font-size: 11px !important;
        margin-right: 4px !important;
    }
    .s2-badge-price {
        color: #0284c7 !important;
        font-weight: 700 !important;
    }
    .s2-badge-stock {
        background: #16a34a !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        padding: 2px 8px !important;
        border-radius: 4px !important;
        font-size: 12px !important;
    }
    .s2-badge-stock.zero {
        background: #64748b !important;
    }
    .s2-badge-inv1 {
        background: #dc2626 !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        padding: 2px 6px !important;
        border-radius: 4px !important;
        font-size: 11px !important;
    }

    /* KHỐI PHẠM VI ÁP DỤNG 3 CẤP (LOẠI CHA -> HÃNG CON -> CONFIG_ID LẺ) */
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
        animation: thSlideDown 0.2s ease-out !important;
    }
    @keyframes thSlideDown {
        from { opacity: 0; transform: translateY(-6px); }
        to { opacity: 1; transform: translateY(0); }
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
    .th-up-scope-title {
        font-size: 14px !important;
        font-weight: 700 !important;
        color: #92400e !important;
    }
    .th-up-scope-group {
        display: flex !important;
        align-items: flex-start !important;
        gap: 14px !important;
        padding: 12px 0 !important;
        border-bottom: 1px solid rgba(251, 191, 36, 0.35) !important;
    }
    .th-up-scope-group:last-child {
        border-bottom: none !important;
        padding-bottom: 2px !important;
    }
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
    .th-up-scope-right-col {
        flex: 1 !important;
        min-width: 0 !important;
    }
    .th-up-scope-children {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 8px 10px !important;
    }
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
        transition: all 0.15s ease !important;
    }
    .th-up-brand-label:hover {
        border-color: #0284c7 !important;
    }
    .th-up-brand-label.is-checked {
        background: #0284c7 !important;
        border-color: #0284c7 !important;
        color: #ffffff !important;
    }

    /* KHUNG CẤP CON THỨ 3: CHỌN SẢN PHẨM LẺ (CONFIG_ID) CỦA HÃNG CHƯA TÍCH */
    .th-scope-subconfig-wrap {
        margin-top: 10px !important;
    }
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
        transition: all 0.15s ease !important;
    }
    .th-btn-toggle-subconfig:hover {
        background: #ede9fe !important;
        border-color: #7c3aed !important;
    }
    .th-btn-toggle-subconfig.is-hidden,
    .th-scope-subconfig-wrap.is-hidden {
        display: none !important;
    }
    .th-scope-subconfig-box {
        display: none;
        margin-top: 8px !important;
        padding: 10px 14px !important;
        background: #ffffff !important;
        border: 1.5px dashed #8b5cf6 !important;
        border-radius: 8px !important;
        box-shadow: 0 2px 8px rgba(139, 92, 246, 0.06) !important;
    }
    .th-scope-subconfig-box.is-open {
        display: block !important;
    }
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
    .th-scope-subconfig-box .select2-container--default .select2-selection--multiple {
        border: 1.5px solid #c4b5fd !important;
        border-radius: 6px !important;
        min-height: 38px !important;
        padding: 2px 8px !important;
        background: #faf5ff !important;
    }
    .th-scope-subconfig-box .select2-container--default.select2-container--focus .select2-selection--multiple {
        border-color: #7c3aed !important;
        background: #ffffff !important;
    }
    .th-scope-subconfig-box .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background: #ede9fe !important;
        border: 1px solid #c4b5fd !important;
        color: #5b21b6 !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        border-radius: 5px !important;
        padding: 2px 8px !important;
    }

    /* Tabs */
    .th-up-tabs {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 6px !important;
        border-bottom: 2px solid #e2e8f0 !important;
        margin-bottom: 16px !important;
        padding-left: 0 !important;
        list-style: none !important;
    }
    .th-up-tabs .nav-link {
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        padding: 9px 14px !important;
        font-size: 13.5px !important;
        font-weight: 600 !important;
        color: #475569 !important;
        border-radius: 6px 6px 0 0 !important;
        border: 1px solid transparent !important;
        text-decoration: none !important;
    }
    .th-up-tabs .nav-link.active {
        color: #0284c7 !important;
        background: #ffffff !important;
        border-color: #e2e8f0 #e2e8f0 #ffffff !important;
        border-bottom: 2px solid #0284c7 !important;
    }
    .th-up-badge-count {
        background: #0284c7 !important;
        color: #fff !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        padding: 1px 7px !important;
        border-radius: 99px !important;
    }

    /* ==========================================================
       TOOLBAR 2 HÀNG TRONG TỪNG TAB (TEXT + COUNTDOWN HÀNG LOẠT & GIẢM GIÁ HÀNG LOẠT)
       ========================================================== */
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
    .th-up-field-group {
        display: inline-flex !important;
        align-items: center !important;
        gap: 8px !important;
        margin: 0 !important;
    }
    .th-up-field-label {
        font-size: 13.5px !important;
        font-weight: 700 !important;
        color: #dc2626 !important;
        margin: 0 !important;
        white-space: nowrap !important;
    }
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
        cursor: pointer !important;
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
        box-shadow: none !important;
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
        transition: all 0.15s ease !important;
    }
    .th-up-btn-red { background: #dc2626 !important; color: #ffffff !important; }
    .th-up-btn-red:hover { background: #b91c1c !important; }
    .th-up-btn-purple { background: #7c3aed !important; color: #ffffff !important; }
    .th-up-btn-purple:hover { background: #6d28d9 !important; }
    .th-up-btn-amber { background: #d97706 !important; color: #ffffff !important; }
    .th-up-btn-amber:hover { background: #b45309 !important; }
    .th-up-btn-blue { background: #0284c7 !important; color: #ffffff !important; }
    .th-up-btn-blue:hover { background: #0369a1 !important; }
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
        transition: background-color 0.15s ease !important;
    }
    .th-up-table tbody tr.th-row-selected {
        background-color: #f0f9ff !important;
    }
    .th-up-table tbody td {
        padding: 10px 12px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
    }

    /* ==========================================================
       DÒNG SẢN PHẨM ĐÃ HẾT HẠN COUNTDOWN (VIỀN ĐỎ & NỀN ĐỎ NHẸ)
       ========================================================== */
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

    /* Ô nhập Countdown trên từng dòng sản phẩm */
    .th-row-countdown-group {
        display: inline-flex !important;
        align-items: stretch !important;
        height: 34px !important;
        border: 1.5px solid #94a3b8 !important;
        border-radius: 6px !important;
        overflow: hidden !important;
        background: #ffffff !important;
    }
    .th-row-countdown-group:focus-within {
        border-color: #7c3aed !important;
        box-shadow: 0 0 0 2px rgba(124, 58, 237, 0.15) !important;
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
        transition: all 0.15s ease !important;
    }
    .th-row-countdown-clear:hover {
        background: #fee2e2 !important;
        color: #dc2626 !important;
    }
    .th-countdown-hint {
        display: block !important;
        font-size: 11px !important;
        font-weight: 600 !important;
        margin-top: 3px !important;
    }
    .th-countdown-hint.state-always {
        color: #64748b !important;
    }
    .th-countdown-hint.state-running {
        color: #15803d !important;
    }
    .th-countdown-hint.state-expired {
        color: #dc2626 !important;
        font-weight: 700 !important;
    }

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
    .th-row-discount-group:focus-within {
        border-color: #0284c7 !important;
        box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.15) !important;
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
        user-select: none !important;
    }
    .th-row-discount-unit.is-percent { background: #fef3c7 !important; color: #b45309 !important; }
    .th-row-discount-unit.is-fixed { background: #e0f2fe !important; color: #0369a1 !important; }
    .th-final-price-hint {
        display: block !important;
        font-size: 11.5px !important;
        color: #64748b !important;
        margin-top: 3px !important;
    }

    /* HIỂN THỊ PHẠM VI THÔNG MINH TRONG BẢNG */
    .th-scope-badge-group {
        display: flex !important;
        flex-direction: column !important;
        gap: 5px !important;
    }
    .th-scope-line {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 4px !important;
    }
    .th-scope-parent-tag {
        font-size: 11px !important;
        font-weight: 700 !important;
        padding: 2px 7px !important;
        border-radius: 4px !important;
        background: #334155 !important;
        color: #ffffff !important;
    }
    .th-scope-all-tag {
        display: inline-flex !important;
        align-items: center !important;
        gap: 4px !important;
        font-size: 11.5px !important;
        font-weight: 700 !important;
        padding: 2px 9px !important;
        border-radius: 99px !important;
        background: #dcfce7 !important;
        color: #15803d !important;
        border: 1px solid #86efac !important;
    }
    .th-scope-brand-tag {
        font-size: 11px !important;
        font-weight: 600 !important;
        padding: 2px 7px !important;
        border-radius: 4px !important;
        background: #f1f5f9 !important;
        color: #0f172a !important;
        border: 1px solid #cbd5e1 !important;
    }
    .th-scope-more-tag {
        font-size: 11px !important;
        font-weight: 700 !important;
        padding: 2px 7px !important;
        border-radius: 4px !important;
        background: #e0f2fe !important;
        color: #0369a1 !important;
        border: 1px solid #7dd3fc !important;
        cursor: help !important;
    }
    .th-scope-cfg-tag {
        font-size: 11px !important;
        font-weight: 700 !important;
        padding: 2px 7px !important;
        border-radius: 4px !important;
        background: #ede9fe !important;
        color: #6d28d9 !important;
        border: 1px solid #c4b5fd !important;
        cursor: help !important;
    }

    /* Nhóm nút hành động thu gọn */
    .th-compact-actions {
        display: inline-flex !important;
        align-items: center !important;
        gap: 5px !important;
    }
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
    .th-checkbox {
        width: 17px !important;
        height: 17px !important;
        cursor: pointer !important;
        accent-color: #dc2626 !important;
        margin: 0 !important;
    }

    /* TOAST THÔNG BÁO NỔI */
    #toast {
        position: fixed !important;
        top: 24px !important;
        right: 24px !important;
        left: auto !important;
        bottom: auto !important;
        min-width: 280px !important;
        max-width: 400px !important;
        margin: 0 !important;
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
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
        pointer-events: none !important;
    }
    #toast.show { opacity: 1 !important; visibility: visible !important; transform: translateY(0) !important; }
    #toast.bg-danger { background: #ef4444 !important; }
    #toast.bg-success { background: #10b981 !important; }
    /* ==========================================================
       CSS MỞ RỘNG / THU GỌN TRONG Ô PHẠM VI HIỆN TẠI
       ========================================================== */
    .th-scope-more-tag,
    .th-scope-cfg-tag {
        cursor: pointer !important;
        user-select: none !important;
        transition: all 0.15s ease !important;
    }
    .th-scope-more-tag:hover {
        background: #bae6fd !important;
        color: #0c4a6e !important;
    }
    .th-scope-cfg-tag:hover {
        background: #ddd6fe !important;
        color: #4c1d95 !important;
    }

    /* Các hãng ẩn (chỉ hiện khi mở rộng) */
    .th-scope-brand-tag.is-extra-brand {
        display: none !important;
    }
    .th-scope-badge-group.is-expanded .th-scope-brand-tag.is-extra-brand {
        display: inline-block !important;
        background: #e0f2fe !important;
        border-color: #7dd3fc !important;
        color: #0369a1 !important;
    }
    /* Ẩn nhãn "+X hãng" khi đã mở rộng toàn bộ hãng */
    .th-scope-badge-group.is-expanded .th-scope-more-tag {
        display: none !important;
    }

    /* Danh sách tên cấu hình SP lẻ khi mở rộng */
    .th-scope-cfg-detail-list {
        display: none !important;
        width: 100% !important;
        margin-top: 4px !important;
        padding: 6px 8px !important;
        background: #faf5ff !important;
        border: 1px dashed #c4b5fd !important;
        border-radius: 6px !important;
    }
    .th-scope-badge-group.is-expanded .th-scope-cfg-detail-list {
        display: block !important;
    }
    .th-scope-cfg-item {
        font-size: 11.5px !important;
        color: #4c1d95 !important;
        line-height: 1.4 !important;
        padding: 2px 0 !important;
        border-bottom: 1px dashed #ede9fe !important;
    }
    .th-scope-cfg-item:last-child {
        border-bottom: none !important;
    }

    /* Nút Mở rộng / Thu gọn ở đáy mỗi ô */
    .th-btn-toggle-scope-cell {
        display: inline-flex !important;
        align-items: center !important;
        gap: 4px !important;
        width: fit-content !important;
        margin-top: 3px !important;
        padding: 2px 8px !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        color: #0284c7 !important;
        background: #f0f9ff !important;
        border: 1px solid #bae6fd !important;
        border-radius: 4px !important;
        cursor: pointer !important;
        transition: all 0.15s ease !important;
    }
    .th-btn-toggle-scope-cell:hover {
        background: #e0f2fe !important;
        border-color: #0284c7 !important;
    }
    .th-scope-badge-group.is-expanded .th-btn-toggle-scope-cell {
        color: #dc2626 !important;
        background: #fef2f2 !important;
        border-color: #fecaca !important;
    }
</style>

<div class="pcoded-main-container">
    <div class="pcoded-content">

        <!-- 1. KHỐI LỌC & THÊM SẢN PHẨM VÀO UPSALE -->
        <div class="th-up-card">
            <div class="th-up-card-header">
                <h5>1. Tìm & Thêm cấu hình sản phẩm vào danh sách Upsale</h5>
            </div>
            <div class="th-up-card-body">
                @include('errors.msg')
                @include('errors.toast')

                <form action="{{ route('admin.upsale.addProducts') }}" method="POST">
                    @csrf

                    <!-- BƯỚC 1: Lọc loại sản phẩm & Tồn kho -->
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

                    <!-- BƯỚC 2: KHUNG CHỌN SẢN PHẨM ĐƯỢC LÀM NỔI BẬT -->
                    <div class="th-up-picker-box">
                        <div class="th-up-picker-header">
                            <div>
                                <div class="th-up-picker-title">
                                    <span class="th-up-step-badge" style="background: #0284c7 !important;"><i class="fas fa-hand-pointer"></i> Bước 2: Chọn sản phẩm</span>
                                    <span>Bấm vào ô bên dưới để tìm & chọn cấu hình sản phẩm cần đưa vào Upsale</span>
                                </div>
                                <div class="th-up-picker-sub mt-1">
                                    Đang tìm thấy <strong class="text-danger" id="s2-total-loaded">0</strong> cấu hình phù hợp bộ lọc trên. Bạn có thể gõ tên máy để tìm hoặc bấm <b>"Chọn tất cả"</b>.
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

        <!-- 2. KHỐI QUẢN LÝ DANH SÁCH, PHẠM VI (3 NHÓM LAPTOP + MÁY BÀN), COUNTDOWN & GIẢM GIÁ -->
        @php
            $upsaleGlobalEnabled = $upsaleGlobalEnabled ?? \App\Model\Upsale::isGlobalEnabled();
        @endphp
        <div class="th-up-card">
            <div class="th-up-card-header">
                <h5>2. Thiết lập Phạm vi hiển thị, Mức giảm giá, Countdown & Sắp xếp vị trí</h5>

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
                @php
                    $tabLabels = \App\Model\Upsale::getAllTabLabels();
                    $scopedConfigNames = $scopedConfigNames ?? [];
                    $upsaleMetaTexts = $upsaleMetaTexts ?? [];

                    $validItems = $items->filter(function ($item) {
                        $cfg = $item->config ?? null;
                        $product = $cfg->color->product ?? null;
                        return ($cfg && $cfg->active == 1 && $product && $product->active == 1 && $product->status == 1);
                    });

                    $groupedItems = $validItems->groupBy(function ($item) {
                        $product = $item->config->color->product ?? null;
                        return \App\Model\Upsale::resolveGroupKey($product);
                    });

                    $orderedGroups = collect();
                    foreach ($tabLabels as $key => $label) {
                        if ($groupedItems->has($key)) {
                            $orderedGroups->put($key, $groupedItems->get($key));
                        }
                    }

                    $parentGroupNames = [
                        'laptop-moi'              => 'Laptop mới',
                        'laptop-cu-re-hon-toi-70' => 'Laptop cũ',
                        'laptop-moi-nhap-khau'    => 'Laptop nhập khẩu',
                        'may-ban'                 => 'Máy bàn',
                        'laptop'                  => 'Laptop (Chung)',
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
                @endphp

                <!-- KHỐI CẤU HÌNH PHẠM VI (3 NHÓM LAPTOP + CONFIG_ID LẺ & MÁY BÀN) -->
                <div class="th-up-scope-panel" id="th-scope-panel">
                    <div class="th-up-scope-header">
                        <span class="th-up-scope-title">
                            <i class="fas fa-sitemap mr-1"></i> Áp dụng Phạm vi hiển thị (3 nhóm Laptop &rarr; Thương hiệu &rarr; SP lẻ của hãng chưa tích) cho <strong class="text-danger"><span class="global-selected-count">0</span> SP</strong> đang chọn:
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
                                        <span class="text-muted small">Chưa có thương hiệu con trong Parameter này</span>
                                    @endforelse
                                </div>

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
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($orderedGroups->count() > 0)
                    <!-- DANH SÁCH TABS -->
                    <ul class="th-up-tabs nav" id="upsaleTabs" role="tablist">
                        @foreach($orderedGroups as $type => $group)
                            <li class="nav-item">
                                <a class="nav-link {{ $loop->first ? 'active' : '' }}"
                                   id="tab-{{ $type }}-link"
                                   data-toggle="tab"
                                   href="#tab-{{ $type }}"
                                   data-type="{{ $type }}"
                                   role="tab">
                                    <span>{{ $tabLabels[$type] ?? strtoupper($type) }}</span>
                                    <span class="th-up-badge-count tab-count" data-type="{{ $type }}">{{ $group->count() }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>

                    <!-- NỘI DUNG TỪNG TAB -->
                    <div class="tab-content" id="upsaleTabsContent">
                        @foreach($orderedGroups as $type => $group)
                            @php
                                $cleanTabName = preg_replace('/^[0-9.]+\s*/', '', $tabLabels[$type] ?? $type);
                                $tabMetaKey   = 'upsale_tab_' . $type;
                            @endphp

                            <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="tab-{{ $type }}" role="tabpanel">

                                <!-- THANH CÔNG CỤ 2 HÀNG:
                                     HÀNG 1: TEXT HIỂN THỊ CỦA TAB + COUNTDOWN HÀNG LOẠT THEO CHECKBOX
                                     HÀNG 2: GIẢM % + GIẢM TIỀN + ÁP DỤNG (TRÁI) & LƯU VỊ TRÍ (CUỐI CÙNG) -->
                                <div class="th-up-toolbar-2rows" data-type="{{ $type }}">

                                    <!-- HÀNG 1: TEXT HIỂN THỊ & COUNTDOWN HÀNG LOẠT -->
                                    <div class="th-up-toolbar-row row-top">
                                        <!-- Ô nhập Text hiển thị của nhóm này (Lưu vào MetaData) -->
                                        <div class="th-up-field-group">
                                            <span class="th-up-field-label" style="color: #0284c7 !important;">
                                                <i class="fas fa-tag"></i> Text hiển thị:
                                            </span>
                                            <input type="text"
                                                   class="th-up-select-native upsale-meta-input"
                                                   style="width: 290px; height: 36px !important; border-color: #0284c7 !important;"
                                                   data-type="{{ $type }}"
                                                   data-meta-key="{{ $tabMetaKey }}"
                                                   data-meta-name="Tiêu đề Upsale {{ $cleanTabName }}"
                                                   value="{{ $upsaleMetaTexts[$tabMetaKey] ?? '' }}"
                                                   placeholder="VD: Mua kèm {{ $cleanTabName }} giảm đến 8%">
                                        </div>

                                        <!-- Cụm thiết lập Countdown hàng loạt cho các Checkbox đang chọn -->
                                        <div class="th-up-toolbar-left">
                                            <div class="th-up-field-group">
                                                <span class="th-up-field-label" style="color: #7c3aed !important;">
                                                    <i class="far fa-clock"></i> Countdown hàng loạt:
                                                </span>
                                                <input type="datetime-local"
                                                       class="th-up-datetime-input input-bulk-countdown"
                                                       data-type="{{ $type }}">
                                            </div>

                                            <button type="button"
                                                    class="th-up-btn th-up-btn-purple btn-apply-bulk-countdown"
                                                    data-type="{{ $type }}">
                                                <i class="fas fa-clock"></i> Áp dụng giờ (<span class="selected-count" data-type="{{ $type }}">0</span> SP)
                                            </button>

                                            <button type="button"
                                                    class="th-up-btn btn-clear-bulk-countdown"
                                                    style="background: #64748b !important; color: #fff !important;"
                                                    data-type="{{ $type }}"
                                                    title="Xóa thời gian đếm ngược của các SP đang chọn (Luôn hiển thị)">
                                                <i class="fas fa-infinity"></i> Xóa giờ (Luôn hiện)
                                            </button>
                                        </div>
                                    </div>

                                    <!-- HÀNG 2: GIẢM % + GIẢM TIỀN + ÁP DỤNG (TRÁI) & LƯU VỊ TRÍ (CUỐI CÙNG) -->
                                    <div class="th-up-toolbar-row row-bottom">
                                        <div class="th-up-toolbar-left">
                                            <div class="th-up-field-group">
                                                <span class="th-up-field-label">Giảm %</span>
                                                <div class="th-up-discount-box">
                                                    <input type="number"
                                                           min="0"
                                                           max="100"
                                                           step="0.5"
                                                           style="width: 90px;"
                                                           class="input-bulk-percent"
                                                           data-type="{{ $type }}"
                                                           placeholder="VD: 5">
                                                    <span class="unit">%</span>
                                                </div>
                                            </div>

                                            <div class="th-up-field-group">
                                                <span class="th-up-field-label">Giảm tiền</span>
                                                <div class="th-up-discount-box">
                                                    <input type="text"
                                                           style="width: 135px;"
                                                           class="format-price input-bulk-fixed"
                                                           data-type="{{ $type }}"
                                                           placeholder="VD: 200.000">
                                                    <span class="unit">đ</span>
                                                </div>
                                            </div>

                                            <button type="button" class="th-up-btn th-up-btn-red btn-apply-bulk" data-type="{{ $type }}">
                                                <i class="fas fa-bolt"></i> Áp dụng mức giảm (<span class="selected-count" data-type="{{ $type }}">0</span> SP)
                                            </button>
                                        </div>

                                        <div style="margin-left: auto; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                            <button type="button" class="th-up-btn th-up-btn-blue btn-save-position" data-type="{{ $type }}" data-label="{{ $tabLabels[$type] ?? $type }}">
                                                <i class="fas fa-save"></i> Lưu vị trí ({{ $tabLabels[$type] ?? $type }})
                                            </button>
                                            <button type="button"
                                                    class="th-up-btn th-up-btn-red btn-delete-upsale-category"
                                                    data-mode="upsale_group"
                                                    data-group-key="{{ $type }}"
                                                    data-label="{{ $tabLabels[$type] ?? $type }}"
                                                    data-count="{{ $group->count() }}"
                                                    title="Xóa toàn bộ sản phẩm thuộc danh mục này khỏi Upsale">
                                                <i class="fas fa-trash-alt"></i> Xóa cả danh mục ({{ $tabLabels[$type] ?? $type }})
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- BẢNG SẢN PHẨM -->
                                <div class="th-up-table-wrap">
                                    <table class="th-up-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 55px;" class="text-center">
                                                    <input type="checkbox" class="th-checkbox check-all-tab" data-type="{{ $type }}" title="Chọn tất cả trong tab này">
                                                </th>
                                                <th style="width: 27%;">SẢN PHẨM / CẤU HÌNH / TỒN KHO</th>
                                                <th style="width: 21%;">
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <span>PHẠM VI HIỆN TẠI</span>
                                                        <button type="button"
                                                                class="btn btn-xs btn-outline-primary py-0 px-1 js-toggle-all-scopes-in-tab"
                                                                data-type="{{ $type }}"
                                                                style="font-size: 10.5px; font-weight: 700; border-radius: 4px;"
                                                                title="Mở rộng / Thu gọn toàn bộ các ô phạm vi trong bảng này">
                                                            <i class="fas fa-expand-alt"></i> Mở hết
                                                        </button>
                                                    </div>
                                                </th>
                                                <th style="width: 15%;">GIẢM GIÁ / GIẢM %</th>
                                                <th style="width: 17%;">THỜI GIAN COUNTDOWN</th>
                                                <th style="width: 15%;" class="text-center">THAO TÁC</th>
                                            </tr>
                                        </thead>
                                        <tbody class="sortable-list" data-type="{{ $type }}">
                                            @foreach($group as $item)
                                                @php
                                                    $cfg = $item->config;
                                                    $product = $cfg->color->product ?? null;
                                                    $isPercent = $item->discount_type === 'percent';
                                                    $displayDiscountVal = $isPercent
                                                        ? rtrim(rtrim(number_format($item->discount_value, 2, '.', ''), '0'), '.')
                                                        : number_format($item->discount_value, 0, ',', '.');
                                                    $rules = is_array($item->scope_rules) ? $item->scope_rules : [];

                                                    // Kiểm tra hạn Countdown của từng sản phẩm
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
                                                    id="upsale-row-{{ $item->id }}"
                                                    class="{{ $isRowExpired ? 'is-expired-row' : '' }}"
                                                    data-scope='@json($rules)'>
                                                    <td class="text-center" style="white-space: nowrap;">
                                                        <i class="fas fa-grip-lines text-muted mr-2 drag-handle" style="cursor: grab;"></i>
                                                        <input type="checkbox"
                                                               class="th-checkbox row-checkbox"
                                                               data-type="{{ $type }}"
                                                               value="{{ $item->id }}"
                                                               data-base-price="{{ $cfg->price_promotion }}">
                                                    </td>
                                                    <td>
                                                        <strong class="text-primary">{{ number_format($cfg->price_promotion, 0, ',', '.') }}đ</strong>
                                                        @if($cfg->inventory == 1)
                                                            <span class="s2-badge-inv1 ml-1">Inventory: 1</span>
                                                        @endif
                                                        <div style="font-size: 13px; color: #334155; margin: 2px 0;">{{ $cfg->name ?? '' }}</div>
                                                        <span class="s2-badge-stock">Kho: {{ $cfg->sl_inventory ?? 0 }}</span>
                                                    </td>

                                                    <!-- CỘT HIỂN THỊ PHẠM VI HIỆN TẠI -->
                                                    <!-- CỘT HIỂN THỊ PHẠM VI HIỆN TẠI (CÓ MỞ RỘNG / THU GỌN) -->
                                                    <td id="scope-cell-{{ $item->id }}">
                                                        @php
                                                            $hasValidRule = false;
                                                            $hasExpandableContent = false;
                                                        @endphp
                                                        @if(!empty($rules))
                                                            <div class="th-scope-badge-group" id="scope-group-{{ $item->id }}">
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
                                                                            $isAllBrands = ($maxBrands > 0 && $selectedCount >= $maxBrands);
                                                                            if ((!$isAllBrands && $selectedCount > 3) || $cfgCount > 0) {
                                                                                $hasExpandableContent = true;
                                                                            }
                                                                            $fullNames = array_values(array_map(function($s) use ($brandNameMap, $pKey) {
                                                                                return $brandNameMap[$pKey][$s] ?? $s;
                                                                            }, $bSlugs));
                                                                            $cfgDetailList = array_map(function($cid) use ($scopedConfigNames) {
                                                                                return isset($scopedConfigNames[$cid]) ? ('#' . $cid . ': ' . $scopedConfigNames[$cid]) : ('Config #' . $cid);
                                                                            }, $cIds);
                                                                        @endphp
                                                                        <div class="th-scope-line">
                                                                            @if($isAllBrands)
                                                                                <span class="th-scope-all-tag" title="Áp dụng cho toàn bộ {{ $selectedCount }} hãng {{ $parentLabel }}">
                                                                                    <i class="fas fa-check-circle"></i> Tất cả {{ $parentLabel }}
                                                                                </span>
                                                                            @else
                                                                                <span class="th-scope-parent-tag">{{ $parentLabel }}:</span>
                                                                                @foreach($fullNames as $idx => $bName)
                                                                                    <span class="th-scope-brand-tag {{ $idx >= 3 ? 'is-extra-brand' : '' }}">{{ $bName }}</span>
                                                                                @endforeach
                                                                                @if($selectedCount > 3)
                                                                                    <span class="th-scope-more-tag js-toggle-scope-cell" title="Bấm để mở rộng: {{ implode(', ', $fullNames) }}">
                                                                                        +{{ $selectedCount - 3 }} hãng <i class="fas fa-caret-down"></i>
                                                                                    </span>
                                                                                @endif
                                                                            @endif

                                                                            @if($cfgCount > 0)
                                                                                <span class="th-scope-cfg-tag js-toggle-scope-cell" title="Bấm để xem danh sách {{ $cfgCount }} SP lẻ">
                                                                                    <i class="fas fa-laptop"></i> +{{ $cfgCount }} SP lẻ <i class="fas fa-caret-down"></i>
                                                                                </span>
                                                                                <div class="th-scope-cfg-detail-list">
                                                                                    @foreach($cfgDetailList as $cfgText)
                                                                                        <div class="th-scope-cfg-item"><i class="fas fa-angle-right mr-1"></i>{{ $cfgText }}</div>
                                                                                    @endforeach
                                                                                </div>
                                                                            @endif
                                                                        </div>
                                                                    @endif
                                                                @endforeach

                                                                @if($hasExpandableContent)
                                                                    <button type="button" class="th-btn-toggle-scope-cell js-toggle-scope-cell">
                                                                        <i class="fas fa-chevron-down"></i> <span>Mở rộng</span>
                                                                    </button>
                                                                @endif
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
                                                                   id="discount-input-{{ $item->id }}"
                                                                   data-id="{{ $item->id }}"
                                                                   data-discount-type="{{ $item->discount_type }}"
                                                                   value="{{ $displayDiscountVal }}">
                                                            <span class="th-row-discount-unit {{ $isPercent ? 'is-percent' : 'is-fixed' }}"
                                                                  id="discount-unit-{{ $item->id }}"
                                                                  data-id="{{ $item->id }}"
                                                                  title="Bấm để đổi giữa % và đ">
                                                                {{ $isPercent ? '%' : 'đ' }}
                                                            </span>
                                                        </div>
                                                        <span class="th-final-price-hint" id="final-price-{{ $item->id }}">
                                                            Giá sau giảm: <strong class="text-danger">{{ number_format($item->upsale_price, 0, ',', '.') }}đ</strong>
                                                        </span>
                                                    </td>

                                                    <!-- CỘT THỜI GIAN COUNTDOWN TỪNG SẢN PHẨM -->
                                                    <td>
                                                        <div class="th-row-countdown-group">
                                                            <input type="datetime-local"
                                                                   class="th-row-countdown-input row-countdown-ajax"
                                                                   id="countdown-input-{{ $item->id }}"
                                                                   data-id="{{ $item->id }}"
                                                                   value="{{ $formattedRowCountdown }}">
                                                            <button type="button"
                                                                    class="th-row-countdown-clear btn-clear-row-countdown"
                                                                    data-id="{{ $item->id }}"
                                                                    title="Xóa thời gian đếm ngược (Luôn hiển thị)">
                                                                &times;
                                                            </button>
                                                        </div>

                                                        <span class="th-countdown-hint {{ !$hasCountdown ? 'state-always' : ($isRowExpired ? 'state-expired' : 'state-running') }}"
                                                              id="countdown-hint-{{ $item->id }}">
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
                                                                    data-status="{{ $item->is_hot ? 1 : 0 }}"
                                                                    title="Đánh dấu Nổi bật (Hot)">
                                                                <i class="fas fa-star"></i> {{ $item->is_hot ? 'Hot' : 'Thường' }}
                                                            </button>

                                                            <button type="button"
                                                                    class="th-icon-btn btn-item-toggle {{ $item->is_active ? 'btn-success' : 'btn-secondary' }}"
                                                                    data-id="{{ $item->id }}"
                                                                    data-status="{{ $item->is_active ? 1 : 0 }}"
                                                                    title="Bật / Tắt hiển thị">
                                                                <i class="fas fa-power-off"></i> {{ $item->is_active ? 'Bật' : 'Tắt' }}
                                                            </button>

                                                            <button type="button"
                                                                    class="th-icon-btn btn-danger btn-delete-item"
                                                                    data-id="{{ $item->id }}"
                                                                    data-type="{{ $type }}"
                                                                    title="Xóa khỏi Upsale">
                                                                <i class="feather icon-trash-2"></i>
                                                            </button>
                                                        </div>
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
                    <div class="alert alert-info mb-0">Chưa có sản phẩm nào trong danh sách Upsale.</div>
                @endif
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
    
    const scopeGroups = @json(array_keys($scopeTree));
    let scopedConfigNames = @json($scopedConfigNames);
    let toastTimer = null;
    let ajaxBrandTimers = {};
    let pendingSelectedConfigIds = {};
    scopeGroups.forEach(function(gKey) {
        pendingSelectedConfigIds[gKey] = [];
    });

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
    // 1. SELECT2 THÊM SẢN PHẨM UPSALE (BƯỚC 1 & 2)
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
            data: {
                type: type,
                acc_group: accGroup,
                only_inventory: onlyInv
            },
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
        $('#upsale-config-select option').each(function() {
            allValues.push($(this).val());
        });
        $('#upsale-config-select').val(allValues).trigger('change');
    });

    $('#btn-s2-clear-all').on('click', function() {
        $('#upsale-config-select').val(null).trigger('change');
    });

    // =========================================================================
    // 2. LOGIC PHẠM VI 3 NHÓM LAPTOP + ẨN NÚT KHI CHỌN TẤT CẢ HÃNG
    // =========================================================================
    function loadUncheckedBrandConfigs(parentSlug, forceOpen = false) {
        if (!scopeGroups.includes(parentSlug)) return;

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

        // Trường hợp 1: Đã tích chọn TẤT CẢ các hãng -> Ẩn hoàn toàn cả nút lẫn khung chọn SP lẻ
        if ($uncheckedChildren.length === 0) {
            $wrap.addClass('is-hidden');
            $btnOpen.addClass('is-hidden');
            $box.removeClass('is-open');
            $select.empty().val(null).trigger('change.select2');
            pendingSelectedConfigIds[parentSlug] = [];
            return;
        }

        $wrap.removeClass('is-hidden');

        // Trường hợp 2: Chưa tích hãng nào VÀ chưa có SP lẻ nào VÀ chưa bấm mở thủ công -> Chỉ hiện nút
        if ($checkedChildren.length === 0 && preservedIds.length === 0 && !forceOpen && !$box.hasClass('is-open')) {
            $btnOpen.removeClass('is-hidden');
            $box.removeClass('is-open');
            return;
        }

        // Trường hợp 3: Đang mở khung chọn SP lẻ -> Ẩn nút bấm, hiện hộp Select2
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

        if (ajaxBrandTimers[parentSlug]) {
            clearTimeout(ajaxBrandTimers[parentSlug]);
        }

        $countEl.text('...');

        ajaxBrandTimers[parentSlug] = setTimeout(function() {
            $.ajax({
                url: "{{ route('admin.upsale.ajaxGetConfigs') }}",
                type: "GET",
                data: {
                    scope_mode: 1,
                    laptop_group: parentSlug,
                    unchecked_brands: uncheckedSlugs
                },
                success: function(res) {
                    let list = res.results || [];
                    $countEl.text(list.length);
                    $select.empty();

                    let validIdsToSelect = [];
                    list.forEach(function(item) {
                        let idStr = String(item.id);
                        let isSelected = preservedIds.includes(idStr);
                        if (isSelected) {
                            validIdsToSelect.push(idStr);
                        }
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

        if (scopeGroups.includes(parentSlug)) {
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

        scopeGroups.forEach(function(pSlug) {
            pendingSelectedConfigIds[pSlug] = [];
            $('#scope-config-select-' + pSlug).empty().val(null).trigger('change.select2');
            $('#subconfig-box-' + pSlug).removeClass('is-open');
            $('#subconfig-wrap-' + pSlug).removeClass('is-hidden');
            $('#btn-open-subconfig-' + pSlug).removeClass('is-hidden');
        });

        $('.selected-count, .global-selected-count').text(0);
        $('#th-scope-panel').removeClass('is-visible');
    }

    // Render HTML cột Phạm vi (Hỗ trợ Mở rộng / Thu gọn toàn bộ sau khi lưu AJAX)
    function renderScopeBadgesHtml(rules) {
        if (!rules || Object.keys(rules).length === 0) {
            return '<span class="text-muted small"><i>Chưa gán phạm vi</i></span>';
        }
        let html = '<div class="th-scope-badge-group">';
        let hasAny = false;
        let hasExpandable = false;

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
                let isAllBrands = (maxBrands > 0 && selectedCount >= maxBrands);

                if ((!isAllBrands && selectedCount > 3) || cIds.length > 0) {
                    hasExpandable = true;
                }

                let fullNames = bSlugs.map(function(slug) {
                    return (brandNameMap[pKey] && brandNameMap[pKey][slug]) ? brandNameMap[pKey][slug] : slug;
                });

                let cfgDetails = cIds.map(function(cid) {
                    return scopedConfigNames[cid] ? ('#' + cid + ': ' + scopedConfigNames[cid]) : ('Config #' + cid);
                });

                html += `<div class="th-scope-line">`;
                if (isAllBrands) {
                    html += `<span class="th-scope-all-tag" title="Áp dụng cho toàn bộ ${selectedCount} hãng ${pTitle}"><i class="fas fa-check-circle"></i> Tất cả ${pTitle}</span>`;
                } else {
                    html += `<span class="th-scope-parent-tag">${pTitle}:</span>`;
                    fullNames.forEach(function(bName, idx) {
                        let extraClass = idx >= 3 ? 'is-extra-brand' : '';
                        html += `<span class="th-scope-brand-tag ${extraClass}">${bName}</span>`;
                    });
                    if (selectedCount > 3) {
                        html += `<span class="th-scope-more-tag js-toggle-scope-cell" title="Bấm để mở rộng: ${fullNames.join(', ')}">+${selectedCount - 3} hãng <i class="fas fa-caret-down"></i></span>`;
                    }
                }

                if (cIds.length > 0) {
                    html += `<span class="th-scope-cfg-tag js-toggle-scope-cell" title="Bấm để xem danh sách ${cIds.length} SP lẻ"><i class="fas fa-laptop"></i> +${cIds.length} SP lẻ <i class="fas fa-caret-down"></i></span>`;
                    html += `<div class="th-scope-cfg-detail-list">`;
                    cfgDetails.forEach(function(cText) {
                        html += `<div class="th-scope-cfg-item"><i class="fas fa-angle-right mr-1"></i>${cText}</div>`;
                    });
                    html += `</div>`;
                }
                html += `</div>`;
            }
        });

        if (hasExpandable) {
            html += `<button type="button" class="th-btn-toggle-scope-cell js-toggle-scope-cell"><i class="fas fa-chevron-down"></i> <span>Mở rộng</span></button>`;
        }

        html += '</div>';
        return hasAny ? html : '<span class="text-muted small"><i>Chưa gán phạm vi</i></span>';
    }

    // Sự kiện bấm Mở rộng / Thu gọn từng ô Phạm vi
    $(document).on('click', '.js-toggle-scope-cell', function(e) {
        e.preventDefault();
        e.stopPropagation();
        let $group = $(this).closest('.th-scope-badge-group');
        $group.toggleClass('is-expanded');

        let isExpanded = $group.hasClass('is-expanded');
        let $btn = $group.find('.th-btn-toggle-scope-cell');
        if ($btn.length) {
            $btn.html(isExpanded
                ? '<i class="fas fa-chevron-up"></i> <span>Thu gọn</span>'
                : '<i class="fas fa-chevron-down"></i> <span>Mở rộng</span>'
            );
        }
    });

    // Sự kiện bấm nút "Mở hết / Thu hết" trên tiêu đề cột của từng Tab
    $(document).on('click', '.js-toggle-all-scopes-in-tab', function(e) {
        e.preventDefault();
        let type = $(this).data('type');
        let $tabPane = $('#tab-' + type);
        let $groups = $tabPane.find('.th-scope-badge-group');
        let shouldExpand = !$(this).hasClass('all-expanded');

        $(this).toggleClass('all-expanded', shouldExpand);
        $(this).html(shouldExpand
            ? '<i class="fas fa-compress-alt"></i> Thu hết'
            : '<i class="fas fa-expand-alt"></i> Mở hết'
        );

        $groups.each(function() {
            $(this).toggleClass('is-expanded', shouldExpand);
            let $btn = $(this).find('.th-btn-toggle-scope-cell');
            if ($btn.length) {
                $btn.html(shouldExpand
                    ? '<i class="fas fa-chevron-up"></i> <span>Thu gọn</span>'
                    : '<i class="fas fa-chevron-down"></i> <span>Mở rộng</span>'
                );
            }
        });
    });

    // Lưu Phạm vi hàng loạt (Đã xóa đoạn pcBrands dư thừa)
    $('#btn-apply-bulk-scope').on('click', function() {
        let checkedIds = [];
        $('.row-checkbox:checked').each(function() {
            checkedIds.push($(this).val());
        });

        if (checkedIds.length === 0) {
            alert('Vui lòng tích chọn ít nhất 1 sản phẩm dưới bảng để gán Phạm vi!');
            return;
        }

        let scopeRules = {};

        scopeGroups.forEach(function(parentSlug) {
            let brands = [];
            $('.scope-child-of-' + parentSlug + ':checked').each(function() {
                brands.push($(this).val());
            });

            let configIds = $('#scope-config-select-' + parentSlug).val() || [];

            if (brands.length > 0 || configIds.length > 0) {
                scopeRules[parentSlug] = {
                    brands: brands,
                    config_ids: configIds
                };
            }
        });

        let $btn = $(this);
        let origHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Đang lưu...');

        $.ajax({
            url: "{{ route('admin.upsale.ajaxBulkScope') }}",
            type: "POST",
            data: {
                _token: '{{ csrf_token() }}',
                ids: checkedIds,
                scope_rules: scopeRules
            },
            success: function(res) {
                $btn.prop('disabled', false).html(origHtml);
                if (res.success) {
                    if (res.config_names) {
                        Object.assign(scopedConfigNames, res.config_names);
                    }
                    let badgeHtml = renderScopeBadgesHtml(res.scope_rules);
                    checkedIds.forEach(function(id) {
                        $('#scope-cell-' + id).html(badgeHtml);
                        $('#upsale-row-' + id).attr('data-scope', JSON.stringify(res.scope_rules));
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

    $('#btn-apply-bulk-scope').on('click', function() {
        let checkedIds = [];
        $('.row-checkbox:checked').each(function() {
            checkedIds.push($(this).val());
        });

        if (checkedIds.length === 0) {
            alert('Vui lòng tích chọn ít nhất 1 sản phẩm dưới bảng để gán Phạm vi!');
            return;
        }

        let scopeRules = {};

        // Duyệt đồng bộ cho TẤT CẢ các nhóm (Laptop mới, Cũ, Nhập khẩu, Máy bàn, và nhóm mới sau này)
        scopeGroups.forEach(function(parentSlug) {
            let brands = [];
            $('.scope-child-of-' + parentSlug + ':checked').each(function() {
                brands.push($(this).val());
            });

            let configIds = $('#scope-config-select-' + parentSlug).val() || [];

            if (brands.length > 0 || configIds.length > 0) {
                scopeRules[parentSlug] = {
                    brands: brands,
                    config_ids: configIds
                };
            }
        });

        let $btn = $(this);
        let origHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Đang lưu...');

        $.ajax({
            url: "{{ route('admin.upsale.ajaxBulkScope') }}",
            type: "POST",
            data: {
                _token: '{{ csrf_token() }}',
                ids: checkedIds,
                scope_rules: scopeRules
            },
            success: function(res) {
                $btn.prop('disabled', false).html(origHtml);
                if (res.success) {
                    if (res.config_names) {
                        Object.assign(scopedConfigNames, res.config_names);
                    }
                    let badgeHtml = renderScopeBadgesHtml(res.scope_rules);
                    checkedIds.forEach(function(id) {
                        $('#scope-cell-' + id).html(badgeHtml);
                        $('#upsale-row-' + id).attr('data-scope', JSON.stringify(res.scope_rules));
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
    // 3. QUẢN LÝ CHECKBOX DÒNG & NẠP DỮ LIỆU KHI TÍCH CHỌN 1 DÒNG
    // =========================================================================
    function updateSelectedCounters(type) {
        if (type) {
            let tabCount = $('.row-checkbox[data-type="' + type + '"]:checked').length;
            $('.selected-count[data-type="' + type + '"]').text(tabCount);
        }
        let totalCount = $('.row-checkbox:checked').length;
        $('.global-selected-count').text(totalCount);

        if (totalCount > 0) {
            $('#th-scope-panel').addClass('is-visible');
        } else {
            clearAllRowSelections();
            return;
        }

        if (totalCount === 1) {
            let firstRow = $('.row-checkbox:checked').closest('tr');
            let savedScope = {};
            try {
                savedScope = JSON.parse(firstRow.attr('data-scope') || '{}');
            } catch (e) {}

            $('.scope-child-cb').prop('checked', false);

            // Tương thích dữ liệu cũ nếu có key 'laptop'
            if (savedScope['laptop'] && !savedScope['laptop-moi']) {
                savedScope['laptop-moi'] = Array.isArray(savedScope['laptop'])
                    ? { brands: savedScope['laptop'], config_ids: [] }
                    : savedScope['laptop'];
            }

            // Nạp đồng bộ cho mọi nhóm trong scopeGroups (Bao gồm cả may-ban và các nhóm mới)
            scopeGroups.forEach(function(pKey) {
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
        }
    }

    $('.check-all-tab').on('change', function() {
        let type = $(this).data('type');
        let isChecked = $(this).prop('checked');
        $('.row-checkbox[data-type="' + type + '"]').prop('checked', isChecked).trigger('change');
    });

    $(document).on('change', '.row-checkbox', function() {
        let type = $(this).data('type');
        $(this).closest('tr').toggleClass('th-row-selected', this.checked);
        updateSelectedCounters(type);
    });

    // =========================================================================
    // 4. LƯU TEXT META_DATA & CẬP NHẬT COUNTDOWN (TỪNG DÒNG + HÀNG LOẠT)
    // =========================================================================
    // Lưu Realtime Tiêu đề tổng & Tiêu đề từng Tab vào bảng meta_data
    $(document).on('change', '.upsale-meta-input', function() {
        let $input   = $(this);
        let metaKey  = $input.data('meta-key');
        let metaName = $input.data('meta-name');
        let val      = $input.val().trim();

        $.ajax({
            url: "{{ route('admin.upsale.ajaxUpdateItemField') }}",
            type: "POST",
            data: {
                _token: '{{ csrf_token() }}',
                field: 'upsale_meta_text',
                meta_key: metaKey,
                meta_name: metaName,
                value: val
            },
            success: function(res) {
                if (res.status === 'success') {
                    showToast(res.message);
                }
            },
            error: function() {
                showToast("Lỗi khi lưu tiêu đề!", "bg-danger");
            }
        });
    });

    // Hàm cập nhật giao diện 1 dòng khi đổi Countdown (Bật/Tắt viền đỏ + nền đỏ nhẹ)
    function updateRowCountdownUI(itemId, countdownVal, hasCountdown, isExpired) {
        let $row   = $('#upsale-row-' + itemId);
        let $input = $('#countdown-input-' + itemId);
        let $hint  = $('#countdown-hint-' + itemId);

        $input.val(countdownVal || '');

        if (!hasCountdown) {
            $row.removeClass('is-expired-row');
            $hint.removeClass('state-running state-expired').addClass('state-always')
                 .html('<i class="fas fa-infinity"></i> Luôn hiển thị');
        } else if (isExpired) {
            $row.addClass('is-expired-row');
            $hint.removeClass('state-always state-running').addClass('state-expired')
                 .html('<i class="fas fa-exclamation-triangle"></i> Đã hết hạn KM');
        } else {
            $row.removeClass('is-expired-row');
            $hint.removeClass('state-always state-expired').addClass('state-running')
                 .html('<i class="fas fa-clock"></i> Đang chạy KM');
        }
    }

    // Sửa trực tiếp Countdown trên từng dòng
    function saveRowCountdown(id, val) {
        $.ajax({
            url: "{{ route('admin.upsale.ajaxUpdateItemField') }}",
            type: "POST",
            data: {
                _token: '{{ csrf_token() }}',
                id: id,
                field: 'countdown_at',
                value: val
            },
            success: function(res) {
                if (res.status === 'success') {
                    updateRowCountdownUI(id, res.countdown_val, res.has_countdown, res.is_expired);
                    showToast(res.message);
                }
            },
            error: function() {
                showToast("Lỗi khi lưu thời gian Countdown!", "bg-danger");
            }
        });
    }

    $(document).on('change', '.row-countdown-ajax', function() {
        let id = $(this).data('id');
        let val = $(this).val();
        saveRowCountdown(id, val);
    });

    // Bấm nút (x) trên dòng để xóa Countdown -> Trở về trạng thái Luôn hiển thị
    $(document).on('click', '.btn-clear-row-countdown', function() {
        let id = $(this).data('id');
        if ($('#countdown-input-' + id).val() === '') return;
        saveRowCountdown(id, '');
    });

    // Áp dụng Countdown hàng loạt theo Checkbox
    function applyBulkCountdown(type, countdownVal) {
        let checkedIds = [];
        $('.row-checkbox[data-type="' + type + '"]:checked').each(function() {
            checkedIds.push($(this).val());
        });

        if (checkedIds.length === 0) {
            alert('Vui lòng tích chọn ít nhất 1 sản phẩm trong tab này để áp dụng Countdown!');
            return;
        }

        $.ajax({
            url: "{{ route('admin.upsale.ajaxBulkDiscount') }}",
            type: "POST",
            data: {
                _token: '{{ csrf_token() }}',
                bulk_mode: 'countdown',
                ids: checkedIds,
                countdown_at: countdownVal
            },
            success: function(res) {
                if (res.success && Array.isArray(res.ids)) {
                    res.ids.forEach(function(itemId) {
                        updateRowCountdownUI(itemId, res.countdown_val, res.has_countdown, res.is_expired);
                    });
                    $('.input-bulk-countdown[data-type="' + type + '"]').val('');
                    clearAllRowSelections();
                    showToast(res.message);
                }
            },
            error: function(xhr) {
                let msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Có lỗi xảy ra!';
                alert(msg);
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
        let type = $(this).data('type');
        applyBulkCountdown(type, '');
    });

    // =========================================================================
    // 5. GIẢM GIÁ / GIẢM % (TRÊN TOOLBAR VÀ TRỰC TIẾP TRÊN DÒNG)
    // =========================================================================
    $(document).on('input', '.format-price', function() {
        $(this).val(formatDotNumber($(this).val()));
    });

    $('.input-bulk-percent').on('input', function() {
        let type = $(this).data('type');
        if ($(this).val() !== '') {
            $('.input-bulk-fixed[data-type="' + type + '"]').val('');
        }
    });

    $('.input-bulk-fixed').on('input', function() {
        let type = $(this).data('type');
        if ($(this).val() !== '') {
            $('.input-bulk-percent[data-type="' + type + '"]').val('');
        }
    });

    $('.btn-apply-bulk').on('click', function(e) {
        e.preventDefault();
        let btn = $(this);
        let type = btn.data('type');

        let checkedIds = [];
        $('.row-checkbox[data-type="' + type + '"]:checked').each(function() {
            checkedIds.push($(this).val());
        });

        if (checkedIds.length === 0) {
            alert('Vui lòng tích chọn ít nhất 1 sản phẩm trong tab này!');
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
            data: {
                _token: '{{ csrf_token() }}',
                ids: checkedIds,
                discount_type: discountType,
                discount_value: discountValue
            },
            success: function(res) {
                btn.prop('disabled', false).html(origHtml);
                if (res.success && res.updated_items) {
                    $.each(res.updated_items, function(itemId, data) {
                        let $input = $('#discount-input-' + itemId);
                        let $unit = $('#discount-unit-' + itemId);
                        $input.val(data.discount_value_fmt).attr('data-discount-type', data.discount_type);
                        $unit.text(data.discount_type === 'percent' ? '%' : 'đ')
                             .removeClass('is-percent is-fixed')
                             .addClass(data.discount_type === 'percent' ? 'is-percent' : 'is-fixed');
                        $('#final-price-' + itemId).html('Giá sau giảm: <strong class="text-danger">' + data.upsale_price_fmt + '</strong>');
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
        let dType = $(this).attr('data-discount-type');
        if (dType === 'fixed') {
            $(this).val(formatDotNumber($(this).val()));
        }
    });

    function saveRowDiscount(id) {
        let $input = $('#discount-input-' + id);
        let dType = $input.attr('data-discount-type');
        let rawVal = $input.val();
        let cleanVal = dType === 'percent' ? parseFloat(rawVal) || 0 : parseFloat(String(rawVal).replace(/\D/g, "")) || 0;

        $.ajax({
            url: "{{ route('admin.upsale.ajaxUpdateItemField') }}",
            type: "POST",
            data: {
                _token: '{{ csrf_token() }}',
                id: id,
                field: 'discount_update',
                discount_type: dType,
                value: cleanVal
            },
            success: function(res) {
                if (res.status === 'success') {
                    $input.val(res.discount_value_fmt);
                    $('#final-price-' + id).html('Giá sau giảm: <strong class="text-danger">' + res.upsale_price_fmt + '</strong>');
                    showToast("Đã cập nhật mức giảm!");
                }
            }
        });
    }

    $(document).on('change', '.row-discount-ajax', function() {
        saveRowDiscount($(this).data('id'));
    });

    $(document).on('click', '.th-row-discount-unit', function() {
        let id = $(this).data('id');
        let $input = $('#discount-input-' + id);
        let currentType = $input.attr('data-discount-type');
        let nextType = currentType === 'percent' ? 'fixed' : 'percent';

        $input.attr('data-discount-type', nextType).val(0);
        $(this).text(nextType === 'percent' ? '%' : 'đ')
               .removeClass('is-percent is-fixed')
               .addClass(nextType === 'percent' ? 'is-percent' : 'is-fixed');
        saveRowDiscount(id);
    });

    // =========================================================================
    // 6. KÉO THẢ VỊ TRÍ, BẬT/TẮT, HOT, XÓA REALTIME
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

    $(document).on('click', '.btn-item-toggle', function() {
        let btn = $(this);
        let id = btn.data('id');
        let newStatus = btn.data('status') == 1 ? 0 : 1;

        $.ajax({
            url: "{{ route('admin.upsale.ajaxUpdateItemField') }}",
            type: "POST",
            data: { _token: '{{ csrf_token() }}', id: id, field: 'is_active', value: newStatus },
            success: function() {
                btn.data('status', newStatus);
                btn.toggleClass('btn-success', newStatus == 1)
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
                btn.data('status', newStatus);
                btn.toggleClass('btn-warning', newStatus == 1)
                   .toggleClass('btn-light border', newStatus == 0)
                   .html('<i class="fas fa-star"></i> ' + (newStatus == 1 ? 'Hot' : 'Thường'));
                showToast("Đã cập nhật độ nổi bật!");
            }
        });
    });

    $(document).on('click', '.btn-delete-item', function() {
        if (!confirm('Xóa sản phẩm này khỏi danh sách Upsale?')) return;
        let btn = $(this);
        let id = btn.data('id');
        let type = btn.data('type');

        $.ajax({
            url: "/admin/upsale/delete/" + id,
            type: "POST",
            data: { _token: '{{ csrf_token() }}', _method: 'DELETE' },
            success: function(res) {
                if (res.success) {
                    $('#upsale-row-' + id).fadeOut(200, function() {
                        $(this).remove();
                        let badge = $('.tab-count[data-type="' + type + '"]');
                        badge.text(Math.max(0, parseInt(badge.text(), 10) - 1));
                        updateSelectedCounters(type);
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
        let mode = btn.data('mode') || 'upsale_group';
        let groupKey = btn.data('group-key');
        let label = btn.data('label') || groupKey;
        let cnt = parseInt(btn.data('count'), 10) || $('#tab-' + groupKey + ' .upsale-row-item').length;

        if (!confirm('XÓA TOÀN BỘ danh mục "' + label + '" (' + cnt + ' sản phẩm) khỏi danh sách Upsale? Hành động này sẽ xóa sạch tất cả sản phẩm thuộc danh mục này!')) {
            return;
        }

        let origHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Đang xóa...');

        $.ajax({
            url: "{{ route('admin.upsale.deleteCategory') }}",
            type: "POST",
            data: { _token: '{{ csrf_token() }}', mode: mode, group_key: groupKey },
            success: function(res) {
                btn.prop('disabled', false);
                if (res.success) {
                    $('#tab-' + groupKey + '-link').closest('li.nav-item').remove();
                    $('#tab-' + groupKey).remove();
                    let nextTab = $('#upsaleTabs .nav-link').first();
                    if (nextTab.length) {
                        nextTab.tab('show');
                    }
                    if (typeof updateSelectedCounters === 'function') {
                        updateSelectedCounters();
                    }
                    showToast(res.message, 'bg-danger');
                } else {
                    btn.html(origHtml);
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