@extends('layouts.app')

@section('title', 'Kasir')

@section('content')
@if ($errors->any())
    <div class="alert alert-danger">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle"></i> Penjualan belum disimpan:</div>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('pos.store') }}" id="pos-form"
      data-next-index="{{ empty($oldItems) ? 0 : max(array_keys($oldItems)) + 1 }}">
    @csrf

    <div class="row g-3">
        {{-- Keranjang --}}
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="position-relative mb-3" id="pos-product-lookup" data-lookup-url="{{ route('lookup.products') }}">
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                            <input type="text" id="pos-search" class="form-control" placeholder="Scan barcode atau ketik nama produk, lalu Enter"
                                   autocomplete="off" aria-label="Cari produk" data-lookup-input autofocus>
                        </div>
                        <div class="list-group position-absolute w-100 shadow d-none" style="z-index: 1050" data-lookup-results></div>
                    </div>

                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Jumlah</th>
                                    <th class="text-end">Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="cart-rows">
                                @foreach ($oldItems as $index => $item)
                                    @php $product = $oldProducts[$item['product_id'] ?? 0] ?? null; @endphp
                                    @if ($product)
                                        @include('pos.cart-row', [
                                            'index' => $index,
                                            'productId' => $product->id,
                                            'name' => $product->name,
                                            'code' => $product->code,
                                            'price' => $product->selling_price,
                                            'stock' => $product->stock,
                                            'quantity' => $item['quantity'] ?? 1,
                                        ])
                                    @endif
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr id="cart-empty" @class(['d-none' => ! empty($oldItems)])>
                                    <td colspan="4" class="text-center text-secondary py-5">
                                        <i class="bi bi-cart3 fs-2 d-block mb-2"></i>
                                        Keranjang kosong. Scan barcode atau cari produk di atas.
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <template id="cart-row-template">
                        @include('pos.cart-row', [
                            'index' => '__INDEX__', 'productId' => '', 'name' => '', 'code' => '',
                            'price' => 0, 'stock' => 0, 'quantity' => 1,
                        ])
                    </template>
                </div>
            </div>
        </div>

        {{-- Pembayaran --}}
        <div class="col-xl-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                        <span class="text-secondary">Total</span>
                        <span class="display-6 fw-bold text-nowrap" id="pos-total">Rp 0</span>
                    </div>

                    <div class="btn-group w-100 mb-3" role="group" aria-label="Jenis pembayaran">
                        <input type="radio" class="btn-check" name="payment_type" id="pay-tunai" value="tunai"
                               @checked(old('payment_type', 'tunai') === 'tunai')>
                        <label class="btn btn-outline-primary" for="pay-tunai"><i class="bi bi-cash"></i> Tunai</label>

                        <input type="radio" class="btn-check" name="payment_type" id="pay-kredit" value="kredit"
                               @checked(old('payment_type') === 'kredit')>
                        <label class="btn btn-outline-primary" for="pay-kredit"><i class="bi bi-journal-text"></i> Kredit</label>
                    </div>

                    {{-- Tunai --}}
                    <div id="cash-group" @class(['d-none' => old('payment_type') === 'kredit'])>
                        <label for="paid_amount" class="form-label">Uang dibayar (Rp)</label>
                        <input type="number" id="paid_amount" name="paid_amount" min="0" step="1" value="{{ old('paid_amount') }}"
                               class="form-control form-control-lg @error('paid_amount') is-invalid @enderror">

                        <div class="d-flex flex-wrap gap-1 mt-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-cash="exact">Uang pas</button>
                            @foreach ([10000, 20000, 50000, 100000] as $cash)
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-cash="{{ $cash }}">{{ $cash / 1000 }}rb</button>
                            @endforeach
                        </div>

                        <div class="d-flex justify-content-between align-items-baseline mt-3">
                            <span class="text-secondary">Kembalian</span>
                            <span class="fs-4 fw-bold text-nowrap" id="pos-change">Rp 0</span>
                        </div>
                    </div>

                    {{-- Kredit --}}
                    <div id="credit-group" @class(['d-none' => old('payment_type') !== 'kredit'])>
                        <label for="customer_search" class="form-label">Pelanggan</label>
                        <div class="position-relative" id="customer-lookup" data-lookup-url="{{ route('lookup.customers') }}">
                            <input type="text" id="customer_search" class="form-control @error('customer_id') is-invalid @enderror"
                                   value="{{ $oldCustomer?->name }}" placeholder="Ketik nama pelanggan..." autocomplete="off" data-lookup-input>
                            <div class="list-group position-absolute w-100 shadow d-none" style="z-index: 1050" data-lookup-results></div>
                        </div>
                        <input type="hidden" name="customer_id" id="customer_id" value="{{ $oldCustomer?->id }}">
                        <div class="form-text mb-3">Hanya pelanggan terdaftar. Seluruh total dicatat sebagai piutang.</div>

                        <x-input name="due_date" type="date" label="Jatuh tempo" :value="$defaultDueDate" :min="today()->toDateString()" />
                    </div>

                    <button type="submit" class="btn btn-success btn-lg w-100 mt-2" id="pos-submit">
                        <i class="bi bi-check2-circle"></i> Bayar
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
