@extends('templates.admin.master')
@section('content')
    @include('admin.product._index_modern', [
        'items' => $alaptops,
        'stats' => $stats ?? [],
        'pageTitle' => 'Quản lý Linh kiện Laptop',
        'routeName' => 'admin.product.a-laptop',
        'types' => ['linh-kien-laptop'],
        'showPageFilter' => false,
        'showBoxFilter' => true,
        'showExport' => true,
    ])
@endsection
