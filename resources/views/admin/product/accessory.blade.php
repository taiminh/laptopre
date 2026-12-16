@extends('templates.admin.master')
@section('content')
    @include('admin.product._index_modern', [
        'items' => $accessories,
        'stats' => $stats ?? [],
        'pageTitle' => 'Quản lý Phụ kiện',
        'routeName' => 'admin.product.accessory',
        'types' => ['phu-kien'],
        'showPageFilter' => false,
        'showBoxFilter' => true,
        'showExport' => true,
    ])
@endsection
