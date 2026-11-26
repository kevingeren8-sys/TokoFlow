@extends('layouts.app')

@section('title', 'Barang Masuk')

@section('content')
<x-page-header title="Barang Masuk" subtitle="Pembelian barang dari supplier">
    <a href="{{ route('purchases.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Catat Barang Masuk
    </a>
</x-page-header>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="GET" action="{{ route('purchases.index') }}" class="row g-2 mb-3">
            <div class="col-12 col-xl-4">
                <input type="search" name="search" value="{{ $filters['search'] }}" class="form-control"
                       placeholder="Cari nomor, faktur, atau supplier..." aria-label="Cari">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-control" aria-label="Dari tanggal">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-control" aria-label="Sampai tanggal">
            </div>
            <div class="col-8 col-md-3 col-xl-2">
                <select name="payment_type" class="form-select" aria-label="Pembayaran">
                    <option value="">Semua pembayaran</option>
                    @foreach ($paymentTypes as $type)
                        <option value="{{ $type->value }}" @selected($filters['payment_type'] === $type->value)>{{ $type->label() }}</option>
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
                        <th>Supplier</th>
                        <th>No. Faktur</th>
                        <th class="text-end">Jml Barang</th>
                        <th class="text-end">Total</th>
                        <th>Pembayaran</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td>
                                <a href="{{ route('purchases.show', $purchase) }}" class="fw-semibold text-decoration-none">{{ $purchase->number }}</a>
                            </td>
                            <td>{{ $purchase->purchase_date->format('d/m/Y') }}</td>
                            <td>{{ $purchase->supplier->name }}</td>
                            <td>{{ $purchase->invoice_number ?? '-' }}</td>
                            <td class="text-end">{{ $purchase->items_count }}</td>
                            <td class="text-end"><x-rupiah :value="$purchase->total" /></td>
                            <td>@include('purchases.payment-badge')</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">Belum ada barang masuk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $purchases->links() }}
        </div>
    </div>
</div>
@endsection
