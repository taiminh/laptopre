@extends('templates.admin.master')
@section('content')
    @include('admin.product._index_modern', [
        'items' => $tablets,
        'stats' => $stats ?? [],
        'pageTitle' => 'Quản lý Máy tính bảng',
        'routeName' => 'admin.product.tablet',
        'types' => ['may-tinh-bang'],
        'showPageFilter' => false,
        'showBoxFilter' => true,
        'showExport' => true,
    ])
@endsection
