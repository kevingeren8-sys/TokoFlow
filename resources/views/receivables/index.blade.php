@extends('layouts.app')

@section('title', 'Piutang')

@section('content')
<x-page-header title="Piutang" subtitle="Tagihan ke pelanggan dari penjualan kredit" />

@include('partials.debt.summary', ['label' => 'piutang'])

<div class="card border-0 shadow-sm">
    <div class="card-body">
        @include('partials.debt.filters', ['route' => 'receivables.index', 'placeholder' => 'Cari pelanggan atau nomor penjualan...'])

        <div class="table-responsive">
            <table class="table table-hover align-middle text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Pelanggan</th>
                        <th>Penjualan</th>
                        <th>Jatuh tempo</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Dibayar</th>
                        <th class="text-end">Sisa</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($receivables as $debt)
                        <tr>
                            <td><a href="{{ route('receivables.show', $debt) }}" class="fw-semibold text-decoration-none">{{ $debt->customer->name }}</a></td>
                            <td><a href="{{ route('sales.show', $debt->sale) }}" class="text-decoration-none">{{ $debt->sale->number }}</a></td>
                            <td>@include('partials.debt.due-badge')</td>
                            <td class="text-end"><x-rupiah :value="$debt->amount" /></td>
                            <td class="text-end"><x-rupiah :value="$debt->paid_amount" /></td>
                            <td class="text-end fw-semibold"><x-rupiah :value="$debt->remaining()" /></td>
                            <td>@include('partials.debt.status-badge')</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">Tidak ada piutang yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $receivables->links() }}
        </div>
    </div>
</div>
@endsection
