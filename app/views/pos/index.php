<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <div class="eyebrow">TRANSAKSI BARU</div>
        <h1 class="h3 mb-0">Kasir</h1>
    </div>
    <span class="text-secondary">Kasir: <?= e($user['name']) ?></span>
</div>

<div class="row g-4">
    <section class="col-lg-5">
        <div class="card h-100">
            <div class="card-body">
                <label class="form-label fw-semibold" for="product-search">Cari produk</label>
                <input class="form-control form-control-lg" id="product-search" placeholder="Ketik nama, kode, atau barcode" autocomplete="off" autofocus>
                <div class="form-text mb-3">Hasil pencarian akan muncul otomatis.</div>
                <div id="search-results" class="list-group" aria-live="polite"></div>
            </div>
        </div>
    </section>
    <section class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0">Keranjang</h2>
                    <button class="btn btn-sm btn-outline-secondary" id="clear-cart" type="button">Kosongkan</button>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>Produk</th><th class="text-end">Harga</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th><th></th></tr></thead>
                        <tbody id="cart-items"><tr><td class="text-secondary py-4 text-center" colspan="5">Keranjang masih kosong.</td></tr></tbody>
                    </table>
                </div>
                <div class="border-top pt-3">
                    <div class="d-flex justify-content-between fs-5 fw-bold mb-3"><span>Total</span><span id="cart-total">Rp 0</span></div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="payment">Uang diterima</label>
                            <input class="form-control" id="payment" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Kembalian</label>
                            <div class="form-control bg-light fw-semibold" id="change-amount">Rp 0</div>
                        </div>
                    </div>
                    <div id="checkout-message" class="mt-3" aria-live="polite"></div>
                    <button class="btn btn-primary btn-lg w-100 mt-3" id="checkout" type="button" disabled>Simpan transaksi &amp; cetak struk</button>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
