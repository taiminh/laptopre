@extends('templates.admin.master')
@section('content')
    <style>
        DIV.table {
            display: table;
            padding: 5px;
        }

        FORM.tr,
        DIV.tr {
            display: table-row;
        }

        SPAN.td {
            display: table-cell;
            padding: 10px;
            text-align: center;
        }

        SPAN.th {
            display: table-cell;
            text-align: center;
            background: #ececec;
            border: 1px solid #b5b5b538;
            padding: 10px;
        }

    </style>
    <!-- [ Main Content ] start -->
    <div class="pcoded-main-container pe-page">
        <div class="pcoded-content">
            <!-- [ breadcrumb ] start -->
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <div class="page-header-title">
                                <h5 class="m-b-10">Chỉnh sửa phụ kiện</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.product.accessory') }}">Quản lý phụ kiện</a></li>
                                <li class="breadcrumb-item">Sửa phụ kiện #{{ $product->id }}</li>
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
                    @include('admin.product._edit_shell', ['product' => $product, 'mode' => 'accessory'])
                    <div class="card border-0 bg-transparent shadow-none">
                        <div class="card-body card-main">
                            @include('errors.msg')
                            <div class="container-xl">
                                <div class="row">
                                    {{-- Thông tin SEO sản phẩm --}}

                                    <div class="col-12" id="seoEdit">
                                        <div class="container">
                                            <div id="accordion">
                                                <div class="card">
                                                    <div class="card-header" id="headingSEO">
                                                        <h5 class="mb-0">
                                                            <button class="btn btn-link btn-collapse font-weight-bold"
                                                                data-toggle="collapse" data-target="#collapseSEO"
                                                                aria-expanded="false" aria-controls="collapseSEO"> <i
                                                                    class="fa fa-map" aria-hidden="false"></i>
                                                                Sửa thông tin SEO sản phẩm
                                                            </button>
                                                        </h5>
                                                    </div>

                                                    <div id="collapseSEO"
                                                        class="collapse {{ Session::has('seoEdit') ? 'show' : '' }}"
                                                        aria-labelledby="headingSEO" data-parent="#accordion">
                                                        <div class="card-body">
                                                            <form
                                                                action="{{ route('admin.product.editSeo', $product->id) }}"
                                                                method="post" enctype="multipart/form-data">
                                                                @csrf
                                                                <div class="row">
                                                                    <div class="form-group col-md-6">
                                                                        <label class="font-weight-bold"
                                                                            for="inputEmail4">Tên sản
                                                                            phẩm(*):</label>
                                                                        <input type="text" class="form-control"
                                                                            id="inputEmail4" placeholder="Nhập tên sản phẩm"
                                                                            name="name" value="{{ $product->name }}">
                                                                        @if ($errors->has('name'))
                                                                            <span
                                                                                class="text-danger">{{ $errors->first('name') }}</span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="form-group col-md-6">
                                                                        <label class="font-weight-bold"
                                                                            for="inputEmail4">Đường dẫn sản
                                                                            phẩm:</label>
                                                                        <input type="text" class="form-control"
                                                                            id="inputEmail4"
                                                                            placeholder="Nhập đường dẫn sản phẩm"
                                                                            name="slug" value="{{ $product->slug }}">
                                                                        @if ($errors->has('slug'))
                                                                            <span
                                                                                class="text-danger">{{ $errors->first('slug') }}</span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="form-group col-md-6">
                                                                        <label class="font-weight-bold"
                                                                            for="inputEmail4">Header sản
                                                                            phẩm:</label>
                                                                        <input type="text" class="form-control"
                                                                            id="inputEmail4"
                                                                            placeholder="Nhập header sản phẩm" name="header"
                                                                            value="{{ $product->header }}">
                                                                    </div>
                                                                    <div class="form-group col-md-6">
                                                                        <label class="font-weight-bold" for="inputEmail4">Từ
                                                                            khóa</label>
                                                                        <input type="text" class="form-control"
                                                                            id="inputEmail4" placeholder="Nhập từ khóa"
                                                                            name="keyword"
                                                                            value="{{ $product->keyword }}">
                                                                    </div>
                                                                    <div class="form-group col-md-12">
                                                                        <label class="font-weight-bold"
                                                                            for="exampleFormControlTextarea1">Mô
                                                                            tả</label>
                                                                        <textarea class="form-control tinyMCE"
                                                                            id="exampleFormControlTextarea1" rows="4"
                                                                            name="description"
                                                                            placeholder="Nhập mô tả">{{ $product->description }}</textarea>
                                                                    </div>
                                                                    <div class="form-group col-md-12 text-center">
                                                                        <button type="submit"
                                                                            class="btn btn-primary">Sửa</button>
                                                                    </div>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Thông tin sản phẩm --}}
                                    @include('admin.product._edit_en_section', ['product' => $product])
                                    <div class="col-12" id="edit">
                                        <div class="container">
                                            <div id="accordion">
                                                <div class="card">
                                                    <div class="card-header" id="headingOne">
                                                        <h5 class="mb-0">
                                                            <button
                                                                class="btn btn-link btn-collapse font-weight-bold display-3"
                                                                data-toggle="collapse" data-target="#collapseOne"
                                                                aria-expanded="true" aria-controls="collapseOne"> <i
                                                                    class="fa fa-box" aria-hidden="true"></i>
                                                                Sửa thông tin sản phẩm
                                                            </button>
                                                        </h5>
                                                    </div>

                                                    <div id="collapseOne"
                                                        class="collapse {{ Session::has('edit') ? 'show' : '' }}"
                                                        aria-labelledby="headingOne" data-parent="#accordion">
                                                        <div class="card-body">
                                                            <form
                                                                action="{{ route('admin.product.edit', $product->id) }}"
                                                                method="post" enctype="multipart/form-data">
                                                                @csrf
                                                                <div class="row">
                                                                    <div class="form-group col-md-12">
                                                                        <label class="font-weight-bold" for="inputPassword3"
                                                                            class="col-form-label">Flash
                                                                            sale:</label>
                                                                        @if ($product->flash_sale == 1)
                                                                            <div class="form-check">
                                                                                <input class="form-check-input" type="radio"
                                                                                    name="flash_sale" id="gridRadios1"
                                                                                    value="1" checked>
                                                                                <label class="form-check-label"
                                                                                    for="gridRadios1">Có</label>
                                                                            </div>
                                                                            <div class="form-check">
                                                                                <input class="form-check-input" type="radio"
                                                                                    name="flash_sale" id="gridRadios2"
                                                                                    value="0">
                                                                                <label class="form-check-label"
                                                                                    for="gridRadios2">Không</label>
                                                                            </div>
                                                                        @else
                                                                            <div class="form-check">
                                                                                <input class="form-check-input" type="radio"
                                                                                    name="flash_sale" id="gridRadios1"
                                                                                    value="1">
                                                                                <label class="form-check-label"
                                                                                    for="gridRadios1">Có</label>
                                                                            </div>
                                                                            <div class="form-check">
                                                                                <input class="form-check-input" type="radio"
                                                                                    name="flash_sale" id="gridRadios2"
                                                                                    value="0" checked>
                                                                                <label class="form-check-label"
                                                                                    for="gridRadios2">Không</label>
                                                                            </div>
                                                                        @endif
                                                                    </div>
                                                                    <div class="form-group col-md-12">
                                                                        <label class="font-weight-bold"
                                                                            for="exampleFormControlTextarea1">Chọn
                                                                            ảnh đại diện</label>
                                                                        <div class="custom-file form-group">
                                                                            <input type="file" accept="image/*" class="custom-file-input"
                                                                                data-std-w="800" data-std-h="800" data-std-label="Ảnh đại diện sản phẩm"
                                                                                id="inputGroupFile04" name="picture">
                                                                            <label class="custom-file-label"
                                                                                for="inputGroupFile04">Chọn
                                                                                file</label>
                                                                            @if ($product->picture)
                                                                                <div class="img_thongtinsp">
                                                                                    <img src="/upload/{{ $product->picture }}"
                                                                                        width="400px">
                                                                                </div>
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                    <div class="form-group col-md-12">
                                                                        <label for="inputEmail5">Chọn danh mục
                                                                            chính(*):</label>
                                                                        <select class="js-example-basic-multiple"
                                                                            style="width:100%" name="category_id">
                                                                            <option selected value="">Tất cả danh mục
                                                                            </option>
                                                                            @foreach (App\Model\Category::where('parent_id', 0)->where('type','phu-kien')->get() as $category)
                                                                                @if ($category->id == $product->category_id)
                                                                                    <option selected
                                                                                        value="{{ $category->id }}">
                                                                                        {{ $category->name }}</option>
                                                                                @else
                                                                                    <option value="{{ $category->id }}">
                                                                                        {{ $category->name }}</option>
                                                                                @endif
                                                                            @endforeach
                                                                        </select>
                                                                    </div>
                                                                    <div class="form-group col-md-12">
                                                                        <label class="font-weight-bold" for="editor1">Thống
                                                                            số kỹ thuật</label>
                                                                        <textarea style="height: 200px" class="form-control tinyMCE"
                                                                            id="editor0" rows="4" cols="4" name="param"
                                                                            placeholder="Nhập chi tiết">{{ $product->param }}
                                                                                                </textarea>
                                                                        @if ($errors->has('param'))
                                                                            <span
                                                                                class="text-danger">{{ $errors->first('param') }}</span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="form-group col-md-12">
                                                                        <label class="font-weight-bold" for="editor1">Chi
                                                                            tiết</label>
                                                                        <textarea style="height: 200px" class="form-control tinyMCE"
                                                                             rows="18" cols="8" name="detail"
                                                                            placeholder="Nhập chi tiết"> {{ $product->detail }}</textarea>
                                                                        @if ($errors->has('detail'))
                                                                            <span
                                                                                class="text-danger">{{ $errors->first('detail') }}</span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="form-group col-md-12 text-center">
                                                                        <button type="submit"
                                                                            class="btn btn-primary">Sửa</button>
                                                                    </div>
                                                                </div>
                                                            </form>

                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Khuyến mãi và quà tặng --}}
                                    <div class="col-12" id="gift">
                                        <div class="container">
                                            <div id="accordion">
                                                <div class="card">
                                                    <div class="card-header" id="headingOne">
                                                        <h5 class="mb-0">
                                                            <button class="btn btn-link btn-collapse font-weight-bold"
                                                                data-toggle="collapse" data-target="#collapseTwo"
                                                                aria-expanded="true" aria-controls="collapseTwo"> <i
                                                                    class="fa fa-gift" aria-hidden="true"></i>
                                                                Thêm quà tặng và khuyến mãi
                                                            </button>
                                                        </h5>
                                                    </div>

                                                    <div id="collapseTwo"
                                                        class="collapse {{ Session::has('gift') ? 'show' : '' }}"
                                                        aria-labelledby="headingOne" data-parent="#accordion">
                                                        <div class="card-body">
                                                            <form
                                                                action="{{ route('admin.product.addPromotion', $product->id) }}"
                                                                method="post">
                                                                @csrf
                                                                <div class="form-group">
                                                                    <label class="font-weight-bold"
                                                                        for="exampleFormControlTextarea1"> Thêm
                                                                        khuyến mãi:</label>
                                                                    <div class="row">
                                                                        <div class="col-md-9">
                                                                            <select class="js-example-basic-multiple"
                                                                                style="width:100%" name="promotion[]"
                                                                                multiple="multiple">
                                                                                @foreach ($promotions as $promotion)
                                                                                    <option value="{{ $promotion->id }}">
                                                                                        {{ $promotion->description }}
                                                                                    </option>
                                                                                @endforeach
                                                                            </select>
                                                                        </div>
                                                                        <div class="col-md-3">
                                                                            <button type="submit"
                                                                                class="tbn-mausp btn btn-success"><i
                                                                                    class="fas fa-plus-circle"></i> Thêm
                                                                            </button>
                                                                        </div>
                                                                    </div>

                                                                </div>
                                                            </form>
                                                            @foreach ($product->promotion as $promo)
                                                                <div class="alert alert-primary alert-dismissible fade show"
                                                                    role="alert">
                                                                    <strong>{{ $promo->description }}</strong>
                                                                    <button
                                                                        onclick="return deletePromotion({{ $promo->id }}, {{ $product->id }})"
                                                                        type="button" class="close" data-dismiss="alert"
                                                                        aria-label="Close"><span
                                                                            aria-hidden="true">×</span></button>
                                                                </div>
                                                            @endforeach
                                                            <form
                                                                action="{{ route('admin.product.addGift', $product->id) }}"
                                                                method="post">
                                                                @csrf
                                                                <div class="form-group">
                                                                    <label class="font-weight-bold"
                                                                        for="exampleFormControlTextarea1">Thêm quà
                                                                        tặng:</label>
                                                                    <div class="row">
                                                                        <div class="col-md-9"><select id="gift"
                                                                                class="js-example-basic-multiple"
                                                                                style="width:100%" name="gift[]"
                                                                                multiple="multiple">
                                                                                @foreach ($gifts as $gift)
                                                                                    <option value="{{ $gift->id }}">
                                                                                        {{ $gift->description }}
                                                                                    </option>
                                                                                @endforeach
                                                                            </select>
                                                                        </div>
                                                                        <div class="col-md-3">
                                                                            <button type="submit"
                                                                                class="tbn-mausp btn btn-success"><i
                                                                                    class="fas fa-plus-circle"></i> Thêm
                                                                            </button>
                                                                        </div>
                                                                    </div>

                                                                </div>
                                                            </form>
                                                            @foreach ($product->gift as $gift)
                                                                <div class="alert alert-info alert-dismissible fade show"
                                                                    role="alert">
                                                                    <strong>{{ $gift->description }}</strong>
                                                                    <button
                                                                        onclick="return deleteGift({{ $gift->id }}, {{ $product->id }})"
                                                                        type="button" class="close" data-dismiss="alert"
                                                                        aria-label="Close"><span
                                                                            aria-hidden="true">×</span></button>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Màu sắc và cấu hình --}}
                                    <div class="col-12" id="color">
                                        <div class="container">
                                            <div id="accordion">
                                                <div class="card">
                                                    <div class="card-header" id="headingOne">
                                                        <h5 class="mb-0">
                                                            <button class="btn btn-link btn-collapse" data-toggle="collapse"
                                                                data-target="#collapseThree" aria-expanded="false"
                                                                aria-controls="collapseThree"> <i class="fa fa-palette"
                                                                    aria-hidden="false"></i>
                                                                Thêm màu sắc và cấu hình
                                                            </button>
                                                        </h5>
                                                    </div>

                                                    <div id="collapseThree"
                                                        class="collapse {{ Session::has('color') ? 'show' : '' }}"
                                                        aria-labelledby="headingOne" data-parent="#accordion">
                                                        <ul class="nav nav-tabs pt-2" role="tablist">
                                                            @foreach ($product->color as $key => $color)
                                                                <li class="nav-item">
                                                                    <a class="nav-link {{ $key == 0 ? 'active' : '' }}"
                                                                        data-toggle="tab" href="#tabs-{{ $color->id }}"
                                                                        role="tab">
                                                                        <div data-color="#f8f8f8"
                                                                            style="background-color:{{ $color->code }}"
                                                                            class="color-item color "> </div>
                                                                    </a>
                                                                </li>
                                                            @endforeach
                                                            <li class="nav-item ml-2">
                                                                <button type="button" class="btn btn-primary"
                                                                    data-toggle="modal" data-target="#modal-report"><i
                                                                        class="fas fa-plus-circle"></i>
                                                                    Thêm màu mới
                                                                </button>
                                                            </li>
                                                        </ul><!-- Tab panes -->
                                                        <div class="tab-content">
                                                            @foreach ($product->color as $key => $color)
                                                                <div class="tab-pane {{ $key == 0 ? 'active' : '' }}"
                                                                    id="tabs-{{ $color->id }}" role="tabpanel">
                                                                    <div class="">
                                                                        <div class="postbox ">
                                                                            <div class="col-md-12">
                                                                                <div class="grid-x grid-padding-x">
                                                                                    <div class="cell">
                                                                                        <form
                                                                                            action="{{ route('admin.color.addPicture', $color->id) }}"
                                                                                            id="img-upload-form"
                                                                                            method="post"
                                                                                            enctype="multipart/form-data">
                                                                                            @csrf
                                                                                            <div class="control-group">
                                                                                                <span
                                                                                                    id="picture-success"></span>
                                                                                                <label
                                                                                                    class="font-weight-bold"
                                                                                                    for="exampleFormControlTextarea1">
                                                                                                    Thêm hình ảnh:</label>
                                                                                                <div class="custom-control custom-switch"
                                                                                                    style="float: right">
                                                                                                    <input type="checkbox"
                                                                                                        onchange="return activeColor({{ $color->id }})"
                                                                                                        class="custom-control-input"
                                                                                                        id="customswitch-{{ $color->id }}"
                                                                                                        name="header_active"
                                                                                                        {{ $color->active == 1 ? 'checked' : '' }}>
                                                                                                    <label
                                                                                                        class="custom-control-label"
                                                                                                        for="customswitch-{{ $color->id }}">Hiển
                                                                                                        thị</label>

                                                                                                    <a class="ml-3 text-dark"
                                                                                                        onclick="return confirm('Bạn có thực sự muốn xóa màu sắc này không?')"
                                                                                                        href="{{ route('admin.color.delete', $color->id) }}"><i
                                                                                                            class="fa fa-trash text-danger"></i>
                                                                                                        Xoá</a>
                                                                                                </div>

                                                                                                <div class="field">
                                                                                                    <input type="file" accept="image/*"
                                                                                                        data-std-w="1000" data-std-h="750" data-std-label="Ảnh slide gallery sản phẩm"
                                                                                                        id="files"
                                                                                                        name="picture[]"
                                                                                                        multiple required>
                                                                                                    @foreach ($color->picture as $picture)
                                                                                                        <span class="pip"
                                                                                                            id="picture-{{ $picture->id }}">
                                                                                                            <img class="imageThumb"
                                                                                                                width="250px"
                                                                                                                src="/upload/{{ $picture->url }}"><br>
                                                                                                            <a onclick="return deletePicture({{ $picture->id }})"
                                                                                                                href="javascript:void(0)"
                                                                                                                class="remove">Xóa
                                                                                                                hình ảnh</a>
                                                                                                        </span>
                                                                                                    @endforeach
                                                                                                </div>
                                                                                            </div>
                                                                                            <input class="btn btn-info"
                                                                                                type="submit" name="submit"
                                                                                                value="Gửi  " />
                                                                                        </form>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        </div>


                                                                        <div class="table-wrapper">
                                                                            <table class="table-bordered">
                                                                                <tr>
                                                                                    <th>ID</th>
                                                                                    <th style="width: 40%">Tên cấu hình</th>
                                                                                    <th>Giá bán thường</th>
                                                                                    <th>Giá khuyến mãi</th>
                                                                                    <th>Giá online</th>
                                                                                    <th>Chức năng</th>
                                                                        </div>
                                                                        @foreach ($color->config as $key => $config)
                                                                            <tr>
                                                                                <td>{{ $key + 1 }}</td>
                                                                                <td>{{ $config->name }}</td>
                                                                                <td>{{ number_format($config->price, 0, ',', '.') }}
                                                                                    VND</td>
                                                                                <td>{{ number_format($config->price_promotion, 0, ',', '.') }}
                                                                                    VND</td>
                                                                                <td>{{ number_format($config->price_online, 0, ',', '.') }}
                                                                                    VND</td>
                                                                                <td>
                                                                                    <a href="{{ route('admin.config.duplicate', $config->id) }}"
                                                                                        class="btn btn-warning btn-sm"><i
                                                                                            class="feather icon-plus"></i>&nbsp;Nhân
                                                                                        bản
                                                                                    </a>
                                                                                    <a href="{{ route('admin.config.edit', $config->id) }}"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a href="{{ route('admin.config.delete', $config->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>
                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                        </table>
                                                                        <div class="text-center p-3">
                                                                            <a class="btn btn-success"
                                                                                href="{{ route('admin.config.add', $color->id) }}">Thêm
                                                                                cấu hình</a>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                        </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Bình luận và đánh giá --}}
                                <div class="col-12" id="review">
                                    <div class="container">
                                        <div id="accordion">
                                            <div class="card">
                                                <div class="card-header" id="headingOne">
                                                    <h5 class="mb-0">
                                                        <button class="btn btn-link btn-collapse font-weight-bold"
                                                            data-toggle="collapse" data-target="#collapseFour"
                                                            aria-expanded="true" aria-controls="collapseFour"> <i
                                                                class="fa fa-map" aria-hidden="true"></i>
                                                            Xem bình luận và đánh giá
                                                        </button>
                                                    </h5>
                                                </div>

                                                <div id="collapseFour"
                                                    class="collapse {{ Session::has('review') ? 'show' : '' }}"
                                                    aria-labelledby="headingOne" data-parent="#accordion">

                                                    <div class="table-responsive">

                                                        <div class="table-wrapper">
                                                            <div class="col-md-12">
                                                                <form
                                                                    action="{{ route('admin.product.addReview', $product->id) }}"
                                                                    method="post" enctype="multipart/form-data">
                                                                    @csrf
                                                                    <div class="row">
                                                                        <div class="form-group col-md-5 fill m-3">
                                                                            <label for="inputEmail4">Tên người đánh
                                                                                giá</label>
                                                                            <input type="text" class="form-control"
                                                                                id="inputEmail4"
                                                                                placeholder="Nhập tên người đánh giá"
                                                                                name="name">
                                                                            @if ($errors->has('name'))
                                                                                <p class="text-danger">
                                                                                    {{ $errors->first('name') }}</p>
                                                                            @endif
                                                                        </div>
                                                                        <div class="form-group col-md-6 fill mt-3">
                                                                            <label for="inputEmail4">Đánh
                                                                                giá</label>
                                                                            <div class="danhgia-star">
                                                                                <span class="star-rating star-5">
                                                                                    <input type="radio" name="rating"
                                                                                        value="1"><i></i>
                                                                                    <input type="radio" name="rating"
                                                                                        value="2"><i></i>
                                                                                    <input type="radio" name="rating"
                                                                                        value="3"><i></i>
                                                                                    <input type="radio" name="rating"
                                                                                        value="4"><i></i>
                                                                                    <input type="radio" name="rating"
                                                                                        value="5"><i></i>
                                                                                </span>
                                                                            </div>
                                                                        </div>
                                                                        <div class="form-group col-md-12 fill mt-3">
                                                                            <label for="editor1">Nội dung đánh
                                                                                giá</label>
                                                                            <textarea class="form-control" id="editor1"
                                                                                rows="3" name="description"
                                                                                placeholder="Nhập nội dung đánh giá"></textarea>
                                                                        </div>

                                                                        <div class="form-group col-md-12 mt-3">
                                                                            <label for="exampleFormControlTextarea1">Chọn
                                                                                ảnh đính kèm</label>
                                                                            <div class="custom-file form-group">
                                                                                <input type="file" class="custom-file-input"
                                                                                    id="inputGroupFile04" name="picture">
                                                                                <label class="custom-file-label"
                                                                                    for="inputGroupFile04">Chọn
                                                                                    file</label>
                                                                            </div>
                                                                        </div>
                                                                        <div class="form-group col-md-12 text-center">
                                                                            <button type="submit"
                                                                                class="btn  btn-primary">Đăng</button>
                                                                        </div>
                                                                    </div>

                                                                </form>
                                                                <table class="table display " id="example1">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>ID</th>
                                                                            <th>Tên người bình luận</th>
                                                                            <th>Nội dung</th>
                                                                            <th>Đánh giá</th>
                                                                            <th>Chức năng</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach ($product->review as $key => $review)
                                                                            <tr>
                                                                                <td>{{ $key + 1 }}</td>
                                                                                <td>{{ $review->name }}</td>
                                                                                <td>{{ $review->description }}</td>
                                                                                <td>
                                                                                    @for ($i = 0; $i < $review->review; $i++)
                                                                                        <i class="fa fa-star"
                                                                                            style="color:#ffc107"></i>
                                                                                    @endfor
                                                                                    @for ($i = 5; $i > $review->review; $i--)
                                                                                        <i class="fa fa-star"></i>
                                                                                    @endfor
                                                                                </td>
                                                                                <td>
                                                                                    <a href="javascript:void(0)"
                                                                                        onclick="return editReview({{ $review->id }})"
                                                                                        class="btn btn-info btn-sm"><i
                                                                                            class="feather icon-edit"></i>&nbsp;Sửa
                                                                                    </a>
                                                                                    <a href="{{ route('admin.product.deleteReview', $review->id) }}"
                                                                                        class="btn btn-danger btn-sm"><i
                                                                                            class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                    </a>
                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- Thêm màu mới --}}
    <div class="modal fade" id="modal-report" tabindex="-1" role="dialog" aria-labelledby="myExtraLargeModalLabel"
        style="display: none;" aria-hidden="true">
        <div class="modal-dialog modal-xl" style="max-width: 1140px">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Thêm màu mới</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <form style="width: 100%;" action="{{ route('admin.product.addColor', $product->id) }}"
                            method="post" enctype="multipart/form-data">
                            @csrf
                            <div class="row">
                                <div class="form-group col-md-12 fill">
                                    <label class="font-weight-bold" for="inputEmail4">Chọn màu (*):</label>
                                    <input type="color" id="inputEmail4" placeholder="Nhập mã màu" name="code">
                                </div>

                                <div class="form-group col-md-12 text-center">
                                    <button type="submit" class="btn  btn-primary">Đăng</button>
                                </div>
                            </div>

                        </form>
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

    <script type="text/javascript">
        $(document).ready(function() {
            $('#example1').DataTable({
                order: [
                    [0, "desc"]
                ],
            });
        });

        function editConfig(id) {
            $.ajax({
                url: '/admin/color/editConfig/' + id,
                method: 'get',
                data: {
                    id: id
                },
                success: function(data) {
                    $('#config-' + id).html(data);
                }
            });
        }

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
            console.log(id)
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

    </script>
@endsection
