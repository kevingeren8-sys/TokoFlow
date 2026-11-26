@extends('layouts.app')

@section('title', 'Utang')

@section('content')
<x-page-header title="Utang" subtitle="Utang toko ke supplier dari barang masuk tempo" />

@include('partials.debt.summary', ['label' => 'utang'])

<div class="card border-0 shadow-sm">
    <div class="card-body">
        @include('partials.debt.filters', ['route' => 'payables.index', 'placeholder' => 'Cari supplier atau nomor barang masuk...'])

        <div class="table-responsive">
            <table class="table table-hover align-middle text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th>Barang masuk</th>
                        <th>Jatuh tempo</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Dibayar</th>
                        <th class="text-end">Sisa</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payables as $debt)
                        <tr>
                            <td><a href="{{ route('payables.show', $debt) }}" class="fw-semibold text-decoration-none">{{ $debt->supplier->name }}</a></td>
                            <td><a href="{{ route('purchases.show', $debt->purchase) }}" class="text-decoration-none">{{ $debt->purchase->number }}</a></td>
                            <td>@include('partials.debt.due-badge')</td>
                            <td class="text-end"><x-rupiah :value="$debt->amount" /></td>
                            <td class="text-end"><x-rupiah :value="$debt->paid_amount" /></td>
                            <td class="text-end fw-semibold"><x-rupiah :value="$debt->remaining()" /></td>
                            <td>@include('partials.debt.status-badge')</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">Tidak ada utang yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $payables->links() }}
        </div>
    </div>
</div>
@endsection
