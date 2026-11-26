@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
{{-- Banner sapaan + penjualan kasir ini hari ini (tanpa HPP/laba) --}}
<div class="tf-hero p-4 p-lg-5 mb-3">
    <i class="bi bi-shop tf-hero-icon"></i>
    <div class="position-relative">
        <div class="fs-4">Halo,</div>
        <div class="fs-2 fw-bold mb-3">{{ auth()->user()->name }}</div>
        <div class="small text-white-50 fw-semibold">Omzetku hari ini · {{ today()->format('d/m/Y') }}</div>
        <div class="tf-hero-value">Rp {{ number_format($today['omzet'], 0, ',', '.') }}</div>
        <div class="mt-1">{{ $today['sales_count'] }} transaksi. Selamat bertugas!</div>
    </div>
</div>

<a href="{{ route('pos.index') }}" class="btn btn-primary btn-lg w-100 mb-3 py-3">
    <i class="bi bi-cart3"></i> Buka Kasir
</a>

@include('partials.quick-links', ['links' => [
    ['Produk', 'products.index', 'box-seam'],
    ['Riwayat', 'sales.index', 'receipt'],
    ['Menu', 'menu', 'grid'],
]])

<div class="row g-3">
    <div class="col-xl-6">
        @include('dashboard.low-stock')
    </div>
</div>
@endsection
