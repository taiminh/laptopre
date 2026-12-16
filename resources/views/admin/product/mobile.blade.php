@extends('templates.admin.master')
@section('content')
    @include('admin.product._index_modern', [
        'items' => $mobiles,
        'stats' => $stats ?? [],
        'pageTitle' => 'Quản lý Điện thoại',
        'routeName' => 'admin.product.mobile',
        'types' => ['dien-thoai'],
        'showPageFilter' => false,
        'showBoxFilter' => true,
        'showExport' => true,
    ])
@endsection
