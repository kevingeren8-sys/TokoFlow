@extends('layouts.app')

@section('title', 'Piutang '.$receivable->customer->name)

@section('content')
<x-page-header title="Piutang Pelanggan" :subtitle="$receivable->customer->name">
    <a href="{{ route('receivables.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
</x-page-header>

@if ($receivable->status === \App\Enums\DebtStatus::Dibatalkan)
    <div class="alert alert-secondary">
        <i class="bi bi-info-circle"></i> Piutang ini dibatalkan karena penjualannya di-void.
    </div>
@endif

<div class="row g-3">
    <div class="col-xl-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="mb-3">@include('partials.debt.status-badge', ['debt' => $receivable])</div>
                <dl class="row mb-0">
                    <dt class="col-6 fw-normal text-secondary">Pelanggan</dt>
                    <dd class="col-6 text-end">{{ $receivable->customer->name }}</dd>

                    @if ($receivable->customer->phone)
                        <dt class="col-6 fw-normal text-secondary">Nomor HP</dt>
                        <dd class="col-6 text-end">{{ $receivable->customer->phone }}</dd>
                    @endif

                    <dt class="col-6 fw-normal text-secondary">Penjualan</dt>
                    <dd class="col-6 text-end"><a href="{{ route('sales.show', $receivable->sale) }}" class="text-decoration-none">{{ $receivable->sale->number }}</a></dd>

                    <dt class="col-6 fw-normal text-secondary">Tanggal</dt>
                    <dd class="col-6 text-end">{{ $receivable->sale->created_at->format('d/m/Y') }}</dd>

                    <dt class="col-6 fw-normal text-secondary">Jatuh tempo</dt>
                    <dd class="col-6 text-end">@include('partials.debt.due-badge', ['debt' => $receivable])</dd>

                    <dt class="col-6 fw-normal text-secondary">Total piutang</dt>
                    <dd class="col-6 text-end"><x-rupiah :value="$receivable->amount" /></dd>

                    <dt class="col-6 fw-normal text-secondary">Sudah dibayar</dt>
                    <dd class="col-6 text-end"><x-rupiah :value="$receivable->paid_amount" /></dd>

                    <dt class="col-6 fw-normal text-secondary">Sisa</dt>
                    <dd class="col-6 text-end mb-0 fs-5 fw-bold">
                        @if ($receivable->status === \App\Enums\DebtStatus::Dibatalkan)
                            –
                        @else
                            <x-rupiah :value="$receivable->remaining()" />
                        @endif
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        @include('partials.debt.payments', ['debt' => $receivable, 'action' => route('receivables.payments.store', $receivable)])
    </div>
</div>
@endsection
