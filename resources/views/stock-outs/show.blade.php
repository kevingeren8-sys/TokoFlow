@extends('layouts.app')

@section('title', $stockOut->number)

@section('content')
<x-page-header :title="'Barang Keluar '.$stockOut->number" :subtitle="$stockOut->reason->label()">
    <a href="{{ route('stock-outs.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</x-page-header>

<div class="row g-3">
    <div class="col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-5 fw-normal text-secondary">Produk</dt>
                    <dd class="col-7"><a href="{{ route('products.show', $stockOut->product) }}" class="text-decoration-none">{{ $stockOut->product->name }}</a></dd>

                    <dt class="col-5 fw-normal text-secondary">Jumlah</dt>
                    <dd class="col-7">{{ $stockOut->quantity }} {{ $stockOut->product->unit }}</dd>

                    <dt class="col-5 fw-normal text-secondary">Alasan</dt>
                    <dd class="col-7">{{ $stockOut->reason->label() }}</dd>

                    <dt class="col-5 fw-normal text-secondary">Tanggal</dt>
                    <dd class="col-7">{{ $stockOut->out_date->format('d/m/Y') }}</dd>

                    <dt class="col-5 fw-normal text-secondary">Dicatat oleh</dt>
                    <dd class="col-7">{{ $stockOut->user->name }}</dd>

                    <dt class="col-5 fw-normal text-secondary">Catatan</dt>
                    <dd class="col-7">{{ $stockOut->note ?? '-' }}</dd>

                    <dt class="col-5 fw-normal text-secondary">Kerugian (modal)</dt>
                    <dd class="col-7 mb-0 fw-bold text-danger"><x-rupiah :value="$stockOut->total_cost" /></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Batch yang terpakai (FIFO)</h2>
                @include('stock-outs.batch-usages', ['usages' => $stockOut->batchUsages])
            </div>
        </div>
    </div>
</div>
@endsection
