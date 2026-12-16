@extends('templates.admin.master')
@section('content')
    <!-- [ Main Content ] start -->
    <div class="pcoded-main-container">
        <div class="pcoded-content">
            <!-- [ breadcrumb ] start -->
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <div class="page-header-title">
                                <h5 class="m-b-10">Quản lý cây danh mục câu hỏi & điều khoản</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.policy.index') }}">Quản lý câu hỏi & điều khoản</a></li>
                                <li class="breadcrumb-item">Thêm mới danh mục</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5>Thêm danh mục Chính sách / FAQ (Hỗ trợ phân cấp Cha - Con & Tiếng Anh)</h5>
                        </div>
                        <div class="card-body">
                            @include('errors.msg')
                            <form action="{{ route('admin.policy.getAdd') }}" method="post" enctype="multipart/form-data">
                                @csrf

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label class="font-weight-bold">Thuộc danh mục cha (Cây phân cấp):</label>
                                        <select class="form-control" name="parent_id">
                                            <option value="0">-- Danh mục gốc (Cấp 1) --</option>
                                            @if(isset($parentCategories))
                                                @foreach($parentCategories as $parent)
                                                    <option value="{{ $parent->id }}" {{ old('parent_id') == $parent->id ? 'selected' : '' }}>
                                                        📁 {{ $parent->name }}{{ !empty($parent->name_en) ? ' (' . $parent->name_en . ')' : '' }}
                                                    </option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>

                                    <div class="form-group col-md-3">
                                        <label class="font-weight-bold" for="position">Số thứ tự hiển thị:</label>
                                        <input type="number" class="form-control" id="position" placeholder="VD: 1"
                                            name="position" value="{{ old('position', 1) }}">
                                    </div>

                                    <div class="form-group col-md-3">
                                        <label class="font-weight-bold text-primary">Hiển thị trên Menu Tiếng Anh:</label>
                                        <select class="form-control" name="is_en">
                                            <option value="1" {{ old('is_en', 1) == 1 ? 'selected' : '' }}>Hiện cả Tiếng Anh (EN)</option>
                                            <option value="0" {{ old('is_en') == '0' ? 'selected' : '' }}>Ẩn bên Tiếng Anh (Chỉ hiện VI)</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mt-2">
                                    <!-- CỘT TIẾNG VIỆT -->
                                    <div class="col-md-6">
                                        <div class="p-3 rounded h-100" style="background:#f8fafc; border:1px solid #e2e8f0;">
                                            <h6 class="font-weight-bold mb-3">🇻🇳 Thông tin Tiếng Việt (*)</h6>
                                            <div class="form-group">
                                                <label class="font-weight-bold">Tên danh mục (Tiếng Việt) (*):</label>
                                                <input type="text" class="form-control" id="cat_name_vi" placeholder="VD: Bảo hành, đổi trả"
                                                    name="name" value="{{ old('name') }}">
                                                @if ($errors->has('name'))
                                                    <span class="text-danger">{{ $errors->first('name') }}</span>
                                                @endif
                                            </div>

                                            <div class="form-group">
                                                <label class="font-weight-bold">Slug Tiếng Việt (để trống tự tạo):</label>
                                                <input type="text" class="form-control" name="slug" placeholder="VD: bao-hanh-doi-tra"
                                                    value="{{ old('slug') }}">
                                            </div>

                                            <div class="form-group mb-0">
                                                <label class="font-weight-bold">Link điều hướng riêng Tiếng Việt (nếu có):</label>
                                                <input type="text" class="form-control" name="link" placeholder="VD: /lien-he (để trống nếu là danh mục bài viết)"
                                                    value="{{ old('link') }}">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- CỘT TIẾNG ANH -->
                                    <div class="col-md-6 mt-3 mt-md-0">
                                        <div class="p-3 rounded h-100" style="background:#f0f7ff; border:1px solid #bfdbfe;">
                                            <h6 class="font-weight-bold text-primary mb-3">🇬🇧 Thông tin Tiếng Anh (English)</h6>
                                            <div class="form-group">
                                                <label class="font-weight-bold">English Category Name:</label>
                                                <input type="text" class="form-control" id="cat_name_en" placeholder="Ex: Warranty & Return Policy"
                                                    name="name_en" value="{{ old('name_en') }}">
                                            </div>

                                            <div class="form-group">
                                                <label class="font-weight-bold">English Slug (để trống tự tạo từ tên EN):</label>
                                                <input type="text" class="form-control" name="slug_en" placeholder="Ex: warranty-return-policy"
                                                    value="{{ old('slug_en') }}">
                                            </div>

                                            <div class="form-group mb-0">
                                                <label class="font-weight-bold">Custom Link Tiếng Anh (nếu có):</label>
                                                <input type="text" class="form-control" name="link_en" placeholder="Ex: /en/faq/contact-us (hoặc để trống)"
                                                    value="{{ old('link_en') }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="px-5 btn mt-4 btn-primary"><i class="feather icon-save"></i> Thêm danh mục</button>
                                <a href="{{ route('admin.policy.index') }}" class="px-4 btn mt-4 btn-secondary ml-2">Quay lại</a>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
