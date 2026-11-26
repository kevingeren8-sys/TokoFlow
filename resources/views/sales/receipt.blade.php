@extends('layouts.app')

@section('title', 'Struk '.$sale->number)

@section('content')
<div class="d-flex flex-wrap gap-2 mb-3 d-print-none">
    <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak struk</button>
    <a href="{{ route('pos.index') }}" class="btn btn-success"><i class="bi bi-cart-plus"></i> Transaksi baru</a>
    <a href="{{ route('sales.show', $sale) }}" class="btn btn-outline-secondary">Detail penjualan</a>
</div>

<div class="receipt bg-white shadow-sm p-3 mx-auto mx-md-0">
    <div class="text-center mb-2">
        <div class="fw-bold fs-5">{{ config('toko.shop_name') }}</div>
        @if (config('toko.shop_address'))
            <div class="small">{{ config('toko.shop_address') }}</div>
        @endif
    </div>

    @if ($sale->isVoided())
        <div class="text-center fw-bold text-danger border border-danger mb-2">DIBATALKAN</div>
    @endif

    <div class="small">
        <div>{{ $sale->number }}</div>
        <div>{{ $sale->created_at->format('d/m/Y H:i') }}</div>
        <div>Kasir: {{ $sale->user->name }}</div>
    </div>

    <hr class="receipt-line">

    @foreach ($sale->items as $item)
        <div class="small">
            <div>{{ $item->product_name }}</div>
            <div class="d-flex justify-content-between">
                <span>{{ $item->quantity }} x {{ number_format($item->unit_price, 0, ',', '.') }}</span>
                <span>{{ number_format($item->subtotal, 0, ',', '.') }}</span>
            </div>
        </div>
    @endforeach

    <hr class="receipt-line">

    <div class="d-flex justify-content-between fw-bold">
        <span>TOTAL</span><span>Rp {{ number_format($sale->total, 0, ',', '.') }}</span>
    </div>

    @if ($sale->payment_type === \App\Enums\SalePaymentType::Tunai)
        <div class="d-flex justify-content-between small"><span>Tunai</span><span>{{ number_format($sale->paid_amount, 0, ',', '.') }}</span></div>
        <div class="d-flex justify-content-between small"><span>Kembali</span><span>{{ number_format($sale->change_amount, 0, ',', '.') }}</span></div>
    @else
        <div class="small mt-1">
            <div>KREDIT a.n. {{ $sale->customer->name }}</div>
            <div>Jatuh tempo: {{ $sale->receivable?->due_date->format('d/m/Y') }}</div>
        </div>
    @endif

    <hr class="receipt-line">
    <div class="text-center small">Terima kasih atas kunjungan Anda</div>
</div>
@endsection
