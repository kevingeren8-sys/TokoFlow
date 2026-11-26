// Form "Catat Barang Masuk": pilih supplier, tambah baris barang, hitung subtotal dan total.
import { escapeHtml, setupLookup } from './lookup';

function formatRupiah(number) {
    return 'Rp ' + number.toLocaleString('id-ID');
}

export function setupPurchaseForm() {
    const form = document.getElementById('purchase-form');
    if (!form) {
        return;
    }

    const rows = document.getElementById('item-rows');
    const template = document.getElementById('item-row-template');
    const emptyRow = document.getElementById('empty-row');
    const totalCell = document.getElementById('purchase-total');
    let nextIndex = Number(form.dataset.nextIndex);

    // ----- Supplier -----
    const supplierIdInput = document.getElementById('supplier_id');

    setupLookup(document.getElementById('supplier-lookup'), {
        renderItem: (supplier) => `
            <div class="fw-semibold">${escapeHtml(supplier.name)}</div>
            <small class="text-secondary">${escapeHtml(supplier.phone ?? '')}</small>`,
        onSelect: (supplier, input) => {
            supplierIdInput.value = supplier.id;
            input.value = supplier.name;
            input.classList.remove('is-invalid');
        },
    });

    // Kalau nama supplier diketik ulang, pilihan sebelumnya dibatalkan.
    document.getElementById('supplier_search').addEventListener('input', () => {
        supplierIdInput.value = '';
    });

    // ----- Baris barang -----
    function recalculate() {
        let total = 0;

        rows.querySelectorAll('[data-item-row]').forEach((row) => {
            const quantity = Number(row.querySelector('[data-item-quantity]').value) || 0;
            const cost = Number(row.querySelector('[data-item-cost]').value) || 0;
            const subtotal = quantity * cost;

            row.querySelector('[data-item-subtotal]').textContent = formatRupiah(subtotal);
            total += subtotal;
        });

        totalCell.textContent = formatRupiah(total);
        emptyRow.classList.toggle('d-none', rows.children.length > 0);
    }

    function addProduct(product) {
        // Produk yang sudah ada di daftar: jumlahnya ditambah 1 (enak untuk scan berulang).
        const existing = rows.querySelector(`[data-item-row][data-product-id="${product.id}"]`);
        if (existing) {
            const quantityInput = existing.querySelector('[data-item-quantity]');
            quantityInput.value = Number(quantityInput.value) + 1;
            recalculate();
            return;
        }

        rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', nextIndex));
        nextIndex++;

        const row = rows.lastElementChild;
        row.dataset.productId = product.id;
        row.querySelector('[data-item-product-id]').value = product.id;
        row.querySelector('[data-item-name]').textContent = product.name;
        row.querySelector('[data-item-code]').textContent = product.code;
        row.querySelector('[data-item-unit]').textContent = product.unit;
        row.querySelector('[data-item-cost]').value = product.last_cost ?? '';

        recalculate();
        row.querySelector('[data-item-cost]').focus();
    }

    setupLookup(document.getElementById('product-lookup'), {
        renderItem: (product) => `
            <div class="d-flex justify-content-between gap-2">
                <span class="fw-semibold">${escapeHtml(product.name)}</span>
                <small class="text-secondary text-nowrap">stok ${product.stock} ${escapeHtml(product.unit)}</small>
            </div>
            <small><code>${escapeHtml(product.code)}</code></small>`,
        onSelect: (product, input) => {
            addProduct(product);
            input.value = '';
        },
    });

    rows.addEventListener('input', recalculate);

    rows.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-item-remove]');
        if (removeButton) {
            removeButton.closest('[data-item-row]').remove();
            recalculate();
        }
    });

    // ----- Pembayaran -----
    const dueDateGroup = document.getElementById('due-date-group');
    form.querySelectorAll('input[name="payment_type"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            dueDateGroup.classList.toggle('d-none', radio.value !== 'tempo' || !radio.checked);
        });
    });

    recalculate();
}
