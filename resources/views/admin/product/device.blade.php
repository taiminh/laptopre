@extends('templates.admin.master')
@section('content')
    @include('admin.product._index_modern', [
        'items' => $devices,
        'stats' => $stats ?? [],
        'pageTitle' => 'Quản lý Thiết bị văn phòng',
        'routeName' => 'admin.product.device',
        'types' => ['thiet-bi-van-phong'],
        'showPageFilter' => false,
        'showBoxFilter' => true,
        'showExport' => true,
    ])
@endsection
