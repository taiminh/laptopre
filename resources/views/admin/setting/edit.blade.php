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
                                <h5 class="m-b-10">Quản lý cài đặt</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.setting.index') }}">Quản lý cài đặt</a></li>
                                <li class="breadcrumb-item">Sửa cài đặt</li>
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
                        @php
                            $is_picture = @getimagesize('https://laptopre.vn' . $setting->value);
                        @endphp
                        <div class="card-body">
                            @include('errors.msg')
                            <form action="{{ route('admin.setting.update', $setting->id) }}" method="post" enctype="multipart/form-data">
                                @csrf
                                @method('put')
                                <div class="form-row">
                                    <div class="form-group col-md-12 fill">
                                        <label for="key">Từ khoá(*):</label>
                                        <input type="text" class="form-control" id="key" placeholder="Từ khoá"
                                            name="key" value="{{ $setting->key }}" >
                                        @if ($errors->has('key'))
                                            <span class="text-danger">{{ $errors->first('key') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-check">
                                      <input class="form-check-input" type="checkbox" value="1" id="choosePicture" name="isPicture" @if($is_picture) checked @endif />
                                      <label class="form-check-label" for="choosePicture">
                                        Đổi sang tải ảnh
                                      </label>
                                    </div>
                                </div>
                                
                                <div class="form-row text-area-value @if($is_picture) d-none @endif">
                                    <div class="form-group col-md-12 fill">
                                        <label for="area_value">Giá trị(*):</label>
                                        <textarea class="form-control" name="value" placeholder="Giá trị" id="area_value">{{ $setting->value }}</textarea>
                                        @if ($errors->has('value'))
                                            <span class="text-danger">{{ $errors->first('value') }}</span>
                                        @endif
                                    </div>
                                </div>
                                
                                <div class="form-row file-value @if(!$is_picture) d-none @endif">
                                    <div class="form-group col-md-12 fill">
                                        <label for="file_value">Giá trị(*):</label>
                                        <input type="file" accept="image/*" class="form-control" name="value" id="file_value" data-std-key-source="#key">
                                        @if ($errors->has('value'))
                                            <span class="text-danger">{{ $errors->first('value') }}</span>
                                        @endif
                                    </div>
                                </div>
                                @if($is_picture)
                                <div class="form-group col-md-12 fill">
                                    <img width="400px" src="{{ $setting->value }}" />
                                <div class="form-group col-md-12 fill">
                                @endif
                                <button type="submit" class="px-4 btn mt-3 btn-primary">Đăng</button>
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
    <script type="text/javascript">
    $('#choosePicture').on('change', function(e) {
        var choose = $('#choosePicture').is(":checked");
        if(choose){
            $('.text-area-value').addClass('d-none');
            $('#area_value').val('');
            $('.file-value').removeClass('d-none');
        }else{
            $('.text-area-value').removeClass('d-none');
            $('#file_value').val('');
            $('.file-value').addClass('d-none');
        }
    });
</script>
@endsection
