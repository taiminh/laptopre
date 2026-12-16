@extends('templates.admin.master')
@section('content')
    @include('admin.product._index_modern', [
        'items' => $storages,
        'stats' => $stats ?? [],
        'pageTitle' => 'Quản lý Thiết bị lưu trữ',
        'routeName' => 'admin.product.storage',
        'types' => ['thiet-bi-luu-tru'],
        'showPageFilter' => false,
        'showBoxFilter' => true,
        'showExport' => true,
    ])
@endsection
