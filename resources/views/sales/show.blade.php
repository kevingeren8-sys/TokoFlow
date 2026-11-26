@extends('layouts.app')

@section('title', $sale->number)

@section('content')
<x-page-header :title="'Penjualan '.$sale->number" :subtitle="$sale->created_at->format('d/m/Y H:i').' · Kasir '.$sale->user->name">
    <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
    <a href="{{ route('sales.receipt', $sale) }}" class="btn btn-primary"><i class="bi bi-printer"></i> Struk</a>
</x-page-header>

@if ($sale->isVoided())
    <div class="alert alert-danger">
        <i class="bi bi-x-octagon"></i>
        <strong>Dibatalkan</strong> oleh {{ $sale->voidedBy->name }} pada {{ $sale->voided_at->format('d/m/Y H:i') }}.
        Alasan: {{ $sale->void_reason }}. Stok sudah dikembalikan.
    </div>
@endif

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Barang</h2>
                <div class="table-responsive">
                    <table class="table align-middle text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Harga</th>
                                <th class="text-end">Subtotal</th>
                                @can('void', $sale)
                                    <th class="text-end">HPP (modal)</th>
                                @endcan
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sale->items as $item)
                                <tr>
                                    <td>
                                        {{ $item->product_name }}
                                        <div><small><code>{{ $item->product_code }}</code></small></div>
                                    </td>
                                    <td class="text-end">{{ $item->quantity }} {{ $item->unit }}</td>
                                    <td class="text-end"><x-rupiah :value="$item->unit_price" /></td>
                                    <td class="text-end"><x-rupiah :value="$item->subtotal" /></td>
                                    @can('void', $sale)
                                        <td class="text-end text-secondary"><x-rupiah :value="$item->total_cost" /></td>
                                    @endcan
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Total</th>
                                <th class="text-end"><x-rupiah :value="$sale->total" /></th>
                                @can('void', $sale)
                                    <th class="text-end text-secondary"><x-rupiah :value="$sale->total_cost" /></th>
                                @endcan
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Pembayaran</h2>
                <div class="mb-2">@include('sales.status-badge')</div>
                <dl class="row mb-0">
                    @if ($sale->payment_type === \App\Enums\SalePaymentType::Tunai)
                        <dt class="col-6 fw-normal text-secondary">Uang dibayar</dt>
                        <dd class="col-6 text-end"><x-rupiah :value="$sale->paid_amount" /></dd>
                        <dt class="col-6 fw-normal text-secondary">Kembalian</dt>
                        <dd class="col-6 text-end mb-0"><x-rupiah :value="$sale->change_amount" /></dd>
                    @else
                        <dt class="col-6 fw-normal text-secondary">Pelanggan</dt>
                        <dd class="col-6 text-end">{{ $sale->customer->name }}</dd>
                        <dt class="col-6 fw-normal text-secondary">Jatuh tempo</dt>
                        <dd class="col-6 text-end">{{ $sale->receivable->due_date->format('d/m/Y') }}</dd>
                        <dt class="col-6 fw-normal text-secondary">Status piutang</dt>
                        <dd class="col-6 text-end">{{ $sale->receivable->status->label() }}</dd>
                        <dt class="col-6 fw-normal text-secondary">Sisa piutang</dt>
                        <dd class="col-6 text-end mb-0">
                            @if ($sale->receivable->status === \App\Enums\DebtStatus::Dibatalkan)
                                –
                            @else
                                <x-rupiah :value="$sale->receivable->remaining()" />
                            @endif
                        </dd>
                    @endif
                </dl>
                @if ($sale->receivable && auth()->user()->isAdmin())
                    <a href="{{ route('receivables.show', $sale->receivable) }}" class="btn btn-sm btn-outline-primary mt-3">
                        <i class="bi bi-journal-text"></i> Lihat piutang & catat pembayaran
                    </a>
                @endif
                @can('void', $sale)
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Estimasi laba kotor</span>
                        <x-rupiah :value="$sale->total - $sale->total_cost" class="fw-semibold" />
                    </div>
                @endcan
            </div>
        </div>

        @can('void', $sale)
            @unless ($sale->isVoided())
                <div class="card border-danger shadow-sm">
                    <div class="card-body">
                        <h2 class="h6 fw-bold text-danger mb-2">Batalkan penjualan (void)</h2>
                        <p class="small text-secondary">Stok dikembalikan ke batch asalnya. Piutang (kalau ada) ikut dibatalkan. Tidak bisa diurungkan.</p>
                        <form method="POST" action="{{ route('sales.void', $sale) }}"
                              onsubmit="return confirm(@js('Batalkan penjualan '.$sale->number.'?'))">
                            @csrf
                            <x-input name="reason" label="Alasan" placeholder="Misalnya: salah input barang" required />
                            <button type="submit" class="btn btn-outline-danger w-100"><i class="bi bi-x-octagon"></i> Batalkan penjualan</button>
                        </form>
                    </div>
                </div>
            @endunless
        @endcan
    </div>
</div>
@endsection
