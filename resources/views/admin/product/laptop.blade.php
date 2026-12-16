@extends('templates.admin.master')
@section('content')
    @include('admin.product._index_modern', [
        'items' => $laptops,
        'stats' => $stats ?? [],
        'pageTitle' => 'Quản lý Laptop',
        'routeName' => 'admin.product.laptop',
        'types' => ['laptop'],
        'showPageFilter' => true,
        'showBoxFilter' => true,
        'showExport' => true,
    ])
@endsection
