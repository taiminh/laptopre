@extends('templates.admin.master')
@section('content')
    @include('admin.product._index_modern', [
        'items' => $ramlaptops,
        'stats' => $stats ?? [],
        'pageTitle' => 'Quản lý RAM, SSD & Hàng thanh lý',
        'routeName' => 'admin.product.ramlaptop',
        'types' => ['ram-laptop', 'ram-desktop', 'ssd', 'hang-thanh-ly'],
        'showPageFilter' => false,
        'showBoxFilter' => false,
        'showExport' => true,
    ])
@endsection
