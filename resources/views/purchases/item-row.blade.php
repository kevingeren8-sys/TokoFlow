{{-- Satu baris barang di form barang masuk. Dipakai untuk <template> JavaScript dan untuk isi form lama. --}}
<tr data-item-row data-product-id="{{ $productId }}">
    <td style="min-width: 9rem">
        <div class="fw-semibold" data-item-name>{{ $name }}</div>
        <small class="text-secondary"><code data-item-code>{{ $code }}</code> · <span data-item-unit>{{ $unit }}</span></small>
        <input type="hidden" name="items[{{ $index }}][product_id]" value="{{ $productId }}" data-item-product-id>
        @error("items.$index.product_id")
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </td>
    <td style="min-width: 5rem">
        <input type="number" name="items[{{ $index }}][quantity]" value="{{ $quantity }}" min="1" step="1"
               @class(['form-control', 'is-invalid' => $errors->has("items.$index.quantity")])
               aria-label="Jumlah" data-item-quantity required>
        @error("items.$index.quantity")
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </td>
    <td style="min-width: 7.5rem">
        <input type="number" name="items[{{ $index }}][unit_cost]" value="{{ $unitCost }}" min="0" step="1"
               @class(['form-control', 'is-invalid' => $errors->has("items.$index.unit_cost")])
               aria-label="Modal per unit" data-item-cost required>
        @error("items.$index.unit_cost")
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </td>
    <td class="text-end text-nowrap" data-item-subtotal>Rp 0</td>
    <td class="text-end">
        <button type="button" class="btn btn-sm btn-outline-danger" data-item-remove aria-label="Hapus baris">
            <i class="bi bi-x-lg"></i>
        </button>
    </td>
</tr>
