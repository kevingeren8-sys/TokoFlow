// Halaman kasir: keranjang, total, kembalian, dan pilihan tunai/kredit.
// Harga di sini hanya untuk tampilan; server tetap memakai harga dari database.
import { escapeHtml, setupLookup } from './lookup';

function formatRupiah(number) {
    return 'Rp ' + number.toLocaleString('id-ID');
}

export function setupPos() {
    const form = document.getElementById('pos-form');
    if (!form) {
        return;
    }

    const rows = document.getElementById('cart-rows');
    const template = document.getElementById('cart-row-template');
    const emptyRow = document.getElementById('cart-empty');
    const totalText = document.getElementById('pos-total');
    const changeText = document.getElementById('pos-change');
    const paidInput = document.getElementById('paid_amount');
    const searchInput = document.getElementById('pos-search');
    let nextIndex = Number(form.dataset.nextIndex);
    let total = 0;

    function isCash() {
        return form.querySelector('input[name="payment_type"]:checked').value === 'tunai';
    }

    // ----- Hitung ulang total dan kembalian -----
    function recalculate() {
        total = 0;

        rows.querySelectorAll('[data-cart-row]').forEach((row) => {
            const price = Number(row.dataset.price);
            const stock = Number(row.dataset.stock);
            const quantity = Number(row.querySelector('[data-cart-quantity]').value) || 0;
            const subtotal = price * quantity;

            row.querySelector('[data-cart-subtotal]').textContent = formatRupiah(subtotal);

            // Peringatan kalau jumlah melebihi stok (server tetap menolak).
            const warning = row.querySelector('[data-cart-stock-warning]');
            const tooMuch = quantity > stock;
            warning.textContent = tooMuch ? `Stok hanya ${stock}` : '';
            warning.classList.toggle('d-none', !tooMuch);
            row.classList.toggle('table-warning', tooMuch);

            total += subtotal;
        });

        totalText.textContent = formatRupiah(total);
        emptyRow.classList.toggle('d-none', rows.children.length > 0);

        // Kembalian baru dihitung setelah uang dibayar diisi.
        if (paidInput.value === '') {
            changeText.textContent = '–';
            changeText.classList.remove('text-danger');
            return;
        }

        const change = Number(paidInput.value) - total;
        changeText.textContent = change >= 0 ? formatRupiah(change) : 'Kurang ' + formatRupiah(-change);
        changeText.classList.toggle('text-danger', change < 0);
    }

    // ----- Tambah produk ke keranjang -----
    function addToCart(product) {
        const existing = rows.querySelector(`[data-cart-row][data-product-id="${product.id}"]`);
        if (existing) {
            const quantityInput = existing.querySelector('[data-cart-quantity]');
            quantityInput.value = Number(quantityInput.value) + 1;
            recalculate();
            return;
        }

        rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', nextIndex));
        nextIndex++;

        const row = rows.lastElementChild;
        row.dataset.productId = product.id;
        row.dataset.price = product.selling_price;
        row.dataset.stock = product.stock;
        row.querySelector('[data-cart-product-id]').value = product.id;
        row.querySelector('[data-cart-name]').textContent = product.name;
        row.querySelector('[data-cart-code]').textContent = product.code;
        row.querySelector('[data-cart-price-text]').textContent = formatRupiah(product.selling_price);

        recalculate();
    }

    setupLookup(document.getElementById('pos-product-lookup'), {
        renderItem: (product) => `
            <div class="d-flex justify-content-between gap-2">
                <span class="fw-semibold">${escapeHtml(product.name)}</span>
                <span class="text-nowrap">${formatRupiah(product.selling_price)}</span>
            </div>
            <div class="d-flex justify-content-between small">
                <code>${escapeHtml(product.code)}</code>
                <span class="${product.stock > 0 ? 'text-secondary' : 'text-danger'}">stok ${product.stock} ${escapeHtml(product.unit)}</span>
            </div>`,
        onSelect: (product, input) => {
            addToCart(product);
            input.value = '';
            input.focus(); // siap untuk scan berikutnya
        },
    });

    rows.addEventListener('input', recalculate);
    rows.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-cart-remove]');
        if (removeButton) {
            removeButton.closest('[data-cart-row]').remove();
            recalculate();
            searchInput.focus();
        }
    });

    // ----- Tunai -----
    paidInput.addEventListener('input', recalculate);

    form.querySelectorAll('[data-cash]').forEach((button) => {
        button.addEventListener('click', () => {
            paidInput.value = button.dataset.cash === 'exact' ? total : button.dataset.cash;
            recalculate();
        });
    });

    // ----- Kredit -----
    const customerIdInput = document.getElementById('customer_id');

    setupLookup(document.getElementById('customer-lookup'), {
        renderItem: (customer) => `
            <div class="fw-semibold">${escapeHtml(customer.name)}</div>
            <small class="text-secondary">${escapeHtml(customer.phone ?? '')}</small>`,
        onSelect: (customer, input) => {
            customerIdInput.value = customer.id;
            input.value = customer.name;
            input.classList.remove('is-invalid');
        },
    });

    document.getElementById('customer_search').addEventListener('input', () => {
        customerIdInput.value = '';
    });

    // ----- Pilih jenis pembayaran -----
    function togglePaymentType() {
        document.getElementById('cash-group').classList.toggle('d-none', !isCash());
        document.getElementById('credit-group').classList.toggle('d-none', isCash());
    }

    form.querySelectorAll('input[name="payment_type"]').forEach((radio) => {
        radio.addEventListener('change', togglePaymentType);
    });

    // Cegah klik "Bayar" dua kali (penjualan tercatat dobel).
    form.addEventListener('submit', () => {
        document.getElementById('pos-submit').disabled = true;
    });

    togglePaymentType();
    recalculate();
}
