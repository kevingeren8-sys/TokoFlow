@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<x-page-header title="Dashboard" :subtitle="'Halo, '.auth()->user()->name.'. Selamat bertugas!'" />

<div class="row g-3">
    <div class="col-md-6 col-xl-4">
        <a href="{{ route('pos.index') }}" class="card border-0 shadow-sm h-100 text-bg-primary text-decoration-none">
            <div class="card-body d-flex align-items-center gap-3">
                <i class="bi bi-cart3 display-5"></i>
                <div>
                    <div class="fs-4 fw-bold">Buka Kasir</div>
                    <div class="small">Scan barang dan terima pembayaran</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3 col-xl-4">
        @include('partials.stat-card', ['title' => 'Penjualanku hari ini', 'icon' => 'receipt', 'value' => $today['sales_count'], 'note' => 'transaksi'])
    </div>
    <div class="col-6 col-md-3 col-xl-4">
        @include('partials.stat-card', ['title' => 'Omzetku hari ini', 'icon' => 'cash-stack', 'value' => 'Rp '.number_format($today['omzet'], 0, ',', '.'), 'note' => null])
    </div>

    <div class="col-xl-6">
        @include('dashboard.low-stock')
    </div>
</div>
@endsection
