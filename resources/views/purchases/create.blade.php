@extends('layouts.app')

@section('title', 'Catat Barang Masuk')

@section('content')
<x-page-header title="Catat Barang Masuk" subtitle="Stok bertambah setelah disimpan. Barang masuk tidak bisa diedit lagi." />

@if ($errors->any())
    <div class="alert alert-danger">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle"></i> Periksa lagi isian berikut:</div>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('purchases.store') }}" id="purchase-form"
      data-next-index="{{ empty($oldItems) ? 0 : max(array_keys($oldItems)) + 1 }}">
    @csrf

    <div class="row g-3">
        {{-- Data faktur --}}
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3">Faktur</h2>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="supplier_search" class="form-label">Supplier</label>
                            <div class="position-relative" id="supplier-lookup" data-lookup-url="{{ route('lookup.suppliers') }}">
                                <input type="text" id="supplier_search" class="form-control @error('supplier_id') is-invalid @enderror"
                                       value="{{ $oldSupplier?->name }}" placeholder="Ketik nama supplier..." autocomplete="off" data-lookup-input>
                                <div class="list-group position-absolute w-100 shadow d-none" style="z-index: 1050" data-lookup-results></div>
                            </div>
                            <input type="hidden" name="supplier_id" id="supplier_id" value="{{ $oldSupplier?->id }}">
                            <div class="form-text">Belum ada? <a href="{{ route('suppliers.create') }}">Tambah supplier</a>.</div>
                        </div>
                        <div class="col-md-6">
                            <x-input name="invoice_number" label="Nomor faktur supplier (opsional)" />
                        </div>
                        <div class="col-md-6">
                            <x-input name="purchase_date" type="date" label="Tanggal barang masuk" :value="today()->toDateString()"
                                     :max="today()->toDateString()" required />
                        </div>
                        <div class="col-md-6">
                            <x-input name="notes" label="Catatan (opsional)" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Daftar barang --}}
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3">Barang</h2>

                    <div class="position-relative mb-3" id="product-lookup" data-lookup-url="{{ route('lookup.products') }}">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                            <input type="text" class="form-control" placeholder="Scan barcode atau ketik nama produk, lalu Enter"
                                   autocomplete="off" aria-label="Tambah produk" data-lookup-input>
                        </div>
                        <div class="list-group position-absolute w-100 shadow d-none" style="z-index: 1050" data-lookup-results></div>
                    </div>

                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Jumlah</th>
                                    <th>Modal / unit (Rp)</th>
                                    <th class="text-end">Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="item-rows">
                                @foreach ($oldItems as $index => $item)
                                    @php $product = $oldProducts[$item['product_id'] ?? 0] ?? null; @endphp
                                    @include('purchases.item-row', [
                                        'index' => $index,
                                        'productId' => $item['product_id'] ?? '',
                                        'name' => $product?->name ?? 'Produk tidak ditemukan',
                                        'code' => $product?->code ?? '-',
                                        'unit' => $product?->unit ?? '',
                                        'quantity' => $item['quantity'] ?? 1,
                                        'unitCost' => $item['unit_cost'] ?? '',
                                    ])
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr id="empty-row" @class(['d-none' => ! empty($oldItems)])>
                                    <td colspan="5" class="text-center text-secondary py-4">Belum ada barang. Scan atau cari produk di atas.</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="d-flex justify-content-end align-items-baseline gap-3 border-top pt-3">
                        <span class="fw-semibold">Total</span>
                        <span class="fs-4 fw-bold text-nowrap" id="purchase-total">Rp 0</span>
                    </div>

                    <template id="item-row-template">
                        @include('purchases.item-row', [
                            'index' => '__INDEX__', 'productId' => '', 'name' => '', 'code' => '', 'unit' => '',
                            'quantity' => 1, 'unitCost' => '',
                        ])
                    </template>
                </div>
            </div>
        </div>

        {{-- Pembayaran --}}
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3">Pembayaran</h2>

                    <div class="mb-3">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="payment_type" id="payment_lunas" value="lunas"
                                   @checked(old('payment_type', 'lunas') === 'lunas')>
                            <label class="form-check-label" for="payment_lunas">Lunas (dibayar sekarang)</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="payment_type" id="payment_tempo" value="tempo"
                                   @checked(old('payment_type') === 'tempo')>
                            <label class="form-check-label" for="payment_tempo">Tempo (jadi utang)</label>
                        </div>
                    </div>

                    <div id="due-date-group" @class(['d-none' => old('payment_type') !== 'tempo']) style="max-width: 20rem">
                        <x-input name="due_date" type="date" label="Tanggal jatuh tempo" :value="$defaultDueDate"
                                 help="Seluruh total dicatat sebagai utang ke supplier." />
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mt-3">
        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Barang Masuk</button>
        <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
@endsection
