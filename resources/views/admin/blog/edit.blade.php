@extends('templates.admin.master')
@section('content')
@php
    $hasEn = isset($enTrans) && $enTrans && (trim((string) $enTrans->title) !== '' || trim((string) $enTrans->detail) !== '');
@endphp
<style>
    .be-page { font-size: 14.5px; color: #1e293b; }
    .be-page .form-control {
        border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; font-size: 14.5px; min-height: 40px; padding: 8px 12px;
    }
    .be-page .form-control:focus { border-color: #2563eb; background: #fff; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12); }
    .be-page label { font-weight: 600; font-size: 14px; color: #1e293b; }
    .be-lang-tabs { border-bottom: 2px solid #e2e8f0; margin-bottom: 18px; }
    .be-lang-tabs .nav-link {
        font-size: 15px; font-weight: 700; color: #475569; padding: 10px 20px; border: none; border-bottom: 3px solid transparent;
    }
    .be-lang-tabs .nav-link.active { color: #1d4ed8; border-bottom-color: #1d4ed8; background: #eff6ff; border-radius: 8px 8px 0 0; }
</style>

<div class="pcoded-main-container be-page">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <ul class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.blog.index') }}">Quản lý tin tức</a></li>
                            <li class="breadcrumb-item">Sửa bài viết #{{ $blog->id }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                <div class="card" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px; background: #fff; border-bottom: 1px solid #e2e8f0;">
                        <div>
                            <h4 class="mb-1 font-weight-bold text-dark">{{ $blog->title }}</h4>
                            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                <span class="badge badge-light border">ID: #{{ $blog->id }}</span>
                                @if ($hasEn)
                                    <span class="badge badge-primary" id="blogEnBadge">🇬🇧 Đã có bản Tiếng Anh (EN)</span>
                                @else
                                    <span class="badge badge-secondary" id="blogEnBadge">Chưa có bản Tiếng Anh</span>
                                @endif
                            </div>
                        </div>
                        <div class="d-flex flex-wrap" style="gap: 8px;">
                            <button type="button" class="btn btn-primary btn-sm" id="btnTranslateBlogAi" style="font-size: 13.5px; padding: 7px 14px;">
                                <i class="fas fa-magic mr-1"></i> Dịch AI sang Tiếng Anh
                            </button>
                            <a href="{{ route('admin.blog.index') }}" class="btn btn-secondary btn-sm" style="font-size: 13.5px; padding: 7px 14px;">
                                <i class="fas fa-arrow-left mr-1"></i> Quay lại danh sách
                            </a>
                        </div>
                    </div>

                    <div class="card-body">
                        @include('errors.msg')
                        <div id="blogAiAlert" class="alert d-none"></div>

                        <form action="{{ route('admin.blog.edit', $blog->id) }}" method="post" enctype="multipart/form-data">
                            @csrf

                            <ul class="nav nav-tabs be-lang-tabs" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" id="link-tab-vi" data-toggle="tab" href="#tab-vi" role="tab">
                                        🇻🇳 Nội dung Tiếng Việt (VI)
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="link-tab-en" data-toggle="tab" href="#tab-en" role="tab">
                                        🇬🇧 Nội dung Tiếng Anh (EN)
                                        @if ($hasEn)
                                            <span class="badge badge-success ml-1">✓</span>
                                        @else
                                            <span class="badge badge-warning ml-1">Trống</span>
                                        @endif
                                    </a>
                                </li>
                            </ul>

                            <div class="tab-content">
                                <!-- TAB TIẾNG VIỆT -->
                                <div class="tab-pane fade show active" id="tab-vi" role="tabpanel">
                                    <div class="form-row">
                                        <div class="form-group col-md-8">
                                            <label>Tiêu đề bài viết (*):</label>
                                            <input type="text" class="form-control" id="vi_title" name="title" value="{{ $blog->title }}" placeholder="Tiêu đề">
                                            @if ($errors->has('title'))
                                                <span class="text-danger">{{ $errors->first('title') }}</span>
                                            @endif
                                        </div>
                                        <div class="form-group col-md-2">
                                            <label>Danh mục:</label>
                                            <select class="form-control" name="category_id">
                                                @foreach ($categories as $cate)
                                                    <option value="{{ $cate->id }}" {{ $blog->category_id == $cate->id ? 'selected' : '' }}>
                                                        {{ $cate->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="form-group col-md-2">
                                            <label>Lượt xem mặc định:</label>
                                            <input type="number" class="form-control" name="count" value="{{ $blog->count }}" placeholder="Số view">
                                        </div>

                                        <div class="form-group col-md-6">
                                            <label>Header SEO (VI):</label>
                                            <textarea class="form-control" id="vi_header" rows="2" name="header" placeholder="Nhập header">{{ $blog->header }}</textarea>
                                        </div>
                                        <div class="form-group col-md-6">
                                            <label>Hình ảnh đại diện:</label>
                                            <div class="custom-file">
                                                <input type="file" accept="image/*" class="custom-file-input" id="inputGroupFile04" name="picture"
                                                    data-std-w="800" data-std-h="480" data-std-label="Ảnh đại diện bài viết">
                                                <label class="custom-file-label" for="inputGroupFile04">Chọn file mới...</label>
                                            </div>
                                            @if ($blog->picture)
                                                <img src="/upload/{{ $blog->picture }}" style="max-width: 220px; border-radius: 8px; margin-top: 8px;" onerror="this.remove()" />
                                            @endif
                                        </div>

                                        <div class="form-group col-md-12">
                                            <label>Mô tả ngắn (VI):</label>
                                            <textarea class="form-control" id="vi_description" rows="3" name="description" placeholder="Nhập mô tả">{!! $blog->description !!}</textarea>
                                        </div>
                                        <div class="form-group col-md-12">
                                            <label>Nội dung chi tiết (VI):</label>
                                            <textarea class="form-control" id="editor0" name="detail" placeholder="Nhập nội dung">{{ $blog->detail }}</textarea>
                                        </div>
                                    </div>
                                </div>

                                <!-- TAB TIẾNG ANH -->
                                <div class="tab-pane fade" id="tab-en" role="tabpanel">
                                    <div class="form-row">
                                        <div class="form-group col-md-7">
                                            <label>Title (English):</label>
                                            <input type="text" class="form-control" id="title_en" name="title_en"
                                                   value="{{ optional($enTrans)->title }}" placeholder="English article title...">
                                        </div>
                                        <div class="form-group col-md-5">
                                            <label>Slug (English - tự tạo nếu để trống):</label>
                                            <input type="text" class="form-control" id="slug_en" name="slug_en"
                                                   value="{{ optional($enTrans)->slug }}" placeholder="english-article-slug">
                                        </div>
                                        <div class="form-group col-md-12">
                                            <label>SEO Header (English):</label>
                                            <textarea class="form-control" id="header_en" rows="2" name="header_en"
                                                      placeholder="English SEO header...">{{ optional($enTrans)->header }}</textarea>
                                        </div>
                                        <div class="form-group col-md-12">
                                            <label>Short Description (English):</label>
                                            <textarea class="form-control" id="description_en" rows="3" name="description_en"
                                                      placeholder="English short summary...">{{ optional($enTrans)->description }}</textarea>
                                        </div>
                                        <div class="form-group col-md-12">
                                            <label>Article Content (English):</label>
                                            <textarea class="form-control" id="editor_en" name="detail_en"
                                                      placeholder="English article HTML content...">{{ optional($enTrans)->detail }}</textarea>
                                        </div>
                                        <div class="form-group col-md-12">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="is_locked_en" name="is_locked_en" value="1"
                                                       {{ optional($enTrans)->is_locked ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="is_locked_en">
                                                    Khóa bản dịch thủ công (không cho Cron AI tự động ghi đè)
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3 pt-3 border-top text-right">
                                <button type="submit" class="btn btn-success font-weight-bold" style="padding: 9px 24px; font-size: 14.5px;">
                                    <i class="fas fa-save mr-1"></i> Lưu bài viết (VI &amp; EN)
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/templates/admin/ckeditor/ckeditor.js"></script>
<script type="text/javascript">
    var ckOpts = {
        filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
        filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token=',
        filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
        filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token='
    };
    CKEDITOR.replace('editor0', ckOpts);
    CKEDITOR.replace('editor_en', ckOpts);

    $(function() {
        if (window.location.hash === '#tab-en') {
            $('#link-tab-en').tab('show');
        }

        $('#btnTranslateBlogAi').on('click', function() {
            var $btn = $(this);
            var $alert = $('#blogAiAlert');
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Đang dịch AI...');
            $alert.addClass('d-none').removeClass('alert-success alert-danger');

            var viDetail = CKEDITOR.instances.editor0 ? CKEDITOR.instances.editor0.getData() : $('#editor0').val();

            $.ajax({
                url: "{{ route('admin.blog.translate_ai', $blog->id) }}",
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    title: $('#vi_title').val(),
                    header: $('#vi_header').val(),
                    description: $('#vi_description').val(),
                    detail: viDetail
                },
                success: function(res) {
                    $btn.prop('disabled', false).html('<i class="fas fa-magic mr-1"></i> Dịch AI sang Tiếng Anh');
                    if (res && res.success && res.data) {
                        $('#title_en').val(res.data.title || '');
                        $('#slug_en').val(res.data.slug || '');
                        $('#header_en').val(res.data.header || '');
                        $('#description_en').val(res.data.description || '');
                        if (CKEDITOR.instances.editor_en) {
                            CKEDITOR.instances.editor_en.setData(res.data.detail || '');
                        } else {
                            $('#editor_en').val(res.data.detail || '');
                        }
                        $('#blogEnBadge').removeClass('badge-secondary').addClass('badge-primary').text('🇬🇧 Đã có bản Tiếng Anh (EN)');
                        $('#link-tab-en').tab('show');
                        $alert.removeClass('d-none').addClass('alert-success').text(res.message);
                    } else {
                        $alert.removeClass('d-none').addClass('alert-danger').text((res && res.message) || 'Không thể dịch AI.');
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false).html('<i class="fas fa-magic mr-1"></i> Dịch AI sang Tiếng Anh');
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Lỗi kết nối dịch AI.';
                    $alert.removeClass('d-none').addClass('alert-danger').text(msg);
                }
            });
        });
    });
</script>
@endsection
