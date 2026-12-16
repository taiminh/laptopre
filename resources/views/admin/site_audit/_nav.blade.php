@php $tab = $tab ?? 'overview'; @endphp
<style>
    .sa-nav { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
    .sa-nav a {
        display: inline-flex; align-items: center; gap: 7px; padding: 9px 15px; border-radius: 10px;
        background: #fff; border: 1px solid #e2e8f0; color: #334155; font-weight: 700; font-size: 14px; text-decoration: none;
    }
    .sa-nav a:hover { border-color: #93c5fd; color: #1d4ed8; text-decoration: none; }
    .sa-nav a.is-active { background: #1d4ed8; border-color: #1d4ed8; color: #fff; }
    .sa-nav a i { font-size: 13px; }
</style>
<div class="sa-nav">
    <a href="{{ route('admin.site_audit.index') }}" class="{{ $tab === 'overview' ? 'is-active' : '' }}"><i class="fas fa-heartbeat"></i> Tổng quan &amp; lịch sử</a>
    <a href="{{ route('admin.site_audit.pages') }}" class="{{ $tab === 'pages' ? 'is-active' : '' }}"><i class="fas fa-file-alt"></i> Từng trang (SEO on-page)</a>
    <a href="{{ route('admin.site_audit.merchant') }}" class="{{ $tab === 'merchant' ? 'is-active' : '' }}"><i class="fab fa-google"></i> Google Merchant XML</a>
    <a href="{{ route('admin.site_audit.tools') }}" class="{{ $tab === 'tools' ? 'is-active' : '' }}"><i class="fas fa-tools"></i> Công cụ khắc phục</a>
</div>
