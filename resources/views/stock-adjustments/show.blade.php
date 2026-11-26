@extends('layouts.app')

@section('title', $adjustment->number)

@section('content')
<x-page-header :title="'Stok Opname '.$adjustment->number" :subtitle="$adjustment->product->name">
    <a href="{{ route('stock-adjustments.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</x-page-header>

<div class="row g-3">
    <div class="col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-6 fw-normal text-secondary">Produk</dt>
                    <dd class="col-6"><a href="{{ route('products.show', $adjustment->product) }}" class="text-decoration-none">{{ $adjustment->product->name }}</a></dd>

                    <dt class="col-6 fw-normal text-secondary">Waktu</dt>
                    <dd class="col-6">{{ $adjustment->created_at->format('d/m/Y H:i') }}</dd>

                    <dt class="col-6 fw-normal text-secondary">Stok sistem</dt>
                    <dd class="col-6">{{ $adjustment->system_stock }} {{ $adjustment->product->unit }}</dd>

                    <dt class="col-6 fw-normal text-secondary">Hasil hitung</dt>
                    <dd class="col-6">{{ $adjustment->counted_stock }} {{ $adjustment->product->unit }}</dd>

                    <dt class="col-6 fw-normal text-secondary">Selisih</dt>
                    <dd class="col-6">@include('stock-adjustments.difference')</dd>

                    <dt class="col-6 fw-normal text-secondary">Nilai modal selisih</dt>
                    <dd class="col-6"><x-rupiah :value="$adjustment->total_cost" /></dd>

                    <dt class="col-6 fw-normal text-secondary">Dicatat oleh</dt>
                    <dd class="col-6">{{ $adjustment->user->name }}</dd>

                    <dt class="col-6 fw-normal text-secondary">Catatan</dt>
                    <dd class="col-6 mb-0">{{ $adjustment->note ?? '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                @if ($adjustment->difference < 0)
                    <h2 class="h6 fw-bold mb-3">Batch yang dikurangi (FIFO)</h2>
                    @include('stock-outs.batch-usages', ['usages' => $adjustment->batchUsages])
                @else
                    <h2 class="h6 fw-bold mb-3">Batch baru</h2>
                    <p class="mb-0">
                        Stok bertambah {{ $adjustment->difference }} {{ $adjustment->product->unit }} dengan modal
                        <x-rupiah :value="$adjustment->unit_cost" /> per {{ $adjustment->product->unit }}.
                    </p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
