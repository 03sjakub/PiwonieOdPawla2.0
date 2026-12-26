document.addEventListener('DOMContentLoaded', () => {

    const form = document.getElementById("regulamin-form");

    if (!form) return;

    const orderButton = document.getElementById("order");

    window.addEventListener("pageshow", () => {
        orderButton.disabled = false;
    });

    form.addEventListener("submit", async (e) => {

        e.preventDefault();

        if (orderButton.disabled) return;

        const acceptCheckbox = document.getElementById("accept");
        const err = document.getElementById('regulaminError');

        if (!acceptCheckbox.checked) {

            err.textContent = language === 'pl'
                ? 'Akceptacja regulaminu jest wymagana.'
                : 'You must accept the terms and conditions.';

            err.style.display = 'block';

            return;
        }

        orderButton.disabled = true;

        try {

            const response = await fetch('ajaxValidateOrder', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    order: 1
                })
            });

            const data = await response.json();

            if (!data.success) {
                orderButton.disabled = false;
                return;
            }

            if (data.cart) {

                localStorage.setItem(
                    'cartItems',
                    JSON.stringify(data.cart.items || [])
                );

                localStorage.setItem(
                    'totalPricePLN',
                    data.cart.totalPricePLN ?? 0
                );

                localStorage.setItem(
                    'totalPriceEUR',
                    data.cart.totalPriceEUR ?? 0
                );
            }

            if (data.hasChanges) {
                if (!data.cart?.items?.length) {

                    orderButton.disabled = false;
                    showCartUpdatedModal(data);

                    return;
                }

                sessionStorage.setItem(
                    'cartModal',
                    JSON.stringify(data)
                );

                window.location.reload();

                return;
            }

            form.submit();

        } catch (err) {

            console.error(err);
            orderButton.disabled = false;
            window.showMessage('connectionError');
        }
    });
    const modalData = sessionStorage.getItem('cartModal');

    if (modalData) {

        try {

            const data = JSON.parse(modalData);

            sessionStorage.removeItem('cartModal');

            showCartUpdatedModal(data);

        } catch (e) {

            console.error('cartModal JSON error:', e);

            sessionStorage.removeItem('cartModal');
        }
    }


    function showCartUpdatedModal(data) {

        const overlay = document.createElement('div');
        overlay.className = 'modal-overlay';


        const box = document.createElement('div');
        box.className = 'modal-box';


        const closeX = document.createElement('div');
        closeX.className = 'modal-close';
        closeX.innerHTML = '&times;';

        closeX.onclick = closeModal;


        const title = document.createElement('h3');
        title.textContent = language === 'pl'
            ? 'Zmieniliśmy Twój koszyk'
            : 'We updated your cart';


        const info = document.createElement('p');

        if (!data.cart?.items?.length) {

            title.textContent = language === 'pl'
                ? 'Produkt jest już niedostępny'
                : 'The product is no longer available';

            info.textContent = language === 'pl'
                ? 'Wybrany przez Ciebie produkt został już kupiony przez innego klienta.'
                : 'The product you selected has already been purchased by another customer.';

        } else {

            info.textContent = language === 'pl'
                ? 'Dostosowaliśmy ilości produktów do dostępności magazynowej.'
                : 'We adjusted quantities based on stock availability.';
        }

        const ul = document.createElement('ul');

        if (data.messages?.length) {

            data.messages.forEach(m => {

                const li = document.createElement('li');

                if (m.type === 'warning') {

                    li.textContent = language === 'pl'
                        ? `${m.product}: ${m.ordered} → ${m.available}`
                        : `${m.product}: ${m.ordered} → ${m.available}`;

                } else if (m.type === 'error') {

                    li.textContent = language === 'pl'
                        ? `${m.product}: brak produktu`
                        : `${m.product}: product unavailable`;
                }

                ul.appendChild(li);
            });
        }

        const btnWrap = document.createElement('div');
        btnWrap.className = 'modal-buttons';


        const cartIsEmpty = !data.cart?.items?.length;

        if (!cartIsEmpty) {

            const btnForce = document.createElement('button');

            btnForce.className = 'btn btn-primary';

            btnForce.textContent = language === 'pl'
                ? 'Zamów mimo to'
                : 'Order anyway';


            btnForce.onclick = async () => {

                if (!document.getElementById("accept").checked) {
                    closeModal();
                    form.requestSubmit();
                    document.getElementById("regulaminError").scrollIntoView({ block: "center" });
                    return;
                }

                btnForce.disabled = true;

                try {

                    const res = await fetch('ajaxValidateOrder', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: new URLSearchParams({
                            order: 1,
                            forceOrder: 1
                        })
                    });

                    const r = await res.json();

                    if (r.success) {

                        document.getElementById('regulamin-form').submit();

                    } else {

                        btnForce.disabled = false;
                    }

                } catch (err) {

                    console.error(err);

                    btnForce.disabled = false;
                }
            };


            btnWrap.appendChild(btnForce);
        }

        const btnBack = document.createElement('button');

        btnBack.className = 'btn btn-secondary';

        btnBack.textContent = cartIsEmpty
            ? (
                language === 'pl'
                    ? 'Wróć do sklepu'
                    : 'Back to shop'
            )
            : (
                language === 'pl'
                    ? 'Wróć do koszyka'
                    : 'Back to cart'
            );


        btnBack.onclick = () => {

            if (cartIsEmpty) {

                window.location.href = 'zamow';

            } else {

                window.location.href = 'zamowienie';
            }
        };


        btnWrap.appendChild(btnBack);

        box.appendChild(closeX);
        box.appendChild(title);
        box.appendChild(info);

        if (data.messages?.length) {
            box.appendChild(ul);
        }

        box.appendChild(btnWrap);


        overlay.appendChild(box);

        document.body.appendChild(overlay);

        overlay.onclick = (e) => {

            if (e.target === overlay) {
                closeModal();
            }
        };

        document.addEventListener('keydown', escHandler);


        function escHandler(e) {

            if (e.key === 'Escape') {
                closeModal();
            }
        }


        function closeModal() {

            overlay.remove();

            document.removeEventListener(
                'keydown',
                escHandler
            );
        }
    }
});