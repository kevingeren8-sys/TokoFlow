@extends('layouts.app')

@section('title', 'Barang Keluar')

@section('content')
<x-page-header title="Barang Keluar" subtitle="Barang rusak, kedaluwarsa, hilang, retur, atau dipakai sendiri">
    <a href="{{ route('stock-outs.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Catat Barang Keluar
    </a>
</x-page-header>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="GET" action="{{ route('stock-outs.index') }}" class="row g-2 mb-3">
            <div class="col-12 col-xl-4">
                <input type="search" name="search" value="{{ $filters['search'] }}" class="form-control"
                       placeholder="Cari nomor atau produk..." aria-label="Cari">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-control" aria-label="Dari tanggal">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-control" aria-label="Sampai tanggal">
            </div>
            <div class="col-8 col-md-3 col-xl-2">
                <select name="reason" class="form-select" aria-label="Alasan">
                    <option value="">Semua alasan</option>
                    @foreach ($reasons as $reason)
                        <option value="{{ $reason->value }}" @selected($filters['reason'] === $reason->value)>{{ $reason->label() }}</option>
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
                        <th>Nomor</th>
                        <th>Tanggal</th>
                        <th>Produk</th>
                        <th class="text-end">Jumlah</th>
                        <th>Alasan</th>
                        <th class="text-end">Kerugian (modal)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stockOuts as $stockOut)
                        <tr>
                            <td><a href="{{ route('stock-outs.show', $stockOut) }}" class="fw-semibold text-decoration-none">{{ $stockOut->number }}</a></td>
                            <td>{{ $stockOut->out_date->format('d/m/Y') }}</td>
                            <td>{{ $stockOut->product->name }}</td>
                            <td class="text-end">{{ $stockOut->quantity }} {{ $stockOut->product->unit }}</td>
                            <td><span class="badge text-bg-secondary">{{ $stockOut->reason->label() }}</span></td>
                            <td class="text-end text-danger"><x-rupiah :value="$stockOut->total_cost" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-4">Belum ada barang keluar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $stockOuts->links() }}
        </div>
    </div>
</div>
@endsection
