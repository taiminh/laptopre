@extends('templates.admin.master')
@section('content')
    @include('admin.product._index_modern', [
        'items' => $pcs,
        'stats' => $stats ?? [],
        'pageTitle' => 'Quản lý Máy bàn (PC)',
        'routeName' => 'admin.product.pc',
        'types' => ['may-ban'],
        'showPageFilter' => false,
        'showBoxFilter' => true,
        'showExport' => true,
    ])
@endsection
