@extends('layouts.app')

@section('title', 'Riwayat Stok')

@section('content')
<x-page-header title="Riwayat Stok" subtitle="Semua perubahan stok: barang masuk, penjualan, barang keluar, dan stok opname" />

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="GET" action="{{ route('stock-movements.index') }}" class="row g-2 mb-3">
            <div class="col-12 col-xl-4">
                <input type="search" name="search" value="{{ $filters['search'] }}" class="form-control"
                       placeholder="Cari nama produk atau barcode..." aria-label="Cari produk">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-control" aria-label="Dari tanggal">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-control" aria-label="Sampai tanggal">
            </div>
            <div class="col-8 col-md-3 col-xl-2">
                <select name="type" class="form-select" aria-label="Jenis">
                    <option value="">Semua jenis</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-4 col-md-3 col-xl-2 d-grid">
                <button type="submit" class="btn btn-outline-secondary">Terapkan</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Produk</th>
                        <th>Jenis</th>
                        <th class="text-end">Perubahan</th>
                        <th class="text-end">Stok akhir</th>
                        <th>Sumber</th>
                        <th>Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td>{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                            <td><a href="{{ route('products.show', $movement->product) }}" class="text-decoration-none">{{ $movement->product->name }}</a></td>
                            <td><span class="badge text-bg-light border">{{ $movement->type->label() }}</span></td>
                            <td class="text-end">@include('stock-movements.quantity')</td>
                            <td class="text-end">{{ $movement->stock_after }} {{ $movement->product->unit }}</td>
                            <td>@include('stock-movements.source')</td>
                            <td>{{ $movement->user->name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">Belum ada perubahan stok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $movements->links() }}
        </div>
    </div>
</div>
@endsection
