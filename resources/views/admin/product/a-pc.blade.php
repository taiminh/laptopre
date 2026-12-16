@extends('templates.admin.master')
@section('content')
    @include('admin.product._index_modern', [
        'items' => $apcs,
        'stats' => $stats ?? [],
        'pageTitle' => 'Quản lý Linh kiện PC',
        'routeName' => 'admin.product.a-pc',
        'types' => ['linh-kien-pc'],
        'showPageFilter' => false,
        'showBoxFilter' => true,
        'showExport' => true,
    ])
@endsection
