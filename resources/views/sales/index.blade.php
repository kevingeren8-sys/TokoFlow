@extends('layouts.app')

@section('title', 'Riwayat Penjualan')

@section('content')
<x-page-header title="Riwayat Penjualan" :subtitle="auth()->user()->isAdmin() ? 'Semua penjualan' : 'Penjualan yang kamu layani'">
    <a href="{{ route('pos.index') }}" class="btn btn-primary"><i class="bi bi-cart3"></i> Buka Kasir</a>
</x-page-header>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="GET" action="{{ route('sales.index') }}" class="row g-2 mb-3">
            <div class="col-12 col-xl-3">
                <input type="search" name="search" value="{{ $filters['search'] }}" class="form-control"
                       placeholder="Cari nomor atau pelanggan..." aria-label="Cari">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-control" aria-label="Dari tanggal">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-control" aria-label="Sampai tanggal">
            </div>
            <div class="col-6 col-md-3 col-xl-1">
                <select name="payment_type" class="form-select" aria-label="Pembayaran">
                    <option value="">Bayar</option>
                    @foreach ($paymentTypes as $type)
                        <option value="{{ $type->value }}" @selected($filters['payment_type'] === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <select name="status" class="form-select" aria-label="Status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            @if (auth()->user()->isAdmin())
                <div class="col-8 col-md-6 col-xl-1">
                    <select name="user_id" class="form-select" aria-label="Kasir">
                        <option value="">Kasir</option>
                        @foreach ($cashiers as $cashier)
                            <option value="{{ $cashier->id }}" @selected($filters['user_id'] == $cashier->id)>{{ $cashier->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-4 col-md-3 col-xl-1 d-grid">
                <button type="submit" class="btn btn-outline-secondary">Cari</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Waktu</th>
                        @if (auth()->user()->isAdmin())
                            <th>Kasir</th>
                        @endif
                        <th>Pelanggan</th>
                        <th class="text-end">Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sales as $sale)
                        <tr @class(['text-secondary' => $sale->isVoided()])>
                            <td><a href="{{ route('sales.show', $sale) }}" class="fw-semibold text-decoration-none">{{ $sale->number }}</a></td>
                            <td>{{ $sale->created_at->format('d/m/Y H:i') }}</td>
                            @if (auth()->user()->isAdmin())
                                <td>{{ $sale->user->name }}</td>
                            @endif
                            <td>{{ $sale->customer?->name ?? '-' }}</td>
                            <td @class(['text-end', 'text-decoration-line-through' => $sale->isVoided()])><x-rupiah :value="$sale->total" /></td>
                            <td>@include('sales.status-badge')</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-4">Belum ada penjualan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $sales->links() }}
        </div>
    </div>
</div>
@endsection
