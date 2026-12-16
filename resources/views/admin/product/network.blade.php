@extends('templates.admin.master')
@section('content')
    @include('admin.product._index_modern', [
        'items' => $networks,
        'stats' => $stats ?? [],
        'pageTitle' => 'Quản lý Thiết bị mạng',
        'routeName' => 'admin.product.network',
        'types' => ['thiet-bi-mang'],
        'showPageFilter' => false,
        'showBoxFilter' => true,
        'showExport' => true,
    ])
@endsection
