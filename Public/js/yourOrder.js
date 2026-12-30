document.addEventListener("DOMContentLoaded", function () {

    initSelects();
    initInputs();
    initPhpCart();
    initPhpMessages();

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    const t = {
        pl: {
            updated: 'Zaktualizowaliśmy koszyk',
            info: 'Dostosowaliśmy ilości do magazynu.',
            max: 'maksymalnie',
            unavailable: 'produkt niedostępny',
            was: 'było'
        },
        en: {
            updated: 'Cart updated',
            info: 'We adjusted stock availability.',
            max: 'max',
            unavailable: 'product unavailable',
            was: 'was'
        }
    };

    function tr(key) {
        return (t[language] || t.pl)[key] || key;
    }

    async function updateCart(peonyId, quantity) {
        try {
            const res = await fetch(url('ajaxUpdateCart'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    peonyId,
                    quantity
                })
            });

            const data = await res.json();

            if (!data.success) return;

            updateTotals(data);

            if (data.cart) {
                localStorage.setItem(
                    "cartItems",
                    JSON.stringify(data.cart.items || [])
                );

                localStorage.setItem(
                    "totalPricePLN",
                    data.cart.totalPricePLN ?? 0
                );

                localStorage.setItem(
                    "totalPriceEUR",
                    data.cart.totalPriceEUR ?? 0
                );
            }

            if (data.messages?.length) {
                showCartUpdatedModal({ messages: data.messages });
            }

        } catch (e) {
            console.error("updateCart error:", e);
            window.showMessage('connectionError');
        }
    }

    function initSelects() {

        document.querySelectorAll('.quantity-select').forEach(select => {

            select.addEventListener('change', async function () {

                const parent = this.closest('.koszyk-item');
                const input = parent.querySelector('.custom-quantity-input');

                const max = parseInt(this.dataset.availableStock, 10);
                let value = this.value;

                const peonyId = this.dataset.peonyId;

                if (!peonyId) {
                    console.error("Missing index in dataset!");
                    return;
                }

                if (value === 'custom') {
                    this.style.display = 'none';
                    input.style.display = 'inline-block';
                    input.focus();
                    return;
                }

                value = parseInt(value, 10);

                if (value > max) {
                    value = max;
                    this.value = max;

                    showInlineMessage(parent,
                        `${this.dataset.productName}: ${tr('max')} ${max}`
                    );
                }

                await updateCart(peonyId, value);
            });
        });
    }

    function initInputs() {

        document.querySelectorAll('.custom-quantity-input').forEach(input => {

            input.addEventListener('input', function () {

                const max = parseInt(this.dataset.availableStock, 10);
                let value = parseInt(this.value, 10);

                if (value > max) {
                    this.value = max;

                    showInlineMessage(
                        this.closest('.koszyk-item'),
                        `${this.dataset.productName}: ${tr('max')} ${max}`
                    );
                }

                if (this.value !== '' && (value < 1 || isNaN(value))) {
                    this.value = 1;
                }
            });

            input.addEventListener('change', async function () {

                const parent = this.closest('.koszyk-item');
                const select = parent.querySelector('.quantity-select');

                const peonyId = this.dataset.peonyId;
                if (!peonyId) return;

                let value = parseInt(this.value, 10);

                if (isNaN(value) || value < 1) value = 1;

                const max = parseInt(this.dataset.availableStock, 10);
                if (value > max) value = max;

                this.value = value;

                if (value <= 9) {
                    select.style.display = 'inline-block';
                    this.style.display = 'none';

                    select.value = value;

                } else {
                    select.value = 'custom';
                }

                await updateCart(peonyId, value);
            });
        });
    }

    function initPhpMessages() {

        const msgBox = document.getElementById('phpMessage');
        if (!msgBox) return;

        try {
            const data = JSON.parse(msgBox.dataset.komunikaty || '[]');

            if (data.length) {
                showCartUpdatedModal({ messages: data });
            }

        } catch (e) {
            console.error("JSON error:", e);
        }
    }

    function initPhpCart() {
        const cartBox = document.getElementById('phpCart');

        if (!cartBox) return;

        try {
            const items = JSON.parse(cartBox.dataset.items || '[]');

            localStorage.setItem(
                'cartItems',
                JSON.stringify(items)
            );

            localStorage.setItem(
                'totalPricePLN',
                cartBox.dataset.totalPln || '0'
            );

            localStorage.setItem(
                'totalPriceEUR',
                cartBox.dataset.totalEur || '0'
            );

        } catch (e) {
            console.error("PHP cart JSON error:", e);
        }
    }
});

