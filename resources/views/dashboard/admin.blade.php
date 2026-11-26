@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $rupiah = fn (int $value) => 'Rp '.number_format($value, 0, ',', '.');
@endphp

@section('content')
<x-page-header title="Dashboard" :subtitle="'Halo, '.auth()->user()->name.'. Ringkasan toko per '.today()->format('d/m/Y').'.'">
    <a href="{{ route('reports.index') }}" class="btn btn-outline-primary"><i class="bi bi-graph-up"></i> Laporan</a>
    <a href="{{ route('pos.index') }}" class="btn btn-primary"><i class="bi bi-cart3"></i> Kasir</a>
</x-page-header>

{{-- Hari ini dan bulan ini --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        @include('partials.stat-card', ['title' => 'Omzet hari ini', 'icon' => 'cash-stack', 'value' => $rupiah($today['omzet']), 'note' => $today['sales_count'].' penjualan'])
    </div>
    <div class="col-6 col-xl-3">
        @include('partials.stat-card', ['title' => 'Laba kotor hari ini', 'icon' => 'graph-up-arrow', 'value' => $rupiah($today['profit']), 'note' => 'HPP '.$rupiah($today['hpp'])])
    </div>
    <div class="col-6 col-xl-3">
        @include('partials.stat-card', ['title' => 'Omzet bulan ini', 'icon' => 'calendar3', 'value' => $rupiah($month['omzet']), 'note' => $month['sales_count'].' penjualan'])
    </div>
    <div class="col-6 col-xl-3">
        @include('partials.stat-card', ['title' => 'Laba kotor bulan ini', 'icon' => 'piggy-bank', 'value' => $rupiah($month['profit']), 'note' => 'Margin '.number_format($month['margin'], 1, ',', '.').'%'])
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
