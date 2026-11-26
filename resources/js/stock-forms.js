// Form "Barang Keluar" dan "Stok Opname": pilih satu produk, tampilkan stoknya.
import { escapeHtml, setupLookup } from './lookup';

function setupProductPicker(onChange) {
    const wrapper = document.getElementById('product-picker');
    const hiddenInput = document.getElementById('product_id');
    const card = document.getElementById('selected-product');

    setupLookup(wrapper, {
        renderItem: (product) => `
            <div class="d-flex justify-content-between gap-2">
                <span class="fw-semibold">${escapeHtml(product.name)}</span>
                <small class="text-secondary text-nowrap">stok ${product.stock} ${escapeHtml(product.unit)}</small>
            </div>
            <small><code>${escapeHtml(product.code)}</code></small>
            ${product.is_active ? '' : '<span class="badge text-bg-light border ms-1">nonaktif</span>'}`,
        onSelect: (product, input) => {
            hiddenInput.value = product.id;
            hiddenInput.dataset.stock = product.stock;
            hiddenInput.dataset.unit = product.unit;
            hiddenInput.dataset.lastCost = product.last_cost ?? '';

            card.querySelector('[data-selected-name]').textContent = product.name;
            card.querySelector('[data-selected-code]').textContent = product.code;
            card.querySelector('[data-selected-stock]').textContent = `${product.stock} ${product.unit}`;
            card.classList.remove('d-none');

            input.value = '';
            input.classList.remove('is-invalid');
            onChange();
        },
    });

    return hiddenInput;
}

export function setupStockOutForm() {
    if (!document.getElementById('stock-out-form')) {
        return;
    }

    setupProductPicker(() => document.getElementById('quantity').focus());
}

export function setupStockAdjustmentForm() {
    if (!document.getElementById('stock-adjustment-form')) {
        return;
    }

    const countedInput = document.getElementById('counted_stock');
    const info = document.getElementById('difference-info');
    const unitCostGroup = document.getElementById('unit-cost-group');

    const productInput = setupProductPicker(() => {
        updateDifference();
        countedInput.focus();
    });

    // Tampilkan selisih sebelum disimpan (yang dipakai tetap hitungan di server).
    function updateDifference() {
        if (productInput.value === '' || countedInput.value === '') {
            info.classList.add('d-none');
            return;
        }

        const stock = Number(productInput.dataset.stock);
        const unit = productInput.dataset.unit;
        const difference = Number(countedInput.value) - stock;

        info.classList.remove('d-none', 'alert-success', 'alert-danger', 'alert-secondary');

        if (difference > 0) {
            info.classList.add('alert-success');
            info.textContent = `Selisih +${difference} ${unit}: stok sistem akan bertambah.`;
        } else if (difference < 0) {
            info.classList.add('alert-danger');
            info.textContent = `Selisih ${difference} ${unit}: stok sistem akan berkurang (diambil FIFO).`;
        } else {
            info.classList.add('alert-secondary');
            info.textContent = 'Stok sudah sesuai, tidak perlu opname.';
        }

        // Modal manual hanya perlu kalau stok bertambah dan produk belum punya modal.
        const needsCost = difference > 0 && productInput.dataset.lastCost === '';
        unitCostGroup.classList.toggle('d-none', !needsCost);
    }

    countedInput.addEventListener('input', updateDifference);
    updateDifference();
}
