@extends('templates.admin.master')
@section('content')
<style>
    .tool-hub-card {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        background: #ffffff;
    }
    .tool-hub-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 22px rgba(15, 23, 42, 0.08);
        border-color: #4680ff;
    }
    .tool-icon-box {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .tool-cat-filter {
        border-radius: 20px;
        padding: 5px 14px;
        font-weight: 600;
        font-size: 13px;
        margin-right: 6px;
        margin-bottom: 6px;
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
                            <h5 class="m-b-10">Trung tâm Công cụ Vận hành (Tools)</h5>
                        </div>
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item">
                                <a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                            </li>
                            <li class="breadcrumb-item">Quản lý Công cụ</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <!-- [ breadcrumb ] end -->

        <!-- THANH TÌM KIẾM & BỘ LỌC NHÓM TOOL -->
        <div class="row mb-3">
            <div class="col-sm-12">
                <div class="card mb-0">
                    <div class="card-body py-3">
                        <div class="row align-items-center">
                            <div class="col-md-7 mb-2 mb-md-0">
                                <div class="d-flex flex-wrap align-items-center">
                                    <button type="button" class="btn btn-primary btn-sm tool-cat-filter active" data-cat="all">
                                        Tất cả ({{ count($tools) }})
                                    </button>
                                    @foreach($categories as $cat)
                                        <button type="button" class="btn btn-outline-secondary btn-sm tool-cat-filter" data-cat="{{ $cat }}">
                                            {{ $cat }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-light"><i class="feather icon-search"></i></span>
                                    </div>
                                    <input type="text" id="tool_search_input" class="form-control"
                                           placeholder="Tìm nhanh công cụ (VD: giá, sheet, parameter...)">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- DANH SÁCH THẺ CÔNG CỤ (GRID 3 CỘT) -->
        <div class="row" id="tools_grid_container">
            @foreach($tools as $tool)
                @php
                    $searchKey = mb_strtolower($tool['title'] . ' ' . $tool['category'] . ' ' . $tool['description']);
                @endphp
                <div class="col-xl-4 col-md-6 mb-4 tool-card-col"
                     data-category="{{ $tool['category'] }}"
                     data-search="{{ $searchKey }}">
                    <div class="tool-hub-card p-4">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="tool-icon-box" style="background: {{ $tool['icon_bg'] }}; color: {{ $tool['icon_color'] }};">
                                    <i class="{{ $tool['icon'] }}"></i>
                                </div>
                                <span class="badge {{ $tool['badge_class'] }} px-2 py-1" style="font-size: 12px;">
                                    {{ $tool['category'] }}
                                </span>
                            </div>

                            <h5 class="font-weight-bold text-dark mb-2" style="line-height: 1.35;">
                                <a href="{{ $tool['url'] }}" target="{{ $tool['target'] ?? '_self' }}" class="text-dark" style="text-decoration: none;">
                                    {{ $tool['title'] }}
                                </a>
                            </h5>

                            <p class="text-muted mb-4" style="font-size: 13.5px; line-height: 1.55;">
                                {{ $tool['description'] }}
                            </p>
                        </div>

                        <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                @if(($tool['target'] ?? '_self') === '_blank')
                                    <i class="feather icon-external-link mr-1"></i>Mở tab mới
                                @else
                                    <i class="feather icon-shield mr-1 text-success"></i>Có bước duyệt trước
                                @endif
                            </small>

                            <a href="{{ $tool['url'] }}" target="{{ $tool['target'] ?? '_self' }}" class="btn btn-primary btn-sm font-weight-bold px-3">
                                {{ $tool['btn_text'] ?? 'Mở công cụ' }} <i class="feather icon-arrow-right ml-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- THÔNG BÁO KHI TÌM KHÔNG THẤY -->
        <div id="no_tools_found" class="card p-5 text-center text-muted" style="display: none;">
            <i class="feather icon-inbox mb-2" style="font-size: 36px;"></i>
            <h6 class="mb-0">Không tìm thấy công cụ nào khớp với từ khóa của bạn.</h6>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    let activeCategory = 'all';

    function filterTools() {
        const keyword = $('#tool_search_input').val().trim().toLowerCase();
        let visibleCount = 0;

        $('.tool-card-col').each(function () {
            const cat = $(this).data('category');
            const searchStr = String($(this).data('search'));

            const matchCat = (activeCategory === 'all' || cat === activeCategory);
            const matchKw  = (keyword === '' || searchStr.includes(keyword));

            if (matchCat && matchKw) {
                $(this).show();
                visibleCount++;
            } else {
                $(this).hide();
            }
        });

        $('#no_tools_found').toggle(visibleCount === 0);
    }

    $(document).on('click', '.tool-cat-filter', function () {
        $('.tool-cat-filter').removeClass('btn-primary active').addClass('btn-outline-secondary');
        $(this).removeClass('btn-outline-secondary').addClass('btn-primary active');

        activeCategory = $(this).data('cat');
        filterTools();
    });

    $('#tool_search_input').on('keyup input', function () {
        filterTools();
    });
});
</script>
@endsection