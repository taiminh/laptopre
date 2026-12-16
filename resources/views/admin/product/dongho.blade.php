@extends('templates.admin.master')
@section('content')
    @include('admin.product._index_modern', [
        'items' => $donghos,
        'stats' => $stats ?? [],
        'pageTitle' => 'Quản lý Đồng hồ thông minh',
        'routeName' => 'admin.product.dongho',
        'types' => ['dong-ho-thong-minh'],
        'showPageFilter' => false,
        'showBoxFilter' => true,
        'showExport' => true,
    ])
@endsection
