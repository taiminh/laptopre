@extends('templates.admin.master')
@section('content')
<style>
    /* CSS nội bộ cho Builder Form */
    .builder-group { border: 1px solid #ced4da; border-radius: 8px; padding: 15px; margin-bottom: 20px; background: #f8f9fa; }
    .builder-group-header { display: flex; gap: 10px; margin-bottom: 15px; border-bottom: 2px solid #e9ecef; padding-bottom: 15px; }
    .builder-row { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 12px; align-items: flex-start; background: #fff; padding: 10px; border: 1px dashed #dee2e6; border-radius: 5px; }
    .builder-row input, .builder-row textarea { flex: 1; min-width: 120px; }
    .builder-row .icon-input { flex: 0 0 140px; } 
    .builder-row .action-btn { flex: 0 0 auto; }
</style>
    <div class="pcoded-main-container">
        <div class="pcoded-content">
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <div class="page-header-title">
                                <h5 class="m-b-10">Quản lý cấu hình</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.product.edit', $config->color->product->id) }}">Quay lại sản phẩm</a></li>
                                <li class="breadcrumb-item"><a href="{{ route('laptop.laptop.detail', [$config->color->product->type, $config->slug]) }}">Link thật</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header">

                            <div class="card-header-right">
                                <div class="btn-group card-option">
                                    <button type="button" class="btn dropdown-toggle btn-icon" data-toggle="dropdown"
                                        aria-haspopup="true" aria-expanded="false">
                                        <i class="feather icon-more-horizontal"></i>
                                    </button>
                                    <ul class="list-unstyled card-option dropdown-menu dropdown-menu-right">
                                        <li class="dropdown-item full-card"><a href="#!"><span><i
                                                        class="feather icon-maximize"></i>Full màn hình</span><span
                                                    style="display:none"><i class="feather icon-minimize"></i>
                                                    Thu nhỏ</span></a></li>
                                        <li class="dropdown-item minimize-card"><a href="#!"><span><i
                                                        class="feather icon-minus"></i> Thu gọn</span><span
                                                    style="display:none"><i class="feather icon-plus"></i>
                                                    Mở rộng</span></a></li>
                                        <li class="dropdown-item reload-card"><a href="#!"><i
                                                    class="feather icon-refresh-cw"></i> Tải lại</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            @include('errors.msg')
                            <form action="{{ route('admin.config.edit', $config->id) }}" method="post"
                                enctype="multipart/form-data"id="config-form">
                                @csrf
                                <div class="form-row">
                                    <div class="form-group col-md-12">
                                        <label for="inputEmail4">Tên cấu hình(*):</label>
                                        <input type="text" class="form-control" id="inputEmail4" placeholder="Tiêu đề"
                                            name="name" value="{{ $config->name }}">
                                        @if ($errors->has('name'))
                                            <span class="text-danger">{{ $errors->first('name') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label for="inputEmail5">Giá gốc:</label>
                                        <input type="number" class="form-control" id="inputEmail5" placeholder="Giá gốc"
                                            name="price" value="{{ $config->price }}">
                                        @if ($errors->has('price'))
                                            <span class="text-danger">{{ $errors->first('price') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label for="inputEmail6">Giá khuyến mãi:</label>
                                        <input type="number" class="form-control" id="inputEmail6"
                                            placeholder="Giá khuyến mãi" name="price_promotion"
                                            value="{{ $config->price_promotion }}">
                                        @if ($errors->has('price_promotion'))
                                            <span class="text-danger">{{ $errors->first('price_promotion') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label for="inputEmail6">Giá mua online:</label>
                                        <input type="number" class="form-control" id="inputEmail6"
                                            placeholder="Giá khuyến mãi" name="price_online"
                                            value="{{ $config->price_online }}">
                                        @if ($errors->has('price_online'))
                                            <span class="text-danger">{{ $errors->first('price_online') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label for="masanpham">Mã sản phẩm:</label>
                                        <input type="text" class="form-control" id="masanpham"
                                            placeholder="Mã sản phẩm" name="masanpham" value="{{ $config->masanpham }}">
                                        @if ($errors->has('masanpham'))
                                            <span class="text-danger">{{ $errors->first('masanpham') }}</span>
                                        @endif
                                    </div>
                                    
                                    @php
                                        // ==========================================
                                        // BÓC TÁCH DỮ LIỆU CŨ CHO THÔNG SỐ NGẮN
                                        // ==========================================
                                        $shortItems = [];
                                        $rawNoibat = $config->noibat_param ?? '';
                                        
                                        if (!empty($rawNoibat)) {
                                            preg_match_all('/<div class="spec-block">\s*(.*?)\s*<div class="spec-info">\s*<span class="spec-label">(.*?)<\/span>\s*<span class="spec-value">(.*?)<\/span>/is', $rawNoibat, $matches);
                                            
                                            if (!empty($matches[1])) {
                                                foreach ($matches[1] as $key => $iconRaw) {
                                                    $icon = trim($iconRaw);
                                                    if (preg_match('/<i class="(.*?)"><\/i>/is', $icon, $iMatch)) {
                                                        $icon = trim(str_replace('spec-icon', '', $iMatch[1]));
                                                    }
                                                    $shortItems[] = [
                                                        'icon'  => $icon,
                                                        'label' => trim(strip_tags($matches[2][$key])),
                                                        'value' => trim(strip_tags($matches[3][$key]))
                                                    ];
                                                }
                                            }
                                        }
                                        while (count($shortItems) < 3) { $shortItems[] = ['icon' => '', 'label' => '', 'value' => '']; }
                                        $shortItems = array_slice($shortItems, 0, 4);
                                    @endphp

                                    <style>
                                        .admin-builder-wrap { background: #fff; border: 1px solid #ced4da; padding: 15px; border-radius: 5px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
                                        .builder-title { font-size: 16px; font-weight: bold; margin-bottom: 15px; border-bottom: 2px solid #007bff; display: inline-block; padding-bottom: 5px; }
                                    </style>

                                    <div class="form-group col-md-12 admin-builder-wrap">
                                        <div class="builder-title text-primary"><i class="fas fa-list-ul"></i> 1. Thông số kỹ thuật ngắn (3-4 mục)</div>
                                        
                                        <div id="short-specs-wrapper">
                                            @foreach($shortItems as $item)
                                                <div class="builder-row short-spec-row">
                                                    <input type="text" class="form-control form-control-sm icon-input s-icon" placeholder="Icon (VD: fas fa-tv)" value="{{ $item['icon'] }}">
                                                    <input type="text" class="form-control form-control-sm s-label" placeholder="Nhãn (VD: CPU)" value="{{ $item['label'] }}">
                                                    <input type="text" class="form-control form-control-sm s-value" placeholder="Giá trị (VD: Apple M5)" value="{{ $item['value'] }}">
                                                    <button type="button" class="btn btn-danger btn-sm btn-remove-short" title="Xóa"><i class="fas fa-trash"></i></button>
                                                </div>
                                            @endforeach
                                        </div>

                                        <button type="button" id="btn-add-short" class="btn btn-success btn-sm mt-2">
                                            <i class="fas fa-plus"></i> Thêm thông số ngắn
                                        </button>

                                        <textarea name="noibat_param" id="real-noibat-param" style="display:none;">{{ $config->noibat_param }}</textarea>
                                        @if ($errors->has('noibat_param')) <span class="text-danger d-block mt-1">{{ $errors->first('noibat_param') }}</span> @endif
                                    </div>

                                    <div class="form-group col-md-12 admin-builder-wrap">
                                        <div class="builder-title text-success"><i class="fas fa-layer-group"></i> 2. Thông số kỹ thuật chi tiết (Dạng lồng nhau)</div>
                                        
                                        <div id="advanced-specs-builder" class="mb-3"></div>

                                        <button type="button" id="btn-add-group" class="btn btn-success btn-sm mb-3">
                                            <i class="fas fa-folder-plus"></i> Thêm nhóm cấu hình mới
                                        </button>

                                        <textarea name="beauty_param" id="real-beauty-param" style="display:none;">{{ $config->beauty_param }}</textarea>
                                        @if ($errors->has('beauty_param')) <span class="text-danger d-block mt-1">{{ $errors->first('beauty_param') }}</span> @endif
                                    </div>

                                    <div class="form-group col-md-12">
                                        <label for="inputHeader">Mô tả chi tiết:</label>
                                        <textarea class="form-control" id="editor0" placeholder="Nhập mô tả"
                                            name="description">{{ $config->description }}</textarea>
                                        @if ($errors->has('description'))
                                            <span class="text-danger">{{ $errors->first('description') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <button type="submit" class="btn  btn-primary">Sửa</button>
                            </form>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="/templates/admin/ckeditor/ckeditor.js"></script>
    <script type="text/javascript">
        CKEDITOR.replace('editor0', {
            filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
            filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token=',
            filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
            filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token='
        });
        
        document.addEventListener('DOMContentLoaded', function() {
            // ==========================================
            // MODULE 1: XỬ LÝ THÔNG SỐ NGẮN (noibat_param)
            // ==========================================
            const shortWrapper = document.getElementById('short-specs-wrapper');
            const shortTextarea = document.getElementById('real-noibat-param');
            const btnAddShort = document.getElementById('btn-add-short');

            const syncShortSpecs = () => {
                const rows = shortWrapper.querySelectorAll('.short-spec-row');
                let html = '<div class="specs-grid">\n';
                let hasData = false;

                rows.forEach(row => {
                    const icon = row.querySelector('.s-icon').value.trim();
                    const label = row.querySelector('.s-label').value.trim();
                    const value = row.querySelector('.s-value').value.trim();
                    
                    if (label || value) {
                        hasData = true;
                        let iconHtml = '';
                        if (icon) {
                            if (icon.startsWith('<')) {
                                iconHtml = icon; 
                            } else {
                                iconHtml = `<i class="${icon} spec-icon"></i>`; 
                            }
                        }

                        html += `    <div class="spec-block">
                ${iconHtml}
                <div class="spec-info">
                    <span class="spec-label">${label}</span>
                    <span class="spec-value">${value}</span>
                </div>
            </div>\n`;
                    }
                });
                
                html += '</div>';
                shortTextarea.value = hasData ? html : '';

                const count = rows.length;
                btnAddShort.style.display = (count >= 4) ? 'none' : 'inline-block';
                shortWrapper.querySelectorAll('.btn-remove-short').forEach(btn => {
                    btn.style.display = (count <= 3) ? 'none' : 'inline-block';
                });
            };

            btnAddShort.addEventListener('click', () => {
                if (shortWrapper.querySelectorAll('.short-spec-row').length < 4) {
                    shortWrapper.insertAdjacentHTML('beforeend', `
                        <div class="builder-row short-spec-row">
                            <input type="text" class="form-control form-control-sm icon-input s-icon" placeholder="Icon/Hình">
                            <input type="text" class="form-control form-control-sm s-label" placeholder="Nhãn">
                            <input type="text" class="form-control form-control-sm s-value" placeholder="Giá trị">
                            <button type="button" class="btn btn-danger btn-sm btn-remove-short"><i class="fas fa-trash"></i></button>
                        </div>
                    `);
                    syncShortSpecs();
                }
            });

            shortWrapper.addEventListener('click', (e) => {
                if (e.target.closest('.btn-remove-short')) {
                    if (shortWrapper.querySelectorAll('.short-spec-row').length > 3) {
                        e.target.closest('.short-spec-row').remove();
                        syncShortSpecs();
                    }
                }
            });
            
            shortWrapper.addEventListener('input', syncShortSpecs);
            syncShortSpecs();


            // ==========================================
            // MODULE 2: XỬ LÝ THÔNG SỐ DÀI (beauty_param)
            // ==========================================
            const advBuilder = document.getElementById('advanced-specs-builder');
            const advTextarea = document.getElementById('real-beauty-param');
            const btnAddGroup = document.getElementById('btn-add-group');

            function parseAdvData(htmlString) {
                if (!htmlString || !htmlString.trim()) return [];
                const parser = new DOMParser();
                const doc = parser.parseFromString(htmlString, 'text/html');
                let data = [];
                doc.querySelectorAll('.accordion-item').forEach(item => {
                    const titleSpan = item.querySelector('.accordion-header span');
                    let specs = [];
                    item.querySelectorAll('.spec-row').forEach(row => {
                        const labelElem = row.querySelector('.spec-label');
                        const valueElems = row.querySelectorAll('.spec-value'); // Lấy TẤT CẢ các span.spec-value
                        let icon = '', label = '';
                        
                        if (labelElem) {
                            const iElem = labelElem.querySelector('i');
                            if (iElem) { icon = iElem.className; labelElem.removeChild(iElem); }
                            label = labelElem.textContent.replace(':', '').trim(); 
                        }
                        
                        specs.push({ 
                            icon, 
                            label, 
                            value1: valueElems.length > 0 ? valueElems[0].innerHTML.trim() : '',
                            value2: valueElems.length > 1 ? valueElems[1].innerHTML.trim() : ''
                        });
                    });
                    data.push({ title: titleSpan ? titleSpan.textContent.trim() : '', specs });
                });
                return data;
            }

            function createAdvRow(icon, label, value1, value2) {
                return `
                    <div class="builder-row adv-row">
                        <input type="text" class="form-control form-control-sm icon-input f-icon" placeholder="Icon (VD: fas fa-hdd)" value="${icon}">
                        <input type="text" class="form-control form-control-sm f-label" placeholder="Nhãn (VD: SSD)" value="${label}">
                        <input type="text" class="form-control form-control-sm f-value1" placeholder="Thông số (VD: 1TB PCIe)" value="${value1}">
                        <input type="text" class="form-control form-control-sm f-value2" placeholder="Phần 3 nếu có" value="${value2}">
                        <button type="button" class="btn btn-danger btn-sm btn-remove-adv-row" title="Xóa dòng"><i class="fas fa-times"></i></button>
                    </div>`;
            }

            function createAdvGroup(title, specs) {
                let rowsHtml = '';
                specs.forEach(s => rowsHtml += createAdvRow(s.icon, s.label, s.value1, s.value2));
                const groupDiv = document.createElement('div');
                groupDiv.className = 'builder-group';
                groupDiv.innerHTML = `
                    <div class="builder-group-header">
                        <input type="text" class="form-control font-weight-bold f-group-title" placeholder="Tên nhóm (VD: Thông tin chung)" value="${title}">
                        <button type="button" class="btn btn-outline-danger btn-sm btn-remove-group"><i class="fas fa-trash"></i> Xóa Nhóm</button>
                    </div>
                    <div class="builder-rows-container">${rowsHtml}</div>
                    <button type="button" class="btn btn-secondary btn-sm mt-2 btn-add-adv-row"><i class="fas fa-plus"></i> Thêm thông số</button>
                `;
                return groupDiv;
            }

            const syncAdvSpecs = () => {
                let html = '<div class="tab-panel active" id="specs">\n    <div class="accordion" id="specs-accordion">\n';
                let hasValidData = false;

                advBuilder.querySelectorAll('.builder-group').forEach((group, index) => {
                    const title = group.querySelector('.f-group-title').value.trim();
                    let rowsHtml = '';
                    
                    group.querySelectorAll('.adv-row').forEach(row => {
                        const icon = row.querySelector('.f-icon').value.trim();
                        const label = row.querySelector('.f-label').value.trim();
                        const val1 = row.querySelector('.f-value1').value.trim();
                        const val2 = row.querySelector('.f-value2').value.trim();
                        
                        if (label || val1 || val2) {
                            hasValidData = true; 
                            const iconHtml = icon ? `<i class="${icon}"></i> ` : '';
                            
                            // ĐÃ SỬA: Chỉ nối val1 và val2, xóa bỏ hoàn toàn val3
                            let spans = `<span class="spec-value">${val1}</span>`;
                            if (val2) spans += `\n                                <span class="spec-value">${val2}</span>`;

                            rowsHtml += `                    <div class="spec-row">
                                <span class="spec-label">${iconHtml}${label}:</span>
                                ${spans}
                            </div>\n`;
                        }
                    });

                    if (title || rowsHtml !== '') {
                        const isActive = index === 0 ? ' active' : ''; 
                        html += `        <div class="accordion-item${isActive}">
                    <div class="accordion-header">
                        <span>${title}</span>
                        <i class="fas fa-chevron-down ml-1"></i>
                    </div>
                    <div class="accordion-content">
                        <div class="accordion-inner">\n${rowsHtml}                </div>
                    </div>
                </div>\n`;
                    }
                });
                
                html += '    </div>\n</div>';
                advTextarea.value = hasValidData ? html : '';
            };

            advBuilder.addEventListener('click', (e) => {
                if (e.target.closest('.btn-add-adv-row')) {
                    e.target.closest('.builder-group').querySelector('.builder-rows-container')
                    // ĐÃ SỬA: Truyền đúng 4 tham số rỗng ('', '', '', '')
                    .insertAdjacentHTML('beforeend', createAdvRow('', '', '', ''));
                    syncAdvSpecs();
                }
                if (e.target.closest('.btn-remove-adv-row')) {
                    e.target.closest('.adv-row').remove();
                    syncAdvSpecs();
                }
                if (e.target.closest('.btn-remove-group')) {
                    if (confirm('Bạn có chắc muốn xóa nhóm này?')) {
                        e.target.closest('.builder-group').remove();
                        syncAdvSpecs();
                    }
                }
            });

            btnAddGroup.addEventListener('click', () => {
                advBuilder.appendChild(createAdvGroup('', []));
                syncAdvSpecs();
            });

            advBuilder.addEventListener('input', syncAdvSpecs);

            const advData = parseAdvData(advTextarea.value);
            advBuilder.innerHTML = ''; 
            if (advData.length === 0) {
                advBuilder.appendChild(createAdvGroup('', []));
            } else {
                advData.forEach(group => advBuilder.appendChild(createAdvGroup(group.title, group.specs)));
            }

            // ==========================================
            // MODULE 3: CHỐT CHẶN CUỐI CÙNG KHI SUBMIT
            // ==========================================
            const formConfig = document.querySelector('form'); 
            if (formConfig) {
                formConfig.addEventListener('submit', function() {
                    syncShortSpecs();
                    syncAdvSpecs();
                });
            }
        });
        </script>
@endsection