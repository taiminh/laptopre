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
                                <h5 class="m-b-10">Quản lý giá trị</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.metadata.index') }}">Quản lý giá trị</a></li>
                                <li class="breadcrumb-item">Sửa giá trị</li>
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
                            <form action="{{ route('admin.metadata.update', $metadata->id) }}" method="post" enctype="multipart/form-data">
                                @method('PUT')
                                @csrf
                                <div class="form-row">
                                    <div class="form-group col-md-12 fill">
                                        <label for="key">Đường dẫn(*):</label>
                                        <p>{{ $metadata->key }}</p>
                                        <input type="text" class="form-control d-none" id="key" placeholder="Đường dẫn cơ bản"
                                            name="key" value="{{ $metadata->key }}" />
                                        @if ($errors->has('key'))
                                            <span class="text-danger">{{ $errors->first('key') }}</span>
                                        @endif
                                    </div>
                                </div>
                                @if($metadata->key == 'header_phone')
                                <div class="form-row">
                                    <div clas="form-group col-md-12 fill" style="width:100%">
                                        <label for="value">Nội dung chuẩn(*):</label>
                                        <textarea class="form-control" id="value" rows="7" disabled>{{ '<div class="sub">
                                            <div class="item">
                                            <span class="span-1">Khách hàng lẻ</span>
                                            <span>Zalo/Call/Viber: 096 9936 777 - Mr.Bằng</span>
                                            <span>Zalo/Call/Viber: 096 888 6363 - Mr.Xuân</span>
                                            <span>Zalo/Call/Viber: 094 219 1368 - Mrs.Hương</span>
                                            </div>
                                            <div class="item">
                                            <span class="span-1">Bán hàng doanh nghiệp</span>
                                            <span>Zalo/Call/Viber: 0949 121 368 - Ms.Hương</span>
                                            </div>
                                            <div class="item">
                                            <span class="span-1">Liên hệ hợp tác</span>
                                            <span>Zalo/Call/Viber: 0931 978 999 - Mr.Thanh</span>
                                            </div>
                                            </div>' }}</textarea>
                                        @if ($errors->has('value'))
                                            <span class="text-danger">{{ $errors->first('value') }}</span>
                                        @endif
                                    </div>
                                </div>
                                @endif
                                @if($metadata->key == 'footer_phone')
                                <div class="form-row">
                                    <div clas="form-group col-md-12 fill" style="width:100%">
                                        <label for="value">Nội dung chuẩn(*):</label>
                                        <textarea class="form-control" id="value" rows="7" disabled >{{ '
<h5> Đà Nẵng</h5><span class="animate-border border-black"></span>
<div class="advice">
<p>Tư vấn mua hàng (Cơ sở 1)</p>
<a href="">0931 978 999</a> <span>(24 Thái Thị Bôi)</span>
</div>
<div class="advice">
<p>Tư vấn mua hàng (Cơ sở 2)</p>
<a href=""> 096 9936 777</a> <span>(143 Hàm Nghi)</span>
</div>
<div class="advice">
<p>Tư vấn mua hàng (Cơ sở 3)</p>
<a href="">096 888 6363</a> <span>(28 Lê Trọng Tấn)</span>
</div>

</div>
<div class="col-md-6">
<h5> Hà Nội</h5>
<div class="advice">
<p>Tư vấn mua hàng</p>
<a href="">0949 121 368</a> <span>(97-99 Lê Thanh Nghị)</span>
</div>

<h5 class="pt-1"> Hồ Chí Minh</h5>
<div class="advice">
<p>Bảo hành</p>
<span><a href="">Mr.Đạt: 070 814 6554</a>(235 Lê Đình Cẩn, P Tân Đạo, Q Bình Tân, TP.HCM)</span><br>
</div>

</div>
<div class="col-md-12">
<h5> TP. Huế</h5>
<div class="advice">
<p>Tư vấn mua hàng</p>
<a href="">096 888 6363 - 094912 1368</a> <span>(264 Hùng Vương)</span>
</div>
<p>Mua Laptop : Mr.Đạt 096 888 6363 – Mr.Xuân 094912 1368 </p>
<p>Mua máy bàn: Mr.Khải: 032 7943368 – Linh,Phụ Kiện : Ms.Thôi: 090 5096628</p>
</div>
</div>
</div>
<div class="col-md-4">
<h5> Trung tâm bảo hành </h5>
<p style="margin-bottom: 5px;"><strong>Địa chỉ: TP. Đà Nẵng,</strong> 20&nbsp;Thái Thị Bôi, Quận Thanh Khê <a href="http://wincare.vn"><span style="color:#0099ff;">WINCARE.VN&nbsp;</span></a></p>
<p style="margin-bottom: 5px;"><strong>Địa chỉ:&nbsp;TP.Hà Nội,</strong>&nbsp;97 - 99 Lê Thanh Nghị, Q. Hai Bà Trưng&nbsp;</p>
<p style="margin-bottom: 5px;"><strong>Địa chỉ:&nbsp;TP.HCM,&nbsp;</strong>&nbsp;235 Lê Đình Cẩn, P Tân Đạo, Q Bình Tân
</p>
</div>
</div>' }}</textarea>
                                        @if ($errors->has('value'))
                                            <span class="text-danger">{{ $errors->first('value') }}</span>
                                        @endif
                                    </div>
                                </div>
                                @endif
                                <div class="form-row">
                                    <div clas="form-group col-md-12 fill" style="width:100%">
                                        <label for="value">Nội dung(*):</label>
                                        <textarea class="form-control" id="value" rows="7"
                                            name="value">{{ $metadata->value }}</textarea>
                                        @if ($errors->has('value'))
                                            <span class="text-danger">{{ $errors->first('value') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <button type="submit" class="px-4 btn mt-3 btn-primary">Sửa</button>
                            </form>
                        </div>
                        <!-- Edit Modal HTML -->
                    </div>
                </div>
                <!-- [ sample-page ] end -->
            </div>
            <!-- [ Main Content ] end -->
        </div>
    </div>
@endsection
