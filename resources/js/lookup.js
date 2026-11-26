// Kotak pencarian dengan mengetik: hasil diambil dari URL di atribut data-lookup-url (JSON).
// Tekan Enter untuk langsung memilih kalau hasilnya cuma satu (cocok untuk scan barcode).

export function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}

export function setupLookup(wrapper, { renderItem, onSelect }) {
    const input = wrapper.querySelector('[data-lookup-input]');
    const resultBox = wrapper.querySelector('[data-lookup-results]');
    const url = wrapper.dataset.lookupUrl;

    let results = [];
    let timer = null;

    async function search() {
        const keyword = input.value.trim();

        if (keyword === '') {
            hideResults();
            return [];
        }

        // URL bisa saja sudah punya parameter lain, jadi q ditambahkan lewat URLSearchParams.
        const requestUrl = new URL(url, window.location.origin);
        requestUrl.searchParams.set('q', keyword);

        const response = await fetch(requestUrl, {
            headers: { Accept: 'application/json' },
        });
        results = await response.json();
        showResults();

        return results;
    }

    function showResults() {
        resultBox.innerHTML = '';

        if (results.length === 0) {
            resultBox.innerHTML = '<div class="list-group-item text-secondary small">Tidak ditemukan.</div>';
        }

        results.forEach((item) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'list-group-item list-group-item-action';
            button.innerHTML = renderItem(item);
            button.addEventListener('click', () => choose(item));
            resultBox.appendChild(button);
        });

        resultBox.classList.remove('d-none');
    }

    function hideResults() {
        resultBox.classList.add('d-none');
    }

    function choose(item) {
        hideResults();
        onSelect(item, input);
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(search, 250);
    });

    input.addEventListener('keydown', async (event) => {
        if (event.key === 'Escape') {
            hideResults();
        }

        if (event.key === 'Enter') {
            event.preventDefault(); // jangan kirim form
            clearTimeout(timer);

            const found = await search();
            if (found.length === 1) {
                choose(found[0]);
            }
        }
    });

    document.addEventListener('click', (event) => {
        if (!wrapper.contains(event.target)) {
            hideResults();
        }
    });
}
