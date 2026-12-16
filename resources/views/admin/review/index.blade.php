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
                                <h5 class="m-b-10">Quản lý bình luận</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="/admin"><i class="feather icon-home"></i></a>
                                </li>
                                <li class="breadcrumb-item">Quản lý bình luận</li>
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
                            <h5>Xét duyệt bình luận</h5>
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
                                        <!-- <li class="dropdown-item close-card"><a href="#!"><i
                                                    class="feather icon-trash"></i> remove</a></li> -->
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                        @include('errors.msg')

                            <div class="container">
                                <div class="">
                                    <div class="table-wrapper">
                                        <div class="table-title">
                                            <div class="row">
                                                <div class="col-sm-6">
                                                   
                                                </div>
                                            </div>
                                        </div>

                                        <table class="table table-striped table-bordered dt-responsive nowrap" id="example" style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Khách hàng</th>
                                                    <th>Sản phẩm</th>
                                                    <th>Nội dung &amp; Media</th>
                                                    <th>Đánh giá</th>
                                                    <th>Tình trạng</th>
                                                    <th>Chức năng</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($reviews as $key => $review)
                                                <tr>
                                                    <td>{{ $key+1 }}</td>
                                                    <td>
                                                        <strong>{{ $review->name }}</strong>
                                                        @if($review->phone)<div class="text-muted" style="font-size:12px;">{{ $review->phone }}</div>@endif
                                                        <div class="text-muted" style="font-size:11px;">{{ $review->created_at ? $review->created_at->format('d/m/Y H:i') : '' }}</div>
                                                    </td>
                                                    <td style="max-width: 200px; white-space: normal;">
                                                        {{ $review->product ? $review->product->name : ('SP #' . $review->product_id) }}
                                                    </td>
                                                    <td style="max-width: 320px; white-space: normal;">
                                                        <div>{{ $review->description }}</div>
                                                        @if(!empty($review->media_list))
                                                        <div style="display:flex; flex-wrap:wrap; gap:6px; margin-top:6px;">
                                                            @foreach($review->media_list as $m)
                                                                @if($m['is_video'])
                                                                    <a href="{{ $m['url'] }}" target="_blank" class="badge badge-dark p-2"><i class="fa fa-video"></i> Video</a>
                                                                @else
                                                                    <a href="{{ $m['url'] }}" target="_blank">
                                                                        <img src="{{ $m['url'] }}" alt="media" style="width:46px; height:46px; object-fit:cover; border-radius:4px; border:1px solid #ddd;">
                                                                    </a>
                                                                @endif
                                                            @endforeach
                                                        </div>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @for($i = 0; $i < $review->review; $i++)
                                                        <i class="fa fa-star" style="color:#ffc107"></i>
                                                        @endfor
                                                        @for($i = 5; $i > $review->review; $i--)
                                                        <i class="fa fa-star text-muted"></i>
                                                        @endfor
                                                    </td>
                                                    <td><span class="badge badge-warning">{{ $review->active ? 'Đã duyệt' : 'Chờ duyệt' }}</span></td>
                                                    <td>
                                                        <a href="{{ route('admin.review.accept', $review->id) }}" class="btn btn-info btn-sm"><i
                                                                class="feather icon-check"></i>&nbsp;Duyệt </a>
                                                        <a href="{{ route('admin.review.delete', $review->id) }}" onclick="return confirm('Xóa đánh giá này?')" class="btn btn-danger btn-sm"><i
                                                                class="feather icon-trash-2"></i>&nbsp;Xoá </a>
                                                    </td>
                                                </tr>
                                                @endforeach

                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Khách hàng</th>
                                                    <th>Sản phẩm</th>
                                                    <th>Nội dung &amp; Media</th>
                                                    <th>Đánh giá</th>
                                                    <th>Tình trạng</th>
                                                    <th>Chức năng</th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Edit Modal HTML -->

                    </div>

                </div>
                <!-- [ sample-page ] end -->
            </div>
            <!-- [ Main Content ] end -->
        </div>
    </div>

    <script>
$(document).ready(function() {
    $('#example').DataTable({
    });
});
    </script>
@endsection