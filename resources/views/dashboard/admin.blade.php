@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $rupiah = fn (int $value) => 'Rp '.number_format($value, 0, ',', '.');
@endphp

@section('content')
{{-- Banner sapaan + omzet hari ini --}}
<div class="tf-hero p-4 p-lg-5 mb-3">
    <i class="bi bi-shop tf-hero-icon"></i>
    <div class="position-relative">
        <div class="fs-4">Halo,</div>
        <div class="fs-2 fw-bold mb-3">{{ auth()->user()->name }}</div>
        <div class="small text-white-50 fw-semibold">Omzet hari ini · {{ today()->format('d/m/Y') }}</div>
        <div class="tf-hero-value">{{ $rupiah($today['omzet']) }}</div>
        <div class="mt-1">{{ $today['sales_count'] }} penjualan</div>
    </div>
</div>

{{-- Ikon cepat --}}
@include('partials.quick-links', ['links' => [
    ['Kasir', 'pos.index', 'cart3'],
    ['Barang Masuk', 'purchases.create', 'box-arrow-in-down'],
    ['Stok Opname', 'stock-adjustments.create', 'clipboard-check'],
    ['Laporan', 'reports.index', 'graph-up'],
]])

{{-- Laba hari ini dan bulan ini --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        @include('partials.stat-card', ['title' => 'Laba kotor hari ini', 'icon' => 'graph-up-arrow', 'value' => $rupiah($today['profit']), 'note' => 'HPP '.$rupiah($today['hpp']), 'link' => route('reports.index', ['from' => today()->toDateString(), 'to' => today()->toDateString()])])
    </div>
    <div class="col-6 col-md-4">
        @include('partials.stat-card', ['title' => 'Omzet bulan ini', 'icon' => 'calendar3', 'value' => $rupiah($month['omzet']), 'note' => $month['sales_count'].' penjualan', 'link' => route('reports.index')])
    </div>
    <div class="col-6 col-md-4">
        @include('partials.stat-card', ['title' => 'Laba kotor bulan ini', 'icon' => 'piggy-bank', 'value' => $rupiah($month['profit']), 'note' => 'Margin '.number_format($month['margin'], 1, ',', '.').'%', 'link' => route('reports.index')])
    </div>
</div>

<div class="row g-3">
    {{-- Grafik 30 hari --}}
    <div class="col-xl-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Omzet harian (30 hari terakhir)</h2>
                @include('partials.daily-chart', ['chartLabel' => 'Grafik omzet harian 30 hari terakhir'])
            </div>
        </div>
    </div>

    {{-- Produk terlaris --}}
    <div class="col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Terlaris bulan ini</h2>
                <ol class="list-group list-group-flush list-group-numbered">
                    @forelse ($bestSellers as $row)
                        <li class="list-group-item px-0 d-flex justify-content-between gap-2">
                            <span class="me-auto ms-1">{{ $row['name'] }}</span>
                            <span class="text-secondary text-nowrap">{{ $row['quantity'] }} {{ $row['unit'] }}</span>
                        </li>
                    @empty
                        <li class="list-group-item px-0 text-secondary">Belum ada penjualan bulan ini.</li>
                    @endforelse
                </ol>
            </div>
        </div>
    </div>

    {{-- Pengingat jatuh tempo --}}
    <div class="col-xl-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-bell"></i> Jatuh tempo</h2>
                    <a href="{{ route('reminders.index') }}" class="small">Lihat semua</a>
                </div>
                <div class="list-group list-group-flush">
                    @foreach ($payables as $debt)
                        <a href="{{ route('payables.show', $debt) }}" class="list-group-item list-group-item-action px-0">
                            <div class="d-flex justify-content-between gap-2">
                                <span><span class="badge text-bg-light border">Utang</span> {{ $debt->supplier->name }}</span>
                                <x-rupiah :value="$debt->remaining()" class="fw-semibold" />
                            </div>
                            <small class="text-secondary">@include('partials.debt.due-badge')</small>
                        </a>
                    @endforeach
                    @foreach ($receivables as $debt)
                        <a href="{{ route('receivables.show', $debt) }}" class="list-group-item list-group-item-action px-0">
                            <div class="d-flex justify-content-between gap-2">
                                <span><span class="badge text-bg-light border">Piutang</span> {{ $debt->customer->name }}</span>
                                <x-rupiah :value="$debt->remaining()" class="fw-semibold" />
                            </div>
                            <small class="text-secondary">@include('partials.debt.due-badge')</small>
                        </a>
                    @endforeach
                    @if ($payables->isEmpty() && $receivables->isEmpty())
                        <p class="text-secondary mb-0">Tidak ada utang atau piutang yang segera jatuh tempo.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Stok menipis --}}
    <div class="col-xl-6">
        @include('dashboard.low-stock')
    </div>
</div>
@endsection
