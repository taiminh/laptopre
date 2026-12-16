@extends('templates.admin.master')
@section('content')
    @include('admin.product._index_modern', [
        'items' => $phanmems,
        'stats' => $stats ?? [],
        'pageTitle' => 'Quản lý Phần mềm bản quyền',
        'routeName' => 'admin.product.phanmem',
        'types' => ['phan-mem'],
        'showPageFilter' => false,
        'showBoxFilter' => true,
        'showExport' => true,
    ])
@endsection