function updateTotals(data) {

    const el = document.getElementById('totalValue');
    if (!el) return;

    const pln = Number(data.totalPLN ?? data.cart?.totalPricePLN ?? 0).toFixed(2);
    const eur = Number(data.totalEUR ?? data.cart?.totalPriceEUR ?? 0).toFixed(2);

    el.dataset.pln = pln;
    el.dataset.eur = eur;

    el.textContent =
        currency === 'PLN'
            ? `${pln} PLN`
            : `${eur} EUR`;
}

function showInlineMessage(container, text) {

    let box = container.querySelector('.quantity-message');

    if (!box) {
        box = document.createElement('div');
        box.className = 'quantity-message';
        container.appendChild(box);
    }

    box.textContent = text;
    box.style.display = 'block';

    clearTimeout(box._t);
    box._t = setTimeout(() => {
        box.style.display = 'none';
    }, 2500);
}

function showCartUpdatedModal(data) {

    const overlay = document.createElement('div');
    overlay.className = 'modal-overlay';

    const box = document.createElement('div');
    box.className = 'modal-box';

    const header = document.createElement('div');
    header.className = 'modal-header';

    const title = document.createElement('h3');
    title.textContent = language === 'pl'
        ? 'Zaktualizowaliśmy koszyk'
        : 'Cart updated';

    const info = document.createElement('p');
    info.textContent = language === 'pl'
        ? 'Dostosowaliśmy ilości do magazynu.'
        : 'We adjusted stock availability.';

    header.appendChild(title);
    header.appendChild(info);

    const content = document.createElement('div');
    content.className = 'modal-content';

    const ul = document.createElement('ul');

    data.messages.forEach(m => {

        const li = document.createElement('li');

        if (m.type === 'warning') {

            li.textContent = language === 'pl'
                ? `${m.product}: zmieniono z ${m.ordered} szt. na ${m.available} szt.`
                : `${m.product}: change from ${m.ordered} pcs to ${m.available})`;

        } else if (m.type === 'error') {

            li.textContent = language === 'pl'
                ? `${m.product}: produkt niedostępny`
                : `${m.product}: product unavailable`;
        }

        ul.appendChild(li);
    });

    content.appendChild(ul);

    const footer = document.createElement('div');
    footer.className = 'modal-footer';

    const btn = document.createElement('button');
    btn.className = 'btn btn-secondary';
    btn.textContent = 'OK';
    btn.onclick = () => overlay.remove();

    footer.appendChild(btn);

    box.appendChild(header);
    box.appendChild(content);
    box.appendChild(footer);

    overlay.appendChild(box);
    document.body.appendChild(overlay);

    overlay.onclick = (e) => {
        if (e.target === overlay) overlay.remove();
    };
}

async function removeFromOrderCart(peonyId) {

    try {

        const res = await fetch(url('ajaxUpdateCart'), {

            method: 'POST',

            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },

            body: new URLSearchParams({
                peonyId,
                quantity: 0
            })
        });

        const data = await res.json();

        if (!data.success) { return; }

        if (!data.cart.items.length) {

            localStorage.removeItem('cartItems');
            localStorage.removeItem('totalPricePLN');
            localStorage.removeItem('totalPriceEUR');

            window.location.href = url('glowna');

            return;
        }

        localStorage.setItem(
            'cartItems',
            JSON.stringify(data.cart.items || [])
        );

        localStorage.setItem(
            'totalPricePLN',
            data.cart.totalPricePLN
        );

        localStorage.setItem(
            'totalPriceEUR',
            data.cart.totalPriceEUR
        );

        const item = document.querySelector(
            `.koszyk-item[data-peony-id="${peonyId}"]`
        );

        if (item) {
            item.remove();
        }

        updateTotals(data);

        if (!data.cart.items.length) {

            window.location.href = url('glowna');
        }

    } catch (e) {

        console.error('removeFromOrderCart error:', e);
    }
}