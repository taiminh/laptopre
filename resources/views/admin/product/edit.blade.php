@extends('templates.admin.master')
@section('content')

    <!-- [ Main Content ] start -->
    <div class="pcoded-main-container pe-page">
        <div class="pcoded-content">
            <!-- [ breadcrumb ] start -->
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <div class="page-header-title">
                                <h5 class="m-b-10">Chỉnh sửa sản phẩm</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.product.laptop') }}">Quản lý sản phẩm</a></li>
                                <li class="breadcrumb-item">Sửa sản phẩm #{{ $product->id }}</li>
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
                    @include('admin.product._edit_shell', ['product' => $product, 'mode' => 'full'])
                    <div class="card border-0 bg-transparent shadow-none">
                        <div class="card-body card-main">
                            @include('errors.msg')
                            @include('errors.toast')
                            <div class="container-xl">
                                <div class="row">
                                    {{-- Thông tin SEO sản phẩm --}}

                                    <div class="col-12" id="seoEdit">
                                        <div class="container">
                                            <div id="accordion">
                                                <div class="card">
                                                    <div class="card-header" id="headingSEO">
                                                        <h5 class="mb-0">
                                                            <button class="btn btn-link btn-collapse" data-toggle="collapse"
                                                                data-target="#collapseSEO" aria-expanded="false"
                                                                aria-controls="collapseSEO"> <i class="fa fa-map"
                                                                    aria-hidden="false"></i>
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
                                                                    <div class="form-group col-md-6">
                                                                        <label class="font-weight-bold" for="inputEmail4">Điểm review (tự tính từ đánh giá thật):</label>
                                                                        <input type="text" class="form-control"
                                                                            id="inputEmail4" placeholder="Nhập điểm review"
                                                                            name="point_review" readonly
                                                                            value="{{ $product->point_review }}">
                                                                    </div>
                                                                    <div class="form-group col-md-6">
                                                                        <label class="font-weight-bold" for="inputEmail4">Tổng review thật:</label>
                                                                        <input type="number" class="form-control"
                                                                            id="inputEmail4" placeholder="Nhập số lượng review"
                                                                            name="count_review" readonly
                                                                            value="{{ $product->count_review }}">
                                                                    </div>
                                                                    <div class="form-group col-md-6">
                                                                        <label class="font-weight-bold" for="inputEmail4">Giá nhỏ nhất:</label>
                                                                        <input type="number" class="form-control"
                                                                            id="inputEmail4" placeholder="Nhập giá nhỏ nhất"
                                                                            name="min_price"
                                                                            value="{{ $product->min_price }}">
                                                                    </div>
                                                                    <div class="form-group col-md-6">
                                                                        <label class="font-weight-bold" for="inputEmail4">Giá lớn nhất:</label>
                                                                        <input type="number" class="form-control"
                                                                            id="inputEmail4" placeholder="Nhập giá lớn nhất"
                                                                            name="max_price"
                                                                            value="{{ $product->max_price }}">
                                                                    </div>
                                                                    <div class="form-group col-md-12">
                                                                        <label class="font-weight-bold"
                                                                            for="exampleFormControlTextarea1">Mô
                                                                            tả SEO</label>
                                                                        <textarea class="form-control" rows="4"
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
                                                            <button class="btn btn-link btn-collapse" data-toggle="collapse"
                                                                data-target="#collapseOne" aria-expanded="true"
                                                                aria-controls="collapseOne"> <i class="fa fa-box"
                                                                    aria-hidden="true"></i>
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
                                                                    @if($product->type == 'phu-kien')
                                                                    <div class="form-group col-md-12">
                                                                        <label for="inputEmail5">Chọn danh mục
                                                                            chính(*):</label>
                                                                        <select class="js-example-basic-multiple"
                                                                            style="width:100%" name="category_id">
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
                                                                    @endif
                                                                    <div class="form-group col-md-6">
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
                                                                                    name="flash_sale" id="gridRadios2"
                                                                                    value="0" checked>
                                                                                <label class="form-check-label"
                                                                                    for="gridRadios2">Không</label>
                                                                            </div>
                                                                            <div class="form-check">
                                                                                <input class="form-check-input" type="radio"
                                                                                    name="flash_sale" id="gridRadios1"
                                                                                    value="1">
                                                                                <label class="form-check-label"
                                                                                    for="gridRadios1">Có</label>
                                                                            </div>
                                                                        @endif
                                                                    </div>

                                                                        <div class="form-group col-md-6">
                                                                            <label class="font-weight-bold"
                                                                                for="exampleFormControlTextarea1">Nhập số điện thoại chính</label>
                                                                            <select class="form-control" name="telephone_id">
                                                                            @foreach(App\Model\Telephone::all() as $phone)
                                                                            @if($product->telephone && $phone->id == $product->telephone->id)
                                                                                <option selected value="{{ $phone->id }}">{{ $phone->phone.'-'.$phone->name }}</option>
                                                                            @else
                                                                                <option value="{{ $phone->id }}">{{ $phone->phone.'-'.$phone->name }}</option>
                                                                            @endif
                                                                            @endforeach
                                                                            </select>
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

                                                                        {{-- Thông tin chung --}}
                                                                        <div class="form-group mt-5 col-md-12">
                                                                            <p class="title-config-public mb-0">Cấu hình
                                                                                chung</p>
                                                                            <input type="text" class="form-control mb-2"
                                                                                placeholder="Nhập cấu hình chung 1"
                                                                                name="config_public_1"
                                                                                value="{{ $product->config_public_1 }}">
                                                                            <input type="text" class="form-control mb-2"
                                                                                placeholder="Nhập cấu hình chung 2"
                                                                                name="config_public_2"
                                                                                value="{{ $product->config_public_2 }}">
                                                                            <input type="text" class="form-control mb-2"
                                                                                placeholder="Nhập cấu hình chung 3"
                                                                                name="config_public_3"
                                                                                value="{{ $product->config_public_3 }}">
                                                                            <input type="text" class="form-control mb-2"
                                                                                placeholder="Nhập cấu hình chung 4"
                                                                                name="config_public_4"
                                                                                value="{{ $product->config_public_4 }}">
                                                                            <input type="text" class="form-control mb-2"
                                                                                placeholder="Nhập cấu hình chung 5"
                                                                                name="config_public_5"
                                                                                value="{{ $product->config_public_5 }}">
                                                                        </div>
                                                                    {{-- <div class="form-group col-md-6">
                                                                        <label for="inputEmail5">Thương hiệu(*):</label>
                                                                        <select class="js-example-basic-multiple"
                                                                            style="width:100%" name="category_id">
                                                                            <option selected value="">Chọn thương hiệu
                                                                            </option>
                                                                            @foreach (App\Model\Category::where('parent_id', 7)->get() as $category)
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
                                                                    </div> --}}
                                                                    <div class="form-group col-md-6">
                                                                        <label class="font-weight-bold"
                                                                            for="exampleFormControlT">Nội dung khuyến mãi</label>
                                                                        <input class="form-control"
                                                                            id="exampleFormControlT"
                                                                            name="promo"
                                                                            placeholder="Nhập nội dung khuyến mãi" value="{{ $product->promo }}" />
                                                                    </div>
                                                                    <div class="form-group col-md-6">
                                                                        <label class="font-weight-bold"
                                                                            for="exampleFormControl">Text khuyến mãi màu đỏ</label>
                                                                        <input class="form-control"
                                                                            id="exampleFormControl"
                                                                            name="event"
                                                                            placeholder="Nhập nội dung icon màu đỏ" value="{{ $product->event }}" />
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
                                                            <button class="btn btn-link btn-collapse" data-toggle="collapse"
                                                                data-target="#collapseTwo" aria-expanded="true"
                                                                aria-controls="collapseTwo"> <i class="fa fa-gift"
                                                                    aria-hidden="true"></i>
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
                                                                                        {!! $promotion->name !!}
                                                                                    </option>
                                                                                @endforeach
                                                                            </select>
                                                                            @if ($errors->has('promotion'))
                                                                                <span
                                                                                    class="text-danger">{{ $errors->first('promotion') }}</span>
                                                                            @endif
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
                                                                    <strong>{!! $promo->description !!}</strong>
                                        @if(auth()->user()->isAdminOrSuper())
                                            <button onclick="return deletePromotion({{ $promo->id }}, {{ $product->id }})"
                                                                        type="button" class="close" data-dismiss="alert"
                                                                        aria-label="Close"><span
                                                                            aria-hidden="true">×</span></button>
                                        @endif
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
                                                                                        {!! $gift->name !!}
                                                                                    </option>
                                                                                @endforeach
                                                                            </select>
                                                                            @if ($errors->has('gift'))
                                                                                <span
                                                                                    class="text-danger">{{ $errors->first('gift') }}</span>
                                                                            @endif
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
                                                                    <strong>{!! $gift->name !!}</strong>
                                        @if(auth()->user()->isAdminOrSuper())
                                                                    <button
                                                                        onclick="return deleteGift({{ $gift->id }}, {{ $product->id }})"
                                                                        type="button" class="close" data-dismiss="alert"
                                                                        aria-label="Close"><span
                                                                            aria-hidden="true">×</span></button>
                                        @endif
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Sửa bộ lọc sản phẩm --}}
                                    <div class="col-12" id="param">
                                        <div class="container">
                                            <div id="accordion">
                                                <div class="card">
                                                    <div class="card-header" id="headingSEO">
                                                        <h5 class="mb-0">
                                                            <button class="btn btn-link btn-collapse" data-toggle="collapse"
                                                                data-target="#collapseParam" aria-expanded="false"
                                                                aria-controls="collapseParam"> <i class="fa fa-map"
                                                                    aria-hidden="false"></i>
                                                                Sửa bộ lọc sản phẩm
                                                            </button>
                                                        </h5>
                                                    </div>

                                                    <div id="collapseParam"
                                                        class="collapse {{ Session::has('parameter') ? 'show' : '' }}"
                                                        aria-labelledby="headingSEO" data-parent="#accordion">
                                                        <div class="card-body">
                                                            <form
                                                                action="{{ route('admin.product.addParameter', $product->id) }}"
                                                                method="post">
                                                                @csrf
                                                                <div class="form-group">
                                                                    <div class="row">
                                                                        @foreach ($parameters as $param)
                                                                            @if ($param->display != 0)
                                                                                <div class="col-md-4">
                                                                                    @foreach ($product->parameter as $para)
                                                                                        @if ($para->id == $param->id)
                                                                                            @php
                                                                                                $param->checked = 'checked';
                                                                                            @endphp
                                                                                        @endif
                                                                                    @endforeach
                                                                                    <input {{ $param->checked }}
                                                                                        type="checkbox"
                                                                                        name="parameter_id_{{ $param->id }}[]"
                                                                                        value="{{ $param->id }}"
                                                                                        />
                                                                                    <label style="font-weight: bold">
                                                                                        {{ $param->name }}
                                                                                    </label>
                                                                                    @foreach ($param->child as $child)
                                                                                        @foreach ($product->parameter as $para)
                                                                                            @if ($para->id == $child->id)
                                                                                                @php
                                                                                                    $child->checked = 'checked';
                                                                                                @endphp
                                                                                            @endif
                                                                                        @endforeach
                                                                                        <div class="form-group ml-3">
                                                                                            <input {{ $child->checked }}
                                                                                                type="checkbox"
                                                                                                name="parameter_id_{{ $param->id }}[]"
                                                                                                value="{{ $child->id }}"
                                                                                                onchange="return showChild({{ $child->id }})"
                                                                                                id="input_{{ $child->id }}" />
                                                                                            <label>{{ $child->value }}</label>
                                                                                        </div>
                                                                                        @if ($child->child->count())
                                                                                            @foreach ($child->child as $item)
                                                                                                @foreach ($product->parameter as $para)
                                                                                                    @if ($para->id == $item->id)
                                                                                                        @php
                                                                                                            $item->checked = 'checked';
                                                                                                        @endphp
                                                                                                    @endif
                                                                                                @endforeach
                                                                                                <div
                                                                                                    class="form-group ml-4 {{ $child->checked ? '' : 'd-none' }} {{ $child->id }}">
                                                                                                    <input
                                                                                                        {{ $item->checked }}
                                                                                                        onchange="return showChild({{ $item->id }})"
                                                                                                        type="checkbox"
                                                                                                        name="parameter_id_{{ $item->id }}[]" 
                                                                                                        value="{{ $item->id }}"
                                                                                                        id="input_{{ $item->id }}" />
                                                                                                    <label>{{ $item->value }}</label>
                                                                                                </div>
                                                                                                @if ($item->child->count())
                                                                                                    @foreach ($item->child as $childred)
                                                                                                        @foreach ($product->parameter as $para)
                                                                                                            @if ($para->id == $childred->id)
                                                                                                                @php
                                                                                                                    $childred->checked = 'checked';
                                                                                                                @endphp
                                                                                                            @endif
                                                                                                        @endforeach
                                                                                                        <div
                                                                                                            class="form-group ml-5 {{ $item->checked ? '' : 'd-none' }} {{ $item->id }}">
                                                                                                            <input
                                                                                                                {{ $childred->checked }}
                                                                                                                type="checkbox"
                                                                                                                name="parameter_id_{{ $childred->id }}[]"
                                                                                                                value="{{ $childred->id }}" />
                                                                                                            <label> {{ $childred->value }}</label>
                                                                                                        </div>

                                                                                                    @endforeach

                                                                                                @endif
                                                                                            @endforeach

                                                                                        @endif
                                                                                    @endforeach

                                                                                </div>
                                                                            @endif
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

                                    {{-- Cấu hình --}}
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

                                         @if(auth()->user()->isAdminOrSuper())          <a class="ml-3 text-dark"
                                                                                                        onclick="return confirm('Bạn có thực sự muốn xóa màu sắc này không?')"
                                                                                                        href="{{ route('admin.color.delete', $color->id) }}"><i
                                                                                                            class="fa fa-trash text-danger"></i>
                                                                                                        Xoá</a>
                                          @endif                 
                                          </div>
                                             <div class="field">
                                                                                                    <input type="file" accept="image/*"
                                                                                                        data-std-w="1000" data-std-h="750" data-std-label="Ảnh slide gallery sản phẩm"
                                                                                                        id="files"
                                                                                                        name="picture[]"
                                                                                                        multiple required>

                                                                                                </div>
                                                                                                <input class="btn btn-info"
                                                                                                    type="submit"
                                                                                                    name="submit"
                                                                                                    value="Gửi " />
                                                                                        </form>
                                                                                    </div>

                                                                                    {{-- position --}}
                                                                                    <form
                                                                                        action="{{ route('admin.color.updatePositionPicture', $color->id) }}"
                                                                                        id="img-upload-form" method="post"
                                                                                        enctype="multipart/form-data">
                                                                                        @csrf
                                                                                        @foreach ($color->picture->sortBy('position') as $picture)
                                                                                            <div class="pip"
                                                                                                id="picture-{{ $picture->id }}">
                                                                                                <img class="imageThumb"
                                                                                                    width="250px"
                                                                                                    src="/upload/{{ $picture->url }}"><br>
                                                                                                <div
                                                                                                    class="d-flex position-color-image">
                                                                                                    <div>
                                                                                                        <a onclick="return deletePicture({{ $picture->id }})"
                                                                                                            href="javascript:void(0)"
                                                                                                            class="remove">Xóa
                                                                                                            hình
                                                                                                            ảnh</a>
                                                                                                    </div>
                                                                                                    <div>
                                                                                                        <input type="number"
                                                                                                            value="{{ $picture->position }}"
                                                                                                            name="position[{{ $picture->id }}]">
                                                                                                    </div>
                                                                                                </div>
                                                                                            </div>
                                                                                        @endforeach
                                                                                        <input
                                                                                            class="btn btn-info d-block mt-3"
                                                                                            type="submit" name="submit"
                                                                                            value="Cập nhật thứ tự" />
                                                                                    </form>
                                                                                    {{-- end update position --}}

                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>


                                                                    <div class="table-wrapper">
                                                                        <table class="table-bordered">
                                                                            <tr>
                                                                                <th>ID</th>
                                                                                <th style="width: 40%">Tên cấu hình</th>
                                                                                <th>Hiển thị</th>
                                        @if(auth()->user()->isAdminOrSuper() || auth()->user()->active == 0)                <th>Giá bán thường</th>
                                                                                <th>Giá khuyến mãi</th>
                                                                                <th>Giá online</th>
                                        @endif                                        <th>Chức năng</th>
                                                                    </div>
                                                                    @foreach ($color->config as $key => $config)
                                                                        <tr>
                                                                            <td>{{ $key + 1 }}</td>
                                                                            <td>{{ $config->name }}</td>
                                                                            @if($config->active == 1)
                                                                            <td id="config-{{ $config->id }}">
                                                                              <a href="javascript:void(0)" onclick="return getActiveConfig({{ $config->id }})" class="text-success"><img src="/templates/admin/dist/assets/images/active.png" />Hoạt động</a>
                                                                            </td>
                                                                            @else
                                                                            <td id="config-{{ $config->id }}">
                                                                              <a href="javascript:void(0)" onclick="return getActiveConfig({{ $config->id }})" class="text-danger"><img src="/templates/admin/dist/assets/images/deactive.png" />Tạm dừng</a>
                                                                            </td>
                                                                            @endif
                                                                            <td>
                                        @if(auth()->user()->isAdminOrSuper() || auth()->user()->active == 0)                <input type="text" inputmode="numeric"
                                                                                    class="form-control mt-1 input js-price-input"
                                                                                    name="price"
                                                                                    value="{{ is_numeric($config->price) && (int)$config->price > 0 ? number_format((int)$config->price, 0, ',', '.') : $config->price }}"
                                                                                    id="{{ $config->id }}">
                                                                            </td>
                                                                            <td>
                                                                                <input type="text" inputmode="numeric" name="price_promotion"
                                                                                    class="form-control input js-price-input"
                                                                                    value="{{ is_numeric($config->price_promotion) && (int)$config->price_promotion > 0 ? number_format((int)$config->price_promotion, 0, ',', '.') : $config->price_promotion }}"
                                                                                    id="{{ $config->id }}">
                                                                            </td>
                                                                            <td><input type="text" inputmode="numeric" name="price_online"
                                                                                    class="form-control input js-price-input"
                                                                                    value="{{ is_numeric($config->price_online) && (int)$config->price_online > 0 ? number_format((int)$config->price_online, 0, ',', '.') : $config->price_online }}"
                                                                                    id="{{ $config->id }}"></td>
                                                                                    @endif
                                                                                    <td>                                        <a href="{{ route('admin.config.duplicate', $config->id) }}"
                                                                                    class="btn btn-warning btn-sm"><i
                                                                                        class="feather icon-plus"></i>&nbsp;Nhân
                                                                                    bản
                                                                                </a>
                                                                                <a href="{{ route('admin.config.edit', $config->id) }}"
                                                                                    class="btn btn-info btn-sm"><i
                                                                                        class="feather icon-edit"></i>&nbsp;Sửa
                                                                                </a>
                                        @if(auth()->user()->isAdminOrSuper())                                         <a href="{{ route('admin.config.delete', $config->id) }}"
                                                                                    class="btn btn-danger btn-sm"><i
                                                                                        class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                </a>
                                                                                @endif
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
                                                    <button class="btn btn-link btn-collapse" data-toggle="collapse"
                                                        data-target="#collapseFour" aria-expanded="true"
                                                        aria-controls="collapseFour"> <i class="fa fa-map"
                                                            aria-hidden="true"></i>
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
                                                                        <label for="editor">Nội dung đánh
                                                                            giá</label>
                                                                        <textarea class="form-control" id="editor" rows="3"
                                                                            name="description"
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
                                        @if(auth()->user()->isAdminOrSuper())                                        <a href="{{ route('admin.product.deleteReview', $review->id) }}"
                                                                                    class="btn btn-danger btn-sm"><i
                                                                                        class="feather icon-trash-2"></i>&nbsp;Xoá
                                                                                </a>
                                        @endif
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

                            {{-- Combo đi kèm --}}
                            <div class="col-12" id="review">
                                <div class="container">
                                    <div id="accordion">
                                        <div class="card">
                                            <div class="card-header" id="headingOne">
                                                <h5 class="mb-0">
                                                    <button class="btn btn-link btn-collapse font-weight-bold"
                                                        data-toggle="collapse" data-target="#collapseFive"
                                                        aria-expanded="true" aria-controls="collapseFive"> <i
                                                            class="fa fa-map" aria-hidden="true"></i>
                                                        Mua theo combo
                                                    </button>
                                                </h5>
                                            </div>
                                            <div id="collapseFive"
                                                class="collapse {{ Session::has('combo') ? 'show' : '' }}"
                                                aria-labelledby="headingOne" data-parent="#accordion">
                                                <div class="table-responsive">
                                                    <div class="table-wrapper">
                                                        <div class="col-md-12">
                                                            <form
                                                                action="{{ route('admin.product.addCombo', $product->id) }}"
                                                                method="post">
                                                                @csrf
                                                                <div class="form-group">
                                                                    <label class="font-weight-bold m-3"
                                                                        for="exampleFormControlTextarea1"> Thêm
                                                                        sản phẩm:</label>
                                                                    <div class="row">
                                                                        <div class="col-md-9">
                                                                            <select class="js-example-basic-multiple"
                                                                                style="width:100%" name="combo[]"
                                                                                multiple="multiple">
                                                                                @foreach ($all_products as $phukien)
                                                                                    <option value="{{ $phukien->id }}">
                                                                                        {{ $phukien->name }}
                                                                                    </option>
                                                                                @endforeach
                                                                            </select>
                                                                        </div>
                                                                        <div class="col-md-3">
                                                                            <button type="submit"
                                                                                class="tbn-mausp btn btn-success"><i
                                                                                    class="fas fa-plus-circle"></i>
                                                                                Thêm
                                                                            </button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </form>
                                                            @foreach ($product->products as $prod)
                                                                <div class="alert alert-primary alert-dismissible fade show"
                                                                    role="alert">
                                                                    <strong>{{ $prod->name }}</strong>
                                                                    <button
                                                                        onclick="return deleteCombo({{ $prod->id }}, {{ $product->id }})"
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
                                </div>
                            </div>

                            {{-- Câu hỏi --}}
                            <div class="col-12" id="review">
                                <div class="container">
                                    <div id="accordion">
                                        <div class="card">
                                            <div class="card-header" id="headingOne">
                                                <h5 class="mb-0">
                                                    <button class="btn btn-link btn-collapse font-weight-bold"
                                                        data-toggle="collapse" data-target="#collapseQA"
                                                        aria-expanded="true" aria-controls="collapseQA"> <i
                                                            class="fa fa-map" aria-hidden="true"></i>
                                                        Câu hỏi & chính sách
                                                    </button>
                                                </h5>
                                            </div>
                                            <div id="collapseQA"
                                                class="collapse {{ Session::has('review') ? 'show' : '' }}"
                                                aria-labelledby="headingOne" data-parent="#accordion">
                                                <div class="table-responsive">
                                                    <div class="table-wrapper">
                                                        <div class="col-md-12">
                                                            <form
                                                                action="{{ route('admin.product.addQuestion', $product->id) }}"
                                                                method="post">
                                                                @csrf
                                                                <div class="form-group">
                                                                    <label class="font-weight-bold m-3"
                                                                        for="exampleFormControlTextarea1"> Thêm
                                                                        câu hỏi:</label>
                                                                    <div class="row">
                                                                        <div class="col-md-9">
                                                                            <select class="js-example-basic-multiple"
                                                                                style="width:100%" name="question[]"
                                                                                multiple="multiple">
                                                                                @foreach ($questions as $question)
                                                                                    <option value="{{ $question->id }}">
                                                                                        {{ $question->question }}
                                                                                    </option>
                                                                                @endforeach
                                                                            </select>
                                                                        </div>
                                                                        <div class="col-md-3">
                                                                            <button type="submit"
                                                                                class="tbn-mausp btn btn-success"><i
                                                                                    class="fas fa-plus-circle"></i>
                                                                                Thêm
                                                                            </button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </form>
                                                            @foreach ($product->policies as $policy)
                                                                <div class="alert alert-primary alert-dismissible fade show"
                                                                    role="alert">
                                                                    <strong>{{ $policy->question }}</strong>
                                        @if(auth()->user()->isAdminOrSuper())
                                                                    <button
                                                                        onclick="return deleteQuestion({{ $policy->id }}, {{ $product->id }})"
                                                                        type="button" class="close" data-dismiss="alert"
                                                                        aria-label="Close"><span
                                                                            aria-hidden="true">×</span></button>
                                        @endif
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                        <div class="col-md-12">
                                                            <form
                                                                action="{{ route('admin.product.editQuestion', $product->id) }}"
                                                                method="post">
                                                                @csrf
                                                                <div class="form-group">
                                                                    <label class="font-weight-bold m-3">Câu hỏi riêng:</label>
                                                                    <div class="row">
                                                                        <div class="col-md-12">
                                                                            <input type="text" class="form-control" name="p_title1" placeholder="Tiêu đề câu hỏi và chính sách 1" value="{{ $product->p_title1 }}">
                                                                        </div>
                                                                        <div class="col-md-12 mt-3">
                                                                            <textarea class="form-control" id="editor1" name="p_description1" placeholder="Nội dung trả lời 1">{{ $product->p_description1 }}</textarea>
                                                                        </div>
                                                                        <div class="col-md-12 mt-4">
                                                                            <input type="text" class="form-control" name="p_title2" placeholder="Tiêu đề câu hỏi và chính sách 2" value="{{ $product->p_title2 }}">
                                                                        </div>
                                                                        <div class="col-md-12 mt-3">
                                                                            <textarea class="form-control" id="editor2" name="p_description2" placeholder="Nội dung trả lời 2">{{ $product->p_description2 }}</textarea>
                                                                        </div>
                                                                        <div class="col-md-12 mt-4">
                                                                            <input type="text" class="form-control" name="p_title3" placeholder="Tiêu đề câu hỏi và chính sách 3" value="{{ $product->p_title3 }}">
                                                                        </div>
                                                                        <div class="col-md-12 mt-3">
                                                                            <textarea class="form-control" id="editor3" name="p_description3" placeholder="Nội dung trả lời 3">{{ $product->p_description3 }}</textarea>
                                                                        </div>
                                                                        <div class="col-md-12 mt-4">
                                                                            <input type="text" class="form-control" name="p_title4" placeholder="Tiêu đề câu hỏi và chính sách 4" value="{{ $product->p_title4 }}">
                                                                        </div>
                                                                        <div class="col-md-12 mt-3">
                                                                            <textarea class="form-control" id="editor4" name="p_description4" placeholder="Nội dung trả lời 4">{{ $product->p_description4 }}</textarea>
                                                                        </div>
                                                                        <div class="col-md-12 text-center">
                                                                            <button type="submit"
                                                                                class="tbn-mausp btn btn-success"><i
                                                                                    class="fas fa-plus-circle"></i>
                                                                                Thêm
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
                                </div>
                            </div>
                            
                            <div class="col-12" id="question">
                                <div class="container">
                                    <div id="accordion">
                                        <div class="card">
                                            <div class="card-header" id="headingOne">
                                                <h5 class="mb-0">
                                                    <button class="btn btn-link btn-collapse font-weight-bold"
                                                        data-toggle="collapse" data-target="#collapseQAB"
                                                        aria-expanded="true" aria-controls="collapseQAB"> <i
                                                            class="fa fa-map" aria-hidden="true"></i>
                                                        Câu hỏi & chính sách bên dưới
                                                    </button>
                                                </h5>
                                            </div>
                                            <div id="collapseQAB"
                                                class="collapse {{ Session::has('question') ? 'show' : '' }}"
                                                aria-labelledby="headingOne" data-parent="#accordion">
                                                <div class="table-responsive">
                                                    <div class="table-wrapper">
                                                        <div class="col-md-12">
                                                            <form
                                                                action="{{ route('admin.product.addBotQuestion', $product->id) }}"
                                                                method="post">
                                                                @csrf
                                                                <div class="form-group">
                                                                    <label class="font-weight-bold m-3"
                                                                        for="exampleFormControlTextarea1"> Thêm
                                                                        câu hỏi:</label>
                                                                    <div class="row">
                                                                        <div class="col-md-9">
                                                                            <select class="js-example-basic-multiple"
                                                                                style="width:100%" name="question[]"
                                                                                multiple="multiple">
                                                                                @foreach ($questions as $question)
                                                                                    <option value="{{ $question->id }}">
                                                                                        {{ $question->question }}
                                                                                    </option>
                                                                                @endforeach
                                                                            </select>
                                                                        </div>
                                                                        <div class="col-md-3">
                                                                            <button type="submit"
                                                                                class="tbn-mausp btn btn-success"><i
                                                                                    class="fas fa-plus-circle"></i>
                                                                                Thêm
                                                                            </button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </form>
                                                            @foreach ($product->policy as $policy)
                                                                <div class="alert alert-primary alert-dismissible fade show"
                                                                    role="alert">
                                                                    <strong>{{ $policy->question }}</strong>
                                        @if(auth()->user()->isAdminOrSuper())
                                                                    <button
                                                                        onclick="return deleteQuestion({{ $policy->id }}, {{ $product->id }})"
                                                                        type="button" class="close" data-dismiss="alert"
                                                                        aria-label="Close"><span
                                                                            aria-hidden="true">×</span></button>
                                        @endif
                                                                </div>
                                                            @endforeach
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
                                    <label class="font-weight-bold" for="inputEmail4">Tên màu sắc:</label>
                                    <input type="text" class="form-control" id="inputEmail4" placeholder="Nhập tên màu:"
                                        name="name">
                                </div>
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

<script src="/templates/admin/ckeditor/ckeditor.js"></script>
    <script type="text/javascript">
        CKEDITOR.replace( 'editor',
        {
            filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
            filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token=',
            filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
            filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token=',
            showWordCount: true,
        });
        CKEDITOR.replace( 'editor1',
        {
            filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
            filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token=',
            filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
            filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token=',
            showWordCount: true,
        });
        CKEDITOR.replace( 'editor2',
        {
            filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
            filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token=',
            filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
            filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token=',
            showWordCount: true,
        });
        CKEDITOR.replace( 'editor3',
        {
            filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
            filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token=',
            filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
            filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token=',
            showWordCount: true,
        });
        CKEDITOR.replace( 'editor4',
        {
            filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
            filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token=',
            filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
            filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token=',
            showWordCount: true,
        });
        $(document).ready(function() {
            $('#example1').DataTable({
                order: [
                    [0, "desc"]
                ],
            });
        });

        function getActiveConfig(id) {
            $.ajax({
                url: '{{ route('admin.product.activeConfig') }}',
                method: 'get',
                data: {
                    id: id
                },
                success: function(data) {
                    $('#config-'+id).html(data);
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

    </script>
@endsection
