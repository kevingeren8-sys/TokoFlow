@extends('layouts.app')

@section('title', 'Pengingat')

@section('content')
<x-page-header title="Pengingat" :subtitle="'Jatuh tempo dalam '.config('toko.due_soon_days').' hari atau sudah lewat, dan stok menipis'" />

<div class="row g-3">
    <div class="col-xl-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-truck"></i> Utang ke supplier ({{ $payables->count() }})</h2>
                <div class="list-group list-group-flush">
                    @forelse ($payables as $debt)
                        <a href="{{ route('payables.show', $debt) }}" class="list-group-item list-group-item-action px-0">
                            <div class="d-flex justify-content-between gap-2">
                                <span class="fw-semibold">{{ $debt->supplier->name }}</span>
                                <x-rupiah :value="$debt->remaining()" class="fw-semibold" />
                            </div>
                            <small class="text-secondary">{{ $debt->purchase->number }} · jatuh tempo @include('partials.debt.due-badge')</small>
                        </a>
                    @empty
                        <p class="text-secondary mb-0">Tidak ada utang yang perlu diingatkan.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-people"></i> Piutang pelanggan ({{ $receivables->count() }})</h2>
                <div class="list-group list-group-flush">
                    @forelse ($receivables as $debt)
                        <a href="{{ route('receivables.show', $debt) }}" class="list-group-item list-group-item-action px-0">
                            <div class="d-flex justify-content-between gap-2">
                                <span class="fw-semibold">{{ $debt->customer->name }}</span>
                                <x-rupiah :value="$debt->remaining()" class="fw-semibold" />
                            </div>
                            <small class="text-secondary">{{ $debt->sale->number }} · jatuh tempo @include('partials.debt.due-badge')</small>
                        </a>
                    @empty
                        <p class="text-secondary mb-0">Tidak ada piutang yang perlu diingatkan.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-box-seam"></i> Stok menipis ({{ $lowStockProducts->count() }})</h2>
                    <a href="{{ route('products.index', ['low_stock' => 1]) }}" class="small">Buka di daftar produk</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th class="text-end">Stok</th>
                                <th class="text-end">Stok minimum</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lowStockProducts as $product)
                                <tr>
                                    <td><a href="{{ route('products.show', $product) }}" class="text-decoration-none">{{ $product->name }}</a></td>
                                    <td class="text-end text-danger fw-semibold">{{ $product->stock }} {{ $product->unit }}</td>
                                    <td class="text-end">{{ $product->min_stock }} {{ $product->unit }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-secondary py-3">Semua stok aman.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
