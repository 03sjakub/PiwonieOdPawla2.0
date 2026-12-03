const body = document.body;
const currency = body.dataset.currency;
document.addEventListener("DOMContentLoaded", function() {
    const shoppingCart = document.getElementById('shopping-cart');
    const cartDropdown = document.getElementById('cart-dropdown');
    const totalPriceElement = document.getElementById('total-price');
    const cartItemsList = document.getElementById('cart-items-list');
    const checkoutButton = document.getElementById('checkout-button');
    const clearCartButton = document.getElementById('clear-cart-button');

    let serverCart = { items: [], totalPricePLN: 0, totalPriceEUR: 0 };

    try {
        serverCart = JSON.parse(body.dataset.cart || '{}');
    } catch (e) {
        console.error("Cart JSON error:", e);
    }

    let cartItems = Array.isArray(serverCart.items) ? serverCart.items : [];
    let totalPricePLN = parseFloat(serverCart.totalPricePLN) || 0;
    let totalPriceEUR = parseFloat(serverCart.totalPriceEUR) || 0;

    if (cartItems.length) {
        localStorage.setItem('cartItems', JSON.stringify(cartItems));
        localStorage.setItem('totalPricePLN', totalPricePLN.toFixed(2));
        localStorage.setItem('totalPriceEUR', totalPriceEUR.toFixed(2));
    } else {
        localStorage.removeItem('cartItems');
        localStorage.removeItem('totalPricePLN');
        localStorage.removeItem('totalPriceEUR');
    }
    let isCartInteractable = true;

    let isMouseOverCart = false;

    shoppingCart.addEventListener('mouseenter', () => {
        if (isCartInteractable && window.innerWidth > 1080) {
            cartDropdown.classList.add('visible');
            isMouseOverCart = true;
        }
    });

    shoppingCart.addEventListener('mouseleave', () => {
        setTimeout(() => {
            if (!isMouseOverCart) {
                cartDropdown.classList.remove('visible');
            }
        }, 300);
    });
    
    cartDropdown.addEventListener('mouseenter', () => {
        isMouseOverCart = true;
    });
    
    cartDropdown.addEventListener('mouseleave', () => {
        isMouseOverCart = false;
        setTimeout(() => {
            if (!shoppingCart.matches(':hover')) {
                cartDropdown.classList.remove('visible');
            }
        }, 300);
    });

    shoppingCart.addEventListener('click', (event) => {
        if (window.innerWidth <= 1080) {
            event.preventDefault();
            var checkoutButton = document.getElementById('checkout-button');
            checkoutButton.click();
        }
    });
    function closeCartOnClickOutside(event) {
        if (!cartDropdown.contains(event.target) && event.target !== shoppingCart) {
            cartDropdown.classList.remove('visible');
            document.removeEventListener('click', closeCartOnClickOutside);
            isCartInteractable = true;
        }
    }

    function temporarilyDisableInteractivity() {
        isCartInteractable = false;
        setTimeout(() => {
            isCartInteractable = true;
        }, 300);
    }

    function updateCartDisplay() {
        cartItemsList.innerHTML = '';
        let totalQuantity = 0;
        let totalPriceFormattedPLN = 0;
        let totalPriceFormattedEUR = 0;

        cartItems.forEach((item, index) => {
            const li = document.createElement('li');
            li.classList.add('cart-item');

            let currencySymbol = (currency === 'EUR') ? '€' : 'zł';
            let priceToDisplay = (currency === 'EUR') ? item.priceEUR : item.pricePLN;

            li.innerHTML = `
                 <span class="product-name">${item.title} - ${priceToDisplay} ${currencySymbol}</span>
                <div class="manage-quantity">
                    <button class="plus" onclick="increaseQuantity(${index})">+</button>
                    <span>${item.quantity}</span>
                    <button class="minus" onclick="decreaseQuantity(${index})">-</button>
                </div>
                <button class="remove-item-button" onclick="removeFromCart(${index})">🗑</button>
            `;
            cartItemsList.appendChild(li);
            
            totalQuantity += item.quantity;
            totalPriceFormattedPLN += item.pricePLN * item.quantity;
            totalPriceFormattedEUR += item.priceEUR * item.quantity;
        });

        if (currency === 'EUR') {
            totalPriceElement.textContent = `${totalQuantity} - € ${totalPriceFormattedPLN.toFixed(2)}`;
        } else {
            totalPriceElement.textContent = `${totalQuantity} - zł${totalPriceFormattedEUR.toFixed(2)}`;
        }
        totalPriceElement.textContent = `${totalQuantity}`;
    }

    function saveCartToStorage() {
        localStorage.setItem('cartItems', JSON.stringify(cartItems));
        localStorage.setItem('totalPricePLN', totalPricePLN.toFixed(2));
        localStorage.setItem('totalPriceEUR', totalPriceEUR.toFixed(2));
    }

    const quantityInputs = document.querySelectorAll('.cart-quantity-input');

    quantityInputs.forEach(input => {
            input.addEventListener('input', function() {
                const productId = this.dataset.productId;
                const availableStock = parseInt(this.dataset.availableStock, 10);
                const inputQuantity = parseInt(this.value, 10);

                let totalInCart = 0;
                cartItems.forEach(item => {
                    if (item.peonyId == productId) {
                        totalInCart += item.quantity;
                    }
                });

                const remainingStock = availableStock - totalInCart;

                if (inputQuantity > remainingStock) {
                    this.value = remainingStock;
                    alert(language === 'pl'
                        ? `Maksymalna ilość do dodania to ${remainingStock}!`
                        : `The maximum quantity you can add is ${remainingStock}!`);
                }

                if (inputQuantity < 1) {
                    this.value = 1;
                }
        });
    });

    window.addToCart = async function(
        peonyId,
        title,
        pricePLN,
        priceEUR,
        currency,
        quantity,
        availableStock,
        imagePath
    ) {

        try {

            const res = await fetch(url('ajaxAddToCart'), {

                method: 'POST',

                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },

                body: new URLSearchParams({
                    peonyId,
                    title,
                    pricePLN,
                    priceEUR,
                    quantity,
                    availableStock,
                    imagePath
                })
            });

            const data = await res.json();

            if (!data.success) return;

            localStorage.setItem(
                'cartItems',
                JSON.stringify(data.cart.items)
            );

            localStorage.setItem(
                'totalPricePLN',
                data.cart.totalPricePLN
            );

            localStorage.setItem(
                'totalPriceEUR',
                data.cart.totalPriceEUR
            );

            cartItems = data.cart.items;

            totalPricePLN = data.cart.totalPricePLN;
            totalPriceEUR = data.cart.totalPriceEUR;

            updateCartDisplay();

        } catch (e) {

            console.error(e);
        }
    };

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.add-to-cart-button');

        if (!button) return;

        const quantityInput = document.getElementById(
            button.dataset.quantityId
        );

        if (!quantityInput) return;

        addToCart(
            button.dataset.peonyId,
            button.dataset.title,
            Number(button.dataset.pricePln),
            Number(button.dataset.priceEur),
            button.dataset.currency,
            parseInt(quantityInput.value, 10),
            button.dataset.stock,
            button.dataset.image
        );
    });

    window.increaseQuantity = async function(index) {
        temporarilyDisableInteractivity();

        const item = cartItems[index];

        if (!item || item.quantity >= item.availableStock) {
            return;
        }

        await updateItemQuantity(item, item.quantity + 1);
    };

    window.decreaseQuantity = async function(index) {
        temporarilyDisableInteractivity();

        const item = cartItems[index];

        if (!item || item.quantity <= 1) {
            return;
        }

        await updateItemQuantity(item, item.quantity - 1);
    };

    async function updateItemQuantity(item, quantity) {
        try {
            const res = await fetch(url('ajaxUpdateCart'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    peonyId: item.peonyId,
                    quantity: quantity
                })
            });

            const data = await res.json();

            if (!res.ok || !data.success) {
                throw new Error('Nie udało się zaktualizować ilości produktu.');
            }

            cartItems = data.cart.items || [];
            totalPricePLN = parseFloat(data.cart.totalPricePLN) || 0;
            totalPriceEUR = parseFloat(data.cart.totalPriceEUR) || 0;

            saveCartToStorage();
            updateCartDisplay();

            cartDropdown.classList.add('visible');
        } catch (error) {
            console.error('Błąd aktualizacji ilości produktu:', error);
        }
    }

    window.removeFromCart = async function(index) {
        temporarilyDisableInteractivity();

        const item = cartItems[index];

        if (!item) {
            return;
        }

        try {
            const res = await fetch(url('ajaxUpdateCart'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    peonyId: item.peonyId,
                    quantity: 0
                })
            });

            const data = await res.json();

            if (!data.success) {
                return;
            }

            cartItems = data.cart.items || [];

            totalPricePLN = parseFloat(data.cart.totalPricePLN) || 0;
            totalPriceEUR = parseFloat(data.cart.totalPriceEUR) || 0;

            saveCartToStorage();

            updateCartDisplay();

            cartDropdown.classList.add('visible');

            if (cartItems.length === 0) {
                cartDropdown.classList.remove('visible');
            }

        } catch (e) {
            console.error('removeFromCart error:', e);
        }
    };

    clearCartButton.addEventListener('click', async function() {
        temporarilyDisableInteractivity();

        try {
            const response = await fetch(url('ajaxClearCart'), {
                method: 'POST'
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error('Nie udało się wyczyścić koszyka.');
            }

            cartItems = [];
            totalPricePLN = 0;
            totalPriceEUR = 0;

            saveCartToStorage();
            updateCartDisplay();
            cartDropdown.classList.add('visible');

        } catch (error) {
            console.error('Błąd czyszczenia koszyka:', error);
        }
    });

    checkoutButton.addEventListener('click', async function() {

        if (cartItems.length === 0) {

            const message =
                window.messages.emptyCart[language] ||
                window.messages.emptyCart.pl;

            Toastify({
                text: message,
                duration: 5000,
                close: true,
                gravity: "top",
                position: "right",
                style: {
                    background: 'linear-gradient(to right, rgb(100, 0, 8), rgb(175, 0, 15))'
                }
            }).showToast();

            return;
        }

        try {
            const res = await fetch(url('ajaxValidateOrder'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                }
            });

            const data = await res.json();

            if (!data.success) {
                return;
            }

            cartItems = data.cart.items || [];

            totalPricePLN =
                parseFloat(data.cart.totalPricePLN) || 0;

            totalPriceEUR =
                parseFloat(data.cart.totalPriceEUR) || 0;

            saveCartToStorage();
            updateCartDisplay();

            window.location.href = url('zamowienie');

        } catch (e) {

            console.error('ajaxValidateOrder error:', e);
        }
    });
	updateCartDisplay();
});

