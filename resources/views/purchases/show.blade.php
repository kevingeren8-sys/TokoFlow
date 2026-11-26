@extends('layouts.app')

@section('title', $purchase->number)

@section('content')
<x-page-header :title="'Barang Masuk '.$purchase->number" :subtitle="$purchase->supplier->name">
    <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</x-page-header>

@if (session('below_cost_products'))
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i>
        Harga jual produk berikut <strong>lebih rendah dari modal</strong> yang baru masuk. Cek dan ubah harga jualnya:
        @foreach (session('below_cost_products') as $product)
            <a href="{{ route('products.show', $product['id']) }}" class="alert-link">{{ $product['name'] }}</a>@if (! $loop->last), @endif
        @endforeach
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Informasi</h2>
                <dl class="row mb-0">
                    <dt class="col-5 fw-normal text-secondary">Nomor</dt>
                    <dd class="col-7">{{ $purchase->number }}</dd>

                    <dt class="col-5 fw-normal text-secondary">Tanggal</dt>
                    <dd class="col-7">{{ $purchase->purchase_date->format('d/m/Y') }}</dd>

                    <dt class="col-5 fw-normal text-secondary">Supplier</dt>
                    <dd class="col-7">{{ $purchase->supplier->name }}</dd>

                    <dt class="col-5 fw-normal text-secondary">No. faktur</dt>
                    <dd class="col-7">{{ $purchase->invoice_number ?? '-' }}</dd>

                    <dt class="col-5 fw-normal text-secondary">Dicatat oleh</dt>
                    <dd class="col-7">{{ $purchase->user->name }}</dd>

                    <dt class="col-5 fw-normal text-secondary">Catatan</dt>
                    <dd class="col-7 mb-0">{{ $purchase->notes ?? '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Pembayaran</h2>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-secondary">Total</span>
                    <x-rupiah :value="$purchase->total" class="fs-4 fw-bold" />
                </div>
                <div class="mb-3">@include('purchases.payment-badge')</div>

                @if ($purchase->payable)
                    <dl class="row mb-0">
                        <dt class="col-5 fw-normal text-secondary">Jatuh tempo</dt>
                        <dd class="col-7">{{ $purchase->payable->due_date->format('d/m/Y') }}</dd>

                        <dt class="col-5 fw-normal text-secondary">Sudah dibayar</dt>
                        <dd class="col-7"><x-rupiah :value="$purchase->payable->paid_amount" /></dd>

                        <dt class="col-5 fw-normal text-secondary">Sisa utang</dt>
                        <dd class="col-7 mb-0 fw-semibold"><x-rupiah :value="$purchase->payable->remaining()" /></dd>
                    </dl>
                    <a href="{{ route('payables.show', $purchase->payable) }}" class="btn btn-sm btn-outline-primary mt-3">
                        <i class="bi bi-wallet2"></i> Lihat utang & catat pembayaran
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Barang</h2>
                <div class="table-responsive">
                    <table class="table align-middle text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Modal / unit</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($purchase->items as $item)
                                <tr>
                                    <td>
                                        <a href="{{ route('products.show', $item->product) }}" class="text-decoration-none">{{ $item->product->name }}</a>
                                        <div><small><code>{{ $item->product->code }}</code></small></div>
                                    </td>
                                    <td class="text-end">{{ $item->quantity }} {{ $item->product->unit }}</td>
                                    <td class="text-end"><x-rupiah :value="$item->unit_cost" /></td>
                                    <td class="text-end"><x-rupiah :value="$item->subtotal" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Total</th>
                                <th class="text-end"><x-rupiah :value="$purchase->total" /></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
