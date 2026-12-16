@extends('templates.admin.master')
@section('content')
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
                            <li class="breadcrumb-item">Thêm bài viết mới</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                <div class="card" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                    <div class="card-header d-flex align-items-center justify-content-between" style="background: #fff; border-bottom: 1px solid #e2e8f0;">
                        <h4 class="mb-0 font-weight-bold text-dark">Thêm bài viết tin tức (VI / EN)</h4>
                        <a href="{{ route('admin.blog.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Quay lại
                        </a>
                    </div>
                    <div class="card-body">
                        @include('errors.msg')
                        <form action="{{ route('admin.blog.add') }}" method="post" enctype="multipart/form-data">
                            @csrf

                            <ul class="nav nav-tabs be-lang-tabs" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" data-toggle="tab" href="#tab-vi" role="tab">🇻🇳 Nội dung Tiếng Việt (VI)</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" data-toggle="tab" href="#tab-en" role="tab">🇬🇧 Nội dung Tiếng Anh (EN)</a>
                                </li>
                            </ul>

                            <div class="tab-content">
                                <div class="tab-pane fade show active" id="tab-vi" role="tabpanel">
                                    <div class="form-row">
                                        <div class="form-group col-md-8">
                                            <label>Tiêu đề bài viết (*):</label>
                                            <input type="text" class="form-control" name="title" value="{{ old('title') }}" placeholder="Nhập tiêu đề bài viết">
                                            @if ($errors->has('title'))
                                                <span class="text-danger">{{ $errors->first('title') }}</span>
                                            @endif
                                        </div>
                                        <div class="form-group col-md-2">
                                            <label>Danh mục:</label>
                                            <select class="form-control" name="category_id">
                                                @foreach ($categories as $cate)
                                                    <option value="{{ $cate->id }}" {{ old('category_id') == $cate->id ? 'selected' : '' }}>{{ $cate->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="form-group col-md-2">
                                            <label>Số view mặc định:</label>
                                            <input type="number" class="form-control" name="count" value="{{ old('count') }}" placeholder="Số view">
                                        </div>
                                        <div class="form-group col-md-6">
                                            <label>Header SEO (VI):</label>
                                            <textarea class="form-control" rows="2" name="header" placeholder="Nhập header">{{ old('header') }}</textarea>
                                        </div>
                                        <div class="form-group col-md-6">
                                            <label>Hình ảnh đại diện:</label>
                                            <div class="custom-file">
                                                <input type="file" accept="image/*" class="custom-file-input" id="inputGroupFile04" name="picture"
                                                    data-std-w="800" data-std-h="480" data-std-label="Ảnh đại diện bài viết">
                                                <label class="custom-file-label" for="inputGroupFile04">Chọn file</label>
                                            </div>
                                        </div>
                                        <div class="form-group col-md-12">
                                            <label>Mô tả ngắn (VI):</label>
                                            <textarea class="form-control" rows="3" name="description" placeholder="Nhập mô tả">{{ old('description') }}</textarea>
                                        </div>
                                        <div class="form-group col-md-12">
                                            <label>Nội dung chi tiết (VI):</label>
                                            <textarea class="form-control" id="editor0" name="detail" placeholder="Nhập nội dung">{{ old('detail') }}</textarea>
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="tab-en" role="tabpanel">
                                    <div class="form-row">
                                        <div class="form-group col-md-7">
                                            <label>Title (English):</label>
                                            <input type="text" class="form-control" name="title_en" value="{{ old('title_en') }}" placeholder="English article title...">
                                        </div>
                                        <div class="form-group col-md-5">
                                            <label>Slug (English - tự tạo nếu để trống):</label>
                                            <input type="text" class="form-control" name="slug_en" value="{{ old('slug_en') }}" placeholder="english-article-slug">
                                        </div>
                                        <div class="form-group col-md-12">
                                            <label>SEO Header (English):</label>
                                            <textarea class="form-control" rows="2" name="header_en" placeholder="English SEO header...">{{ old('header_en') }}</textarea>
                                        </div>
                                        <div class="form-group col-md-12">
                                            <label>Short Description (English):</label>
                                            <textarea class="form-control" rows="3" name="description_en" placeholder="English short summary...">{{ old('description_en') }}</textarea>
                                        </div>
                                        <div class="form-group col-md-12">
                                            <label>Article Content (English):</label>
                                            <textarea class="form-control" id="editor_en" name="detail_en" placeholder="English article HTML...">{{ old('detail_en') }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3 pt-3 border-top text-right">
                                <button type="submit" class="btn btn-success font-weight-bold" style="padding: 9px 24px;">
                                    <i class="fas fa-plus-circle mr-1"></i> Đăng bài viết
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
</script>
@endsection
