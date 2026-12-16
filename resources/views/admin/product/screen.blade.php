@extends('templates.admin.master')
@section('content')
    @include('admin.product._index_modern', [
        'items' => $screens,
        'stats' => $stats ?? [],
        'pageTitle' => 'Quản lý Màn hình máy tính',
        'routeName' => 'admin.product.screen',
        'types' => ['man-hinh-may-tinh'],
        'showPageFilter' => false,
        'showBoxFilter' => true,
        'showExport' => true,
    ])
@endsection
