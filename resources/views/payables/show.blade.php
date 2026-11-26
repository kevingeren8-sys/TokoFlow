@extends('layouts.app')

@section('title', 'Utang '.$payable->supplier->name)

@section('content')
<x-page-header title="Utang ke Supplier" :subtitle="$payable->supplier->name">
    <a href="{{ route('payables.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
</x-page-header>

<div class="row g-3">
    <div class="col-xl-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="mb-3">@include('partials.debt.status-badge', ['debt' => $payable])</div>
                <dl class="row mb-0">
                    <dt class="col-6 fw-normal text-secondary">Supplier</dt>
                    <dd class="col-6 text-end">{{ $payable->supplier->name }}</dd>

                    <dt class="col-6 fw-normal text-secondary">Barang masuk</dt>
                    <dd class="col-6 text-end"><a href="{{ route('purchases.show', $payable->purchase) }}" class="text-decoration-none">{{ $payable->purchase->number }}</a></dd>

                    <dt class="col-6 fw-normal text-secondary">Tanggal</dt>
                    <dd class="col-6 text-end">{{ $payable->purchase->purchase_date->format('d/m/Y') }}</dd>

                    <dt class="col-6 fw-normal text-secondary">Jatuh tempo</dt>
                    <dd class="col-6 text-end">@include('partials.debt.due-badge', ['debt' => $payable])</dd>

                    <dt class="col-6 fw-normal text-secondary">Total utang</dt>
                    <dd class="col-6 text-end"><x-rupiah :value="$payable->amount" /></dd>

                    <dt class="col-6 fw-normal text-secondary">Sudah dibayar</dt>
                    <dd class="col-6 text-end"><x-rupiah :value="$payable->paid_amount" /></dd>

                    <dt class="col-6 fw-normal text-secondary">Sisa</dt>
                    <dd class="col-6 text-end mb-0 fs-5 fw-bold"><x-rupiah :value="$payable->remaining()" /></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        @include('partials.debt.payments', ['debt' => $payable, 'action' => route('payables.payments.store', $payable)])
    </div>
</div>
@endsection