(() => {
    const baseUrl = <?= json_encode(url(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const csrfToken = <?= json_encode(Csrf::token()) ?>;
    const searchInput = document.getElementById('product-search');
    const results = document.getElementById('search-results');
    const cartBody = document.getElementById('cart-items');
    const paymentInput = document.getElementById('payment');
    const checkoutButton = document.getElementById('checkout');
    const message = document.getElementById('checkout-message');
    const cart = new Map();
    let searchTimer;

    const toCents = value => {
        const parts = String(value).split('.');
        return (Number(parts[0] || 0) * 100) + Number((parts[1] || '').padEnd(2, '0').slice(0, 2));
    };
    const rupiah = cents => new Intl.NumberFormat('id-ID', {
        style: 'currency', currency: 'IDR', maximumFractionDigits: 2
    }).format(cents / 100);

    function updateTotals() {
        const total = [...cart.values()].reduce((sum, item) => sum + toCents(item.price) * item.qty, 0);
        const paid = toCents(paymentInput.value || '0');
        document.getElementById('cart-total').textContent = rupiah(total);
        document.getElementById('change-amount').textContent = rupiah(Math.max(0, paid - total));
        checkoutButton.disabled = cart.size === 0 || paid < total;
        return total;
    }

    function renderCart() {
        cartBody.replaceChildren();
        if (cart.size === 0) {
            const row = cartBody.insertRow();
            const cell = row.insertCell();
            cell.colSpan = 5;
            cell.className = 'text-secondary py-4 text-center';
            cell.textContent = 'Keranjang masih kosong.';
        }
        for (const [id, item] of cart) {
            const row = cartBody.insertRow();
            const productCell = row.insertCell();
            productCell.innerHTML = '';
            const name = document.createElement('div');
            name.className = 'fw-semibold';
            name.textContent = item.name;
            const code = document.createElement('small');
            code.className = 'text-secondary';
            code.textContent = item.code;
            productCell.append(name, code);
            row.insertCell().className = 'text-end';
            row.cells[1].textContent = rupiah(toCents(item.price));
            const qtyCell = row.insertCell();
            qtyCell.className = 'text-center';
            const qtyInput = document.createElement('input');
            qtyInput.type = 'number';
            qtyInput.min = '1';
            qtyInput.max = String(item.stock);
            qtyInput.value = String(item.qty);
            qtyInput.className = 'form-control form-control-sm qty-input mx-auto';
            qtyInput.setAttribute('aria-label', 'Jumlah ' + item.name);
            qtyInput.addEventListener('change', () => {
                const next = Number.parseInt(qtyInput.value, 10);
                if (!Number.isInteger(next) || next < 1 || next > item.stock) {
                    qtyInput.value = String(item.qty);
                    message.innerHTML = '<div class="alert alert-warning py-2">Jumlah melebihi stok tersedia (' + item.stock + ').</div>';
                    return;
                }
                item.qty = next;
                message.replaceChildren();
                renderCart();
            });
            qtyCell.append(qtyInput);
            const subtotalCell = row.insertCell();
            subtotalCell.className = 'text-end fw-semibold';
            subtotalCell.textContent = rupiah(toCents(item.price) * item.qty);
            const actionCell = row.insertCell();
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn btn-sm btn-outline-danger';
            remove.textContent = '×';
            remove.setAttribute('aria-label', 'Hapus ' + item.name);
            remove.addEventListener('click', () => {
                cart.delete(id);
                renderCart();
            });
            actionCell.append(remove);
        }
        updateTotals();
    }

    function addProduct(product) {
        const id = Number(product.id);
        if (Number(product.stock) < 1) {
            message.innerHTML = '<div class="alert alert-warning py-2">Stok produk habis.</div>';
            return;
        }
        const current = cart.get(id);
        if (current && current.qty >= Number(product.stock)) {
            message.innerHTML = '<div class="alert alert-warning py-2">Jumlah sudah mencapai stok tersedia.</div>';
            return;
        }
        cart.set(id, current
            ? {...current, qty: current.qty + 1}
            : {id, code: product.code, name: product.name, price: product.price, stock: Number(product.stock), qty: 1});
        message.replaceChildren();
        renderCart();
        searchInput.select();
    }

    async function searchProducts() {
        const query = searchInput.value.trim();
        results.replaceChildren();
        if (!query) return;
        try {
            const response = await fetch(baseUrl + 'pos/search?q=' + encodeURIComponent(query));
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Pencarian produk gagal.');
            if (data.products.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'list-group-item text-secondary';
                empty.textContent = 'Produk tidak ditemukan.';
                results.append(empty);
                return;
            }
            for (const product of data.products) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'list-group-item list-group-item-action d-flex justify-content-between gap-3 text-start';
                const description = document.createElement('span');
                const name = document.createElement('span');
                name.className = 'd-block fw-semibold';
                name.textContent = product.name;
                const detail = document.createElement('small');
                detail.className = 'text-secondary';
                detail.textContent = product.code + ' · Stok ' + product.stock;
                description.append(name, detail);
                const price = document.createElement('span');
                price.className = 'text-nowrap fw-semibold';
                price.textContent = rupiah(toCents(product.price));
                button.append(description, price);
                button.disabled = Number(product.stock) < 1;
                button.addEventListener('click', () => addProduct(product));
                results.append(button);
            }
        } catch (error) {
            const item = document.createElement('div');
            item.className = 'list-group-item text-danger';
            item.textContent = error.message;
            results.append(item);
        }
    }

    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(searchProducts, 180);
    });
    searchInput.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            const first = results.querySelector('button:not(:disabled)');
            if (first) {
                event.preventDefault();
                first.click();
            }
        }
    });
    paymentInput.addEventListener('input', updateTotals);
    document.getElementById('clear-cart').addEventListener('click', () => {
        cart.clear();
        paymentInput.value = '';
        message.replaceChildren();
        renderCart();
    });
    checkoutButton.addEventListener('click', async () => {
        checkoutButton.disabled = true;
        message.replaceChildren();
        const receiptWindow = window.open('about:blank', '_blank');
        try {
            const response = await fetch(baseUrl + 'pos/checkout', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken},
                body: JSON.stringify({
                    cart: [...cart.values()].map(item => ({product_id: item.id, qty: item.qty})),
                    payment: paymentInput.value
                })
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Transaksi tidak dapat disimpan.');
            const receiptUrl = baseUrl + 'transactions/' + data.transaction.id + '/receipt';
            if (receiptWindow) receiptWindow.location = receiptUrl;
            else window.location.href = receiptUrl;
        } catch (error) {
            if (receiptWindow) receiptWindow.close();
            message.innerHTML = '<div class="alert alert-danger py-2"></div>';
            message.querySelector('.alert').textContent = error.message;
            checkoutButton.disabled = false;
        }
    });

    renderCart();
})();
</script>
