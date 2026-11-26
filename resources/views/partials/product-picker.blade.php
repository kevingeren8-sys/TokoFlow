{{--
    Pilih satu produk dengan mengetik nama atau scan barcode.
    $product: produk yang sudah dipilih sebelumnya (dari isi form lama), boleh null.
--}}
<div class="mb-3">
    <label for="product_search" class="form-label">Produk</label>
    <div class="position-relative" id="product-picker" data-lookup-url="{{ route('lookup.products', ['include_inactive' => 1]) }}">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
            <input type="text" id="product_search" class="form-control @error('product_id') is-invalid @enderror"
                   placeholder="Scan barcode atau ketik nama produk, lalu Enter" autocomplete="off" data-lookup-input>
        </div>
        <div class="list-group position-absolute w-100 shadow d-none" style="z-index: 1050" data-lookup-results></div>
    </div>
    @error('product_id')
        <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror

    <input type="hidden" name="product_id" id="product_id" value="{{ $product?->id }}"
           data-stock="{{ $product?->stock }}" data-unit="{{ $product?->unit }}" data-last-cost="{{ $product?->lastCost() }}">

    <div id="selected-product" @class(['border rounded p-3 mt-2 bg-body-tertiary', 'd-none' => ! $product])>
        <div class="fw-semibold" data-selected-name>{{ $product?->name }}</div>
        <small class="text-secondary"><code data-selected-code>{{ $product?->code }}</code></small>
        <div class="mt-1">Stok sekarang: <strong data-selected-stock>{{ $product?->stock }} {{ $product?->unit }}</strong></div>
    </div>
</div>
