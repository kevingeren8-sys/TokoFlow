{{-- Satu baris keranjang kasir. Dipakai untuk <template> JavaScript dan untuk isi keranjang lama. --}}
<tr data-cart-row data-product-id="{{ $productId }}" data-price="{{ $price }}" data-stock="{{ $stock }}">
    <td style="min-width: 9rem">
        <div class="fw-semibold" data-cart-name>{{ $name }}</div>
        <small class="text-secondary"><code data-cart-code>{{ $code }}</code> · <span data-cart-price-text>Rp {{ number_format((int) $price, 0, ',', '.') }}</span></small>
        <div class="text-danger small d-none" data-cart-stock-warning></div>
        <input type="hidden" name="items[{{ $index }}][product_id]" value="{{ $productId }}" data-cart-product-id>
    </td>
    <td style="width: 7rem; min-width: 5.5rem">
        <input type="number" name="items[{{ $index }}][quantity]" value="{{ $quantity }}" min="1" step="1"
               class="form-control" aria-label="Jumlah" data-cart-quantity required>
    </td>
    <td class="text-end text-nowrap fw-semibold" data-cart-subtotal>Rp 0</td>
    <td class="text-end">
        <button type="button" class="btn btn-sm btn-outline-danger" data-cart-remove aria-label="Hapus dari keranjang">
            <i class="bi bi-x-lg"></i>
        </button>
    </td>
</tr>
