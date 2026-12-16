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
                                <h5 class="m-b-10">Chi tiết trang</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.category.index') }}">Quản lý danh mục</a></li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.category.page') }}">Quản lý trang/đường dẫn</a></li>
                                <li class="breadcrumb-item">Sửa danh mục/trang</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <!-- [ breadcrumb ] end -->
            <!-- [ Main Content ] start -->
            <div class="row">
                <!-- [ sample-page ] start -->
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h4>{{ $category->name }}</h4>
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
                        <div class="card-body card-main">
                            @include('errors.msg')
                            @include('errors.toast')
                            <div class="container-xl">
                                <div class="row">
                                    {{-- Thông tin chung của trang --}}
                                    <div class="col-12 p-0" id="infoPage">
                                        <div class="container p-0">
                                            <div id="accordion">
                                                <div class="card">
                                                    <div class="card-header" id="heading">
                                                        <h5 class="mb-0">
                                                            <button class="btn btn-link btn-collapse" data-toggle="collapse"
                                                                data-target="#collapse" aria-expanded="false"
                                                                aria-controls="collapse"> <i class="fa fa-map"
                                                                    aria-hidden="false"></i>
                                                                Sửa thông tin trang
                                                            </button>
                                                        </h5>
                                                    </div>

                                                    <div id="collapse"
                                                        class="collapse {{ Session::has('infoPage') ? 'show' : '' }}"
                                                        aria-labelledby="heading" data-parent="#accordion">
                                                        <div class="card-body">
                                                            <form
                                                                action="{{ route('admin.category.edit', $category->id) }}"
                                                                method="post" enctype="multipart/form-data">
                                                                @csrf
                                                                <div class="form-row">
                                                                    <div class="form-group col-md-12 fill">
                                                                        <label class="font-weight-bold"
                                                                            for="inputEmail4">Tên trang</label>
                                                                        <input type="text" class="form-control" name="name"
                                                                            placeholder="Tên trang..."
                                                                            value="{{ $category->name }}">
                                                                        @if ($errors->has('name'))
                                                                            <span
                                                                                class="text-danger">{{ $errors->first('name') }}</span>
                                                                        @endif
                                                                    </div>
                                                                </div>

                                                                <div class="form-row">
                                                                    <div class="form-group col-md-12 fill">
                                                                        <label class="font-weight-bold"
                                                                            for="inputEmail4">Đường dẫn trang</label>
                                                                        <div class="d-flex wp-link-url">
                                                                            <div class="link-url">
                                                                                <span>Đường dẫn
                                                                                    tĩnh:</span><span>
                                                                                    
                                                                                    {{ env('APP_URL').$category->type.'-' }}
                                                                                    
                                                                                </span>
                                                                            </div><input type="text" class="d-block"
                                                                                name="slug" placeholder="Đường dẫn.."
                                                                                value="{{ $category->slug }}">
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                <div class="form-row">
                                                                    <div class="form-group col-md-12 fill">
                                                                        <label class="font-weight-bold"
                                                                            for="icon">Icon</label>
                                                                        <p class="form-text text-muted">Icon được lấy tại <a
                                                                                href="https://fontawesome.com/icons?d=gallery"
                                                                                target="_blank">trang web này</a> với định
                                                                            dạng
                                                                            <code>&lt;i class="fas
                                                                                fa-phone-laptop"&gt;&lt;/i&gt;</code>
                                                                        </p>
                                                                        <input type="text" class="form-control" name="icon"
                                                                            placeholder="Icon..."
                                                                            value="{{ $category->icon }}" id="icon">
                                                                        @if ($errors->has('icon'))
                                                                            <span
                                                                                class="text-danger">{{ $errors->first('name') }}</span>
                                                                        @endif
                                                                    </div>
                                                                </div>

                                                                {{-- title --}}
                                                                <div class="form-row">
                                                                    <div class="form-group col-md-12 fill">
                                                                        <label class="font-weight-bold">Tiêu đề section
                                                                            1</label>
                                                                        <input type="text" class="form-control"
                                                                            name="title_section_1"
                                                                            placeholder="Vd: Laptop khuyến mãi"
                                                                            value="{{ $category->title_section_1 }}">
                                                                    </div>
                                                                </div>

                                                                {{-- image --}}
                                                                <div class="form-row ">
                                                                    <div class="form-group col-md-6 fill">
                                                                        <label class="font-weight-bold"
                                                                            for="header_banner">Banner đầu trang
                                                                            (1351x356)</label>
                                                                        <input type="file" accept="image/*" class="form-control" name="image"
                                                                            data-std-w="1351" data-std-h="356" data-std-label="Banner đầu trang danh mục"
                                                                            placeholder="Chọn hình ảnh" id="header_banner">
                                                                        <img width="100%"
                                                                            src="/upload/{{ $category->image }}">
                                                                    </div>
                                                                    <div class="form-group col-md-6 fill">
                                                                        <label class="font-weight-bold"
                                                                            for="inputEmail">Link banner đầu trang</label>
                                                                        <input type="text" class="form-control" name="link_image"
                                                                            placeholder="Link banner đầu trang" value="{{ $category->link_image }}">
                                                                    </div>
                                                                </div>

                                                                {{-- image --}}
                                                                <div class="form-row ">
                                                                    <div class="form-group col-md-12 fill">
                                                                        <label class="font-weight-bold"
                                                                            for="inputEmail">Slide đầu trang - tải được nhiều ảnh 1 lúc(thay thế banner)
                                                                            (1351x356)</label>
                                                                        <input type="file" accept="image/*" class="form-control" name="picture[]"
                                                                            data-std-w="1351" data-std-h="356" data-std-label="Slide đầu trang danh mục"
                                                                            placeholder="Chọn hình ảnh slide" multiple>
                                                                        @if($category->picture->where('keyword', 'slide')->count())
                                                                        <div class="row">
                                                                        @foreach($category->picture->where('keyword', 'slide') as $picture)
                                                                            <div class="col-md-4 mb-3">
                                                                                <div class="p-2 border rounded bg-light h-100">
                                                                                    <small class="font-weight-bold d-block mb-1 text-dark">🖥️ Desktop:</small>
                                                                                    <img width="100%" src="/upload/{{ $picture->url }}" class="rounded mb-1">
                                                                                    <a href="{{ route('admin.category.deletePicture', $picture->id) }}" class="btn btn-danger btn-sm"><i class="fas fa-times"></i> Xoá</a>
                                                                                    <input type="text" class="form-control form-control-sm mt-1" name="link_slide[{{ $picture->id }}]" value="{{ $picture->link }}" placeholder="Link slide đầu trang">
                                                                                    <input type="number" class="form-control form-control-sm mt-1" name="position[{{ $picture->id }}]" value="{{ $picture->position }}" placeholder="Thứ tự hiển thị tăng dần">
                                                                                    <div class="mt-2 pt-2 border-top">
                                                                                        <small class="font-weight-bold d-block text-success mb-1">📱 Ảnh Mobile thay thế (nếu có):</small>
                                                                                        <input type="file" accept="image/*" class="form-control-file" name="picture_mobile[{{ $picture->id }}]" style="font-size: 12px;">
                                                                                        @if(!empty($picture->url_mobile))
                                                                                            <img width="100%" src="/upload/{{ $picture->url_mobile }}" class="rounded mt-1 border border-success" style="max-height: 90px; object-fit: cover;">
                                                                                            <a href="{{ route('admin.category.deletePictureMobile', $picture->id) }}" class="btn btn-outline-danger btn-sm mt-1 py-0 px-2" style="font-size: 11.5px;">Xoá ảnh Mobile</a>
                                                                                        @else
                                                                                            <small class="text-muted d-block mt-1">Trống = Mobile dùng ảnh Desktop</small>
                                                                                        @endif
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        @endforeach
                                                                        </div>
                                                                        @endif
                                                                    </div>
                                                                </div>


                                                                {{-- image_cate --}}
                                                                <div class="form-row ">
                                                                    <div class="form-group col-md-12 fill mt-4">
                                                                        <label class="font-weight-bold"
                                                                            for="inputEmail2">Hình đại diện nhỏ
                                                                            (500x500)</label>
                                                                        <input type="file" accept="image/*" class="form-control"
                                                                            data-std-w="500" data-std-h="500" data-std-label="Hình đại diện nhỏ danh mục"
                                                                            name="image_cate" placeholder="Chọn hình ảnh">
                                                                        <img style="max-width: 300px" width="100%"
                                                                            src="/upload/{{ $category->image_cate }}">
                                                                    </div>
                                                                </div>

                                                                {{-- image_logo --}}
                                                                <div class="form-row">
                                                                        <div class="row col-md-12 mt-2">
                                                                            <div class="form-group col-md-6 fill">
                                                                                @php
                                                                                    $isBrandLogoCat = (int) ($category->parent_id ?? 0) === 7;
                                                                                @endphp
                                                                                <label class="font-weight-bold"
                                                                                    for="inputEmail4">{{ $isBrandLogoCat ? 'Logo hãng sản xuất (240x80)' : 'Banner cuối trang (1200x140)' }}</label>
                                                                                <input type="file" accept="image/*" class="form-control"
                                                                                    data-std-w="{{ $isBrandLogoCat ? 240 : 1200 }}"
                                                                                    data-std-h="{{ $isBrandLogoCat ? 80 : 140 }}"
                                                                                    data-std-label="{{ $isBrandLogoCat ? 'Logo hãng sản xuất' : 'Banner cuối trang danh mục' }}"
                                                                                    name="image_logo"
                                                                                    placeholder="Chọn hình ảnh">
                                                                                <img width="100%"
                                                                                    src="/upload/{{ $category->image_logo }}">
                                                                            </div>
                                                                            <div class="form-group col-md-6 fill">
                                                                                <label class="font-weight-bold"
                                                                                    for="inputEmail">Link banner cuối trang</label>
                                                                                <input type="text" class="form-control" name="link_image_logo"
                                                                                    placeholder="Link banner cuối trang" value="{{ $category->link_image_logo }}">
                                                                            </div>
                                                                    </div>

                                                                    <div class="form-group col-md-12">
                                                                        <label class="font-weight-bold"
                                                                            for="exampleFormControlTextarea1">Mô tả văn bản
                                                                            đầu
                                                                            trang </label>
                                                                        <textarea class="form-control"
                                                                            id="editor0" rows="4"
                                                                            name="header_content">{{ $category->header_content }}</textarea>
                                                                        <div class="custom-control custom-switch">
                                                                            @if ($category->header_active)
                                                                                <input type="checkbox"
                                                                                    class="custom-control-input"
                                                                                    id="customswitch5" name="header_active"
                                                                                    checked>
                                                                            @else
                                                                                <input type="checkbox"
                                                                                    class="custom-control-input"
                                                                                    id="customswitch5" name="header_active">
                                                                            @endif
                                                                            <label class="custom-control-label"
                                                                                for="customswitch5">Hiển thị</label>
                                                                        </div>
                                                                    </div>

                                                                    <div class="form-group col-md-12">
                                                                        <label class="font-weight-bold"
                                                                            for="exampleFormControlTextarea1">Bài viết dài</label>
                                                                        <textarea class="form-control"
                                                                            id="editor2" rows="4"
                                                                            name="content">{{ $category->content }}</textarea>
                                                                    </div>

                                                                    {{-- list laptop html --}}
                                                                    <div class="form-group col-md-12">
                                                                        <label class="font-weight-bold"
                                                                            for="list_laptop_html">Danh sách
                                                                            dòng laptop trang</label>
                                                                        <div class="mb-2">
                                                                            <span>Ví dụ:</span>
                                                                            &lt;a href="link" class="item"&gt;&lt;img
                                                                            src="Đường dẫn ảnh..."
                                                                            class="thumb"&gt;&lt;span&gt;
                                                                            Tên Dòng Máy &lt;/span&gt;&lt;/a&gt;

                                                                        </div>
                                                                        <textarea class="form-control" id="editor1"
                                                                            rows="4"
                                                                            name="list_laptop_html">{{ $category->list_laptop_html }}</textarea>
                                                                    </div>
                                                                    <button type="submit" class="btn  btn-primary">Cập
                                                                        nhật</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    {{-- Thông tin chung của trang --}}

                                    <div class="col-12 p-0"">
                                                <div class=" container p-0">
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingSEO">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse" data-toggle="collapse"
                                                            data-target="#collapseSEO" aria-expanded="false"
                                                            aria-controls="collapseSEO"> <i class="fa fa-map"
                                                                aria-hidden="false"></i>
                                                            Sửa thông tin SEO trang
                                                        </button>
                                                    </h5>
                                                </div>

                                                <div id="collapseSEO"
                                                    class="collapse {{ Session::has('infoPage') ? 'show' : '' }}"
                                                    aria-labelledby="headingSEO" data-parent="#accordion">
                                                    <div class="card-body">
                                                        <form
                                                            action="{{ route('admin.category.editSeo', $category->id) }}"
                                                            method="post" enctype="multipart/form-data">
                                                            @csrf
                                                            <div class="form-row">
                                                                <div class="form-group col-md-12 fill">
                                                                    <label class="font-weight-bold" for="inputEmail4">Tiêu
                                                                        đề SEO</label>
                                                                    <input type="text" class="form-control" name="title_seo"
                                                                        placeholder="Tên trang..."
                                                                        value="{{ $category->title_seo }}">
                                                                    @if ($errors->has('title_seo'))
                                                                        <span
                                                                            class="text-danger">{{ $errors->first('title_seo') }}</span>
                                                                    @endif
                                                                </div>

                                                                <div class="form-group col-md-12">
                                                                    <label class="font-weight-bold"
                                                                        for="exampleFormControl1">Mô tả SEO </label>
                                                                    <textarea class="form-control" id="exampleFormControl1"
                                                                        rows="4"
                                                                        name="description_seo">{{ $category->description_seo }}</textarea>

                                                                </div>

                                                                <button type="submit" class="btn  btn-primary">Cập
                                                                    nhật</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                @if (($category->type == 0 && $category->parent_id == 0) || $category->active == 1)
                                    {{-- Danh sách sản phẩm đầu tiên
                                    <div class="col-12 p-0" id="param">
                                        <div class="container p-0">
                                            <div id="accordion">
                                                <div class="card">
                                                    <div class="card-header" id="headingSEO">
                                                        <h5 class="mb-0">
                                                            <button class="btn btn-link btn-collapse" data-toggle="collapse"
                                                                data-target="#collapseParam" aria-expanded="false"
                                                                aria-controls="collapseParam"> <i class="fa fa-map"
                                                                    aria-hidden="false"></i>
                                                                Danh sách sản phẩm đầu tiên
                                                            </button>
                                                        </h5>
                                                    </div>

                                                    <div id="collapseParam"
                                                        class="collapse {{ Session::has('parameter') ? 'show' : '' }}"
                                                        aria-labelledby="headingSEO" data-parent="#accordion">
                                                        <div class="card-body">
                                                            <form method="post"
                                                                action="{{ route('admin.category.slide-product', $category->id) }}">
                                                                @csrf
                                                                <div class="alert alert-info py-2 px-3 mb-3" style="font-size: 13px;">
                                                                    <i class="fas fa-info-circle mr-1"></i>
                                                                    <strong>Mẹo lọc tham số:</strong> Chỉ cần tích vào <strong>nhóm cha</strong> (vd: <em>Sạc laptop</em>) để tự động lấy toàn bộ sản phẩm thuộc các mục con bên dưới. Nếu tích nhiều mục con trong cùng 1 nhóm, hệ thống tự động gộp theo logic <strong>HOẶC</strong> (lấy sản phẩm khớp bất kỳ mục nào được tích).
                                                                </div>
                                                                <div class="form-group">
                                                                    <div class="row">
                                                                        @foreach ($parameters->filter(function ($param) use ($category) { return strpos((string) $param->type, (string) $category->type) !== false; }) as $param)
                                                                        @php $checked = '' @endphp
                                                                            <div class="col-md-4">
                                                                                @foreach ($category->parameter()->wherePivot('section', 1)->get() as $para)
                                                                                    @if ($para->id == $param->id)
                                                                                        @php
                                                                                            $checked = 'checked';
                                                                                        @endphp
                                                                                    @endif
                                                                                @endforeach

                                                                                    <input {{ $checked }}
                                                                                        type="checkbox"
                                                                                        name="parameter_id_{{ $param->id }}[]"
                                                                                        value="{{ $param->id }}" />
                                                                                <label class="font-weight-bold">{{ $param->name }}</label>
                                                                                @foreach ($param->child as $child)
                                                                                    @php $check = ''; @endphp
                                                                                    @foreach ($category->parameter()->wherePivot('section', 1)->get() as $para)
                                                                                        @if ($para->id == $child->id)
                                                                                            @php
                                                                                                $check = 'checked';
                                                                                            @endphp
                                                                                        @endif
                                                                                    @endforeach
                                                                                    @if ($param->slug_name == 'sap-xep-thu-tu' || $param->slug_name == 'sap-xep-theo' || $param->slug_name == 'gioi-han')
                                                                                        <div class="form-group ml-3">
                                                                                            <input {{ $check }}
                                                                                                type="radio"
                                                                                                name="parameter_id_{{ $param->id }}"
                                                                                                value="{{ $child->id }}" />
                                                                                            <label>{{ $child->value }}</label>
                                                                                        </div>
                                                                                    @else
                                                                                        <div class="form-group ml-3">
                                                                                            <input {{ $check }}
                                                                                                type="checkbox"
                                                                                                name="parameter_id_{{ $param->id }}[]"
                                                                                                onchange="return showChild({{ $child->id }})"
                                                                                                id="input_{{ $child->id }}"
                                                                                                value="{{ $child->id }}" />
                                                                                            <label>{{ $child->value }}</label>
                                                                                        </div>
                                                                                        @if ($child->child->count())
                                                                                            @foreach ($child->child as $item)
                                                                                                @php $checks = ''; @endphp
                                                                                                @foreach ($category->parameter()->wherePivot('section', 1)->get()
        as $para)
                                                                                                    @if ($para->id == $item->id)
                                                                                                        @php
                                                                                                            $checks = 'checked';
                                                                                                        @endphp
                                                                                                    @endif
                                                                                                @endforeach
                                                                                                <div
                                                                                                    class="form-group ml-4 {{ $check ? '' : 'd-none' }} {{ $child->id }}">
                                                                                                    <input
                                                                                                        {{ $checks }}
                                                                                                        type="checkbox"
                                                                                                        name="parameter_id_{{ $item->id }}[]"
                                                                                                        onchange="return showChild({{ $item->id }})"
                                                                                                        id="input_{{ $item->id }}"
                                                                                                        value="{{ $item->id }}" />
                                                                                                    <label>{{ $item->value }}</label>
                                                                                                </div>
                                                                                                @if ($item->child->count())
                                                                                                    @foreach ($item->child as $childred)
                                                                                                        @php
                                                                                                            $checkss = '';
                                                                                                        @endphp
                                                                                                        @foreach ($category->parameter()->wherePivot('section', 1)->get()
        as $para)
                                                                                                            @if ($para->id == $childred->id)
                                                                                                                @php
                                                                                                                    $checkss = 'checked';
                                                                                                                @endphp
                                                                                                            @endif
                                                                                                        @endforeach
                                                                                                        <div
                                                                                                            class="form-group ml-5 {{ $checks ? '' : 'd-none' }} {{ $item->id }}">
                                                                                                            <input
                                                                                                                {{ $checkss }}
                                                                                                                type="checkbox"
                                                                                                                name="parameter_id_{{ $childred->id }}[]"
                                                                                                                value="{{ $childred->id }}" />
                                                                                                            <label>
                                                                                                                {{ $childred->value }}</label>
                                                                                                        </div>

                                                                                                    @endforeach

                                                                                                @endif
                                                                                            @endforeach

                                                                                        @endif
                                                                                    @endif
                                                                                @endforeach
                                                                            </div>
                                                                        @endforeach
                                                                        <div class="col-md-12 text-center">
                                                                            <button type="submit"
                                                                                class="tbn-mausp btn btn-primary"><i
                                                                                    class="fas fa-plus-circle"></i> Thêm
                                                                            </button>
                                                                        </div>
                                                                    </div>

                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div> --}}

                                    {{-- Danh sách sản phẩm 2 --}}
                                    <div class="col-12 p-0" id="listPro2">
                                        <div class="container p-0">
                                            <div id="accordion">
                                                <div class="card">
                                                    <div class="card-header" id="headingSEO">
                                                        <h5 class="mb-0">
                                                            <button class="btn btn-link btn-collapse" data-toggle="collapse"
                                                                data-target="#collapselistPro2" aria-expanded="false"
                                                                aria-controls="collapselistPro2">
                                                                <i class="fa fa-map" aria-hidden="false"></i>
                                                                Danh sách sản phẩm sau
                                                            </button>
                                                        </h5>
                                                    </div>

                                                    <div id="collapselistPro2"
                                                        class="collapse {{ Session::has('color') ? 'show' : '' }}"
                                                        aria-labelledby="headingSEO" data-parent="#accordion">
                                                        <div class="card-body">
                                                            <form method="post"
                                                                action="{{ route('admin.category.list-product', $category->id) }}">
                                                                @csrf
                                                                <div class="alert alert-info py-2 px-3 mb-3" style="font-size: 13px;">
                                                                    <i class="fas fa-info-circle mr-1"></i>
                                                                    <strong>Mẹo lọc tham số:</strong> Chỉ cần tích vào <strong>nhóm cha</strong> (vd: <em>Sạc laptop</em>) để tự động lấy toàn bộ sản phẩm thuộc các mục con bên dưới. Nếu tích nhiều mục con trong cùng 1 nhóm, hệ thống tự động gộp theo logic <strong>HOẶC</strong> (lấy sản phẩm khớp bất kỳ mục nào được tích).
                                                                </div>
                                                                <div class="form-group">
                                                                    <div class="row">
                                                                        @foreach ($parameters->filter(function ($param) use ($category) { return strpos((string) $param->type, (string) $category->type) !== false; }) as $param)
                                                                            @php $checked = '' @endphp
                                                                            <div class="col-md-4">
                                                                                @foreach ($category->parameter()->wherePivot('section', 2)->get() as $para)
                                                                                    @if ($para->id == $param->id)
                                                                                        @php $checked = 'checked'; @endphp
                                                                                    @endif
                                                                                @endforeach

                                                                                {{-- TẦNG 1: CHA GỐC --}}
                                                                                <input {{ $checked }}
                                                                                    type="checkbox"
                                                                                    name="parameter_id_{{ $param->id }}[]"
                                                                                    value="{{ $param->id }}"
                                                                                    class="param-checkbox"
                                                                                    data-id="{{ $param->id }}" />

                                                                                <label class="font-weight-bold">{{ $param->name }}</label>

                                                                                @foreach ($param->child as $childs)
                                                                                    @php $checked = ''; @endphp
                                                                                    @foreach ($category->parameter()->wherePivot('section', 2)->get() as $para)
                                                                                        @if ($para->id == $childs->id)
                                                                                            @php $checked = 'checked'; @endphp
                                                                                        @endif
                                                                                    @endforeach

                                                                                    @if ($param->slug_name == 'sap-xep-thu-tu' || $param->slug_name == 'sap-xep-theo' || $param->slug_name == 'gioi-han' || $param->slug_name == 'flash_sale')
                                                                                        <div class="form-group ml-4">
                                                                                            <input {{ $checked }}
                                                                                                type="radio"
                                                                                                name="parameter_id_{{ $param->id }}"
                                                                                                value="{{ $childs->id }}" />
                                                                                            <label>{{ $childs->value }}</label>
                                                                                        </div>
                                                                                    @else
                                                                                        {{-- TẦNG 2: CON --}}
                                                                                        <div class="form-group ml-4">
                                                                                            <input {{ $checked }}
                                                                                                type="checkbox"
                                                                                                name="parameter_id_{{ $param->id }}[]"
                                                                                                value="{{ $childs->id }}"
                                                                                                onchange="return showChildSecond({{ $childs->id }})"
                                                                                                id="input_{{ $childs->id }}second"
                                                                                                class="param-checkbox"
                                                                                                data-id="{{ $childs->id }}"
                                                                                                data-parent="{{ $param->id }}" />
                                                                                            <label>{{ $childs->value }}</label>
                                                                                        </div>

                                                                                        @if ($childs->child->count())
                                                                                            @foreach ($childs->child as $item)
                                                                                                @php $checkeds = ''; @endphp
                                                                                                @foreach ($category->parameter()->wherePivot('section', 2)->get() as $para)
                                                                                                    @if ($para->id == $item->id)
                                                                                                        @php $checkeds = 'checked'; @endphp
                                                                                                    @endif
                                                                                                @endforeach

                                                                                                <div class="form-group ml-5 {{ $checked ? '' : 'd-none' }} {{ $childs->id }}second">
                                                                                                    <input {{ $checkeds }}
                                                                                                        type="checkbox"
                                                                                                        name="parameter_id_{{ $item->id }}[]"
                                                                                                        onchange="return showChildSecond({{ $item->id }})"
                                                                                                        id="input_{{ $item->id }}second"
                                                                                                        value="{{ $item->id }}"
                                                                                                        class="param-checkbox"
                                                                                                        data-id="{{ $item->id }}"
                                                                                                        data-parent="{{ $childs->id }}" />
                                                                                                    <label>{{ $item->value }}</label>
                                                                                                </div>

                                                                                                @if ($item->child->count())
                                                                                                    @foreach ($item->child as $childred)
                                                                                                        @php $checkedss = ''; @endphp
                                                                                                        @foreach ($category->parameter()->wherePivot('section', 2)->get() as $para)
                                                                                                            @if ($para->id == $childred->id)
                                                                                                                @php $checkedss = 'checked'; @endphp
                                                                                                            @endif
                                                                                                        @endforeach

                                                                                                        {{-- TẦNG 4: CHẮT --}}
                                                                                                        <div class="form-group ml-6 {{ $checkeds ? '' : 'd-none' }} {{ $item->id }}second">
                                                                                                            <input {{ $checkedss }}
                                                                                                                type="checkbox"
                                                                                                                name="parameter_id_{{ $childred->id }}[]"
                                                                                                                value="{{ $childred->id }}"
                                                                                                                class="param-checkbox"
                                                                                                                data-id="{{ $childred->id }}"
                                                                                                                data-parent="{{ $item->id }}" />
                                                                                                            <label>{{ $childred->value }}</label>
                                                                                                        </div>
                                                                                                    @endforeach
                                                                                                @endif
                                                                                            @endforeach
                                                                                        @endif
                                                                                    @endif
                                                                                @endforeach
                                                                            </div>
                                                                        @endforeach
                                                                        <div class="col-md-12 text-center">
                                                                            <button type="submit"
                                                                                class="tbn-mausp btn btn-primary"><i
                                                                                    class="fas fa-plus-circle"></i> Thêm
                                                                            </button>
                                                                        </div>
                                                                    </div>

                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
    </div>

    <div class="modal fade" id="edit-review" tabindex="-1" role="dialog" aria-labelledby="myExtraLargeModalLabel"
        style="display: none;" aria-hidden="true">
        <div class="modal-dialog modal-xl" style="max-width: 1140px">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Sửa đánh giá</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row" id="form-edit-review">

                    </div>

                </div>
            </div>
        </div>
    </div>

    <script src="/templates/admin/ckeditor/ckeditor.js"></script>
    <script type="text/javascript">
        CKEDITOR.replace( 'editor0',
        {
            filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
            filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token=',
            filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
            filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token='
        });
        CKEDITOR.replace('editor1', {
            filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
            filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token=',
            filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
            filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token='
        });
        CKEDITOR.replace('editor2', {
            filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
            filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token=',
            filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
            filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token='
        });
        
        $(document).ready(function() {
            $('#example1').DataTable({
                order: [
                    [0, "desc"]
                ],
            });
        });

        function editReview(id) {
            $.ajax({
                url: '/admin/product/editReview/' + id,
                method: 'get',
                data: {
                    id: id
                },
                success: function(data) {
                    $('#form-edit-review').html(data);
                    $('#edit-review').modal('show');
                }
            });
        }

        function deletePromotion(id, pid) {
            console.log(id)
            $.ajax({
                url: '/admin/product/deletePromotion/' + id,
                method: 'get',
                data: {
                    id: id,
                    pid: pid
                },
                success: function(data) {
                    console.log(data);
                }
            });
        }

        function deleteCombo(id, pid) {
            $.ajax({
                url: '/admin/product/deleteCombo/' + id,
                method: 'get',
                data: {
                    id: id,
                    pid: pid
                },
                success: function(data) {
                    console.log(data);
                }
            });
        }

        function deleteQuestion(pid, id) {
            console.log(id)
            $.ajax({
                url: '/admin/product/deleteQuestion/' + id,
                method: 'get',
                data: {
                    id: id,
                    pid: pid
                },
                success: function(data) {
                    console.log(data);
                }
            });
        }

        function deleteGift(id, pid) {
            $.ajax({
                url: '/admin/product/deleteGift/' + id,
                method: 'get',
                data: {
                    id: id,
                    pid: pid
                },
                success: function(data) {
                    console.log(data);
                }
            });
        }

        function deletePicture(id) {
            $.ajax({
                url: '/admin/color/deletePicture/' + id,
                method: 'get',
                data: {
                    id: id
                },
                success: function(data) {
                    $('#picture-' + id).html('');
                    $('#picture-success').html(data);
                    console.log(data);
                }
            });
        }

        function activeColor(id) {
            $.ajax({
                url: "{{ route('admin.color.active') }}",
                type: 'GET',
                data: {
                    id: id,
                },
                success: function(data) {
                    console.log(data)
                },
            });
        }

        $(document).ready(function() {
            $('.js-example-basic-multiple').select2();
        });


        $('.input').blur(function() {
            type = this.name;
            id = this.id;
            price = this.value;

            $.ajax({
                url: "{{ route('admin.product.getPrice') }}",
                type: 'GET',
                cache: false,
                data: {
                    price: price,
                    id: id,
                    type: type,
                },
                success: function(data) {
                    $('#' + type + '-' + id).html(data);
                    var x = document.getElementById("toast")
                    x.className = "show";
                    setTimeout(function() {
                        x.className = x.className.replace("show", "");
                    }, 3000);
                    $('#result-' + id).html(data);
                },
                error: function() {
                    alert("Có lỗi");
                }
            });
            return false;
        });

        function showChild(id) {
            console.log($('#input_' + id).is(':checked'));
            if ($('#input_' + id).is(':checked')) {
                $('.' + id).removeClass('d-none');
            } else {
                $('.' + id).addClass('d-none');
            }
        }

        function showChildSecond(id) {
            console.log($('#input_' + id + 'second').is(':checked'));
            if ($('#input_' + id + 'second').is(':checked')) {
                $('.' + id + 'second').removeClass('d-none');
            } else {
                $('.' + id + 'second').addClass('d-none');
            }
        }

    </script>
    <script>
        // $(document).ready(function () {
        //     // Lắng nghe sự kiện click vào các checkbox có class .param-checkbox
        //     $('.param-checkbox').on('change', function () {
        //         let isChecked = $(this).prop('checked');
        //         let currentId = $(this).data('id');

        //         // 1. CHỌN XUỐNG: Tích thèn cha -> tự động tích/hủy tất cả thèn con, cháu bên dưới
        //         checkAllChildren(currentId, isChecked);

        //         // 2. CHỌN LÊN: Tích các thèn con -> kiểm tra để tự động active/hủy thèn cha
        //         updateParentStatus($(this));
        //     });

        //     // Hàm đệ quy tích xuống các tầng con
        //     function checkAllChildren(parentId, isChecked) {
        //         let $children = $(`.param-checkbox[data-parent="${parentId}"]`);
                
        //         if ($children.length > 0) {
        //             $children.each(function () {
        //                 $(this).prop('checked', isChecked);
        //                 // Kích hoạt hàm onchange mặc định của hệ thống để ẩn/hiển thị các khối nếu cần
        //                 $(this).trigger('change'); 
        //                 // Đệ quy sâu xuống tầng dưới nữa (nếu có)
        //                 checkAllChildren($(this).data('id'), isChecked);
        //             });
        //         }
        //     }

        //     // Hàm đệ quy kiểm tra ngược lên các tầng cha
        //     function updateParentStatus($element) {
        //         let parentId = $element.data('parent');
        //         if (!parentId) return; // Nếu không có cha nữa thì dừng lại (đã lên tới gốc)

        //         let $parentCheckbox = $(`.param-checkbox[data-id="${parentId}"]`);
        //         if ($parentCheckbox.length > 0) {
        //             // Lấy tất cả các anh em ruột (cùng chung 1 data-parent)
        //             let $siblings = $(`.param-checkbox[data-parent="${parentId}"]`);
        //             let allSiblingsChecked = true;

        //             $siblings.each(function () {
        //                 if (!$(this).prop('checked')) {
        //                     allSiblingsChecked = false;
        //                     return false; // Thoát vòng lặp early nếu thấy 1 thèn chưa tích
        //                 }
        //             });

        //             // Nếu tất cả thèn con được tích -> tích cha. Chỉ cần 1 thèn bỏ -> hủy tích cha
        //             $parentCheckbox.prop('checked', allSiblingsChecked);

        //             // Tiếp tục đệ quy kiểm tra ngược lên ông/cụ phía trên
        //             updateParentStatus($parentCheckbox);
        //         }
        //     }
        // });
    </script>
@endsection
