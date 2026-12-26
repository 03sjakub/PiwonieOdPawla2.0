(function () {
    const tokenMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = tokenMeta ? tokenMeta.getAttribute('content') : '';

    function isSameOrigin(address) {
        try {
            return new URL(address, window.location.href).origin === window.location.origin;
        } catch (e) {
            return false;
        }
    }

    function addTokenToForm(form) {
        if (!csrfToken || (form.getAttribute('method') || '').toLowerCase() !== 'post') {
            return;
        }

        if (!isSameOrigin(form.getAttribute('action') || window.location.href)) {
            return;
        }

        let input = form.querySelector('input[name="csrf_token"]');

        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'csrf_token';
            form.appendChild(input);
        }

        input.value = csrfToken;
    }

    const originalSubmit = HTMLFormElement.prototype.submit;

    HTMLFormElement.prototype.submit = function () {
        addTokenToForm(this);
        return originalSubmit.call(this);
    };

    const originalFetch = window.fetch.bind(window);

    async function reloadWhenExpired(response) {
        if (response.status !== 403) {
            return;
        }

        const data = await response.clone().json().catch(() => null);

        if (data?.error !== 'csrf') {
            return;
        }

        window.showMessage?.('csrfExpired');
        setTimeout(() => window.location.reload(), 2500);
    }

    window.fetch = function (input, init) {
        init = init || {};

        const isRequest = input instanceof Request;
        const method = (init.method || (isRequest ? input.method : 'GET')).toUpperCase();
        const url = new URL(isRequest ? input.url : input, window.location.href);

        if (csrfToken && method !== 'GET' && method !== 'HEAD' && url.origin === window.location.origin) {
            const headers = new Headers(init.headers || (isRequest ? input.headers : undefined));
            headers.set('X-CSRF-Token', csrfToken);
            init = Object.assign({}, init, { headers: headers });
        }

        const request = originalFetch(input, init);

        if (method !== 'GET' && url.origin === window.location.origin) {
            request.then(reloadWhenExpired, () => {});
        }

        return request;
    };

    const allowedHandlers = [
        'currentSlide',
        'decreaseQuantity',
        'goBack',
        'increaseQuantity',
        'limitCartQuantity',
        'plusSlides',
        'removeFromCart',
        'removeFromOrderCart',
        'toggleSlideshow',
        'validateCartQuantity'
    ];

    function callHandler(element, event, attribute) {
        const name = element.getAttribute(attribute);
        const handler = name && allowedHandlers.includes(name) ? window[name] : null;

        if (typeof handler !== 'function') {
            return;
        }

        if (element.hasAttribute('data-arg')) {
            const arg = element.getAttribute('data-arg');
            handler(arg !== '' && !isNaN(arg) ? Number(arg) : arg);
        } else {
            handler(element, event);
        }
    }

    document.addEventListener('submit', function (event) {
        const form = event.target;

        if (form.hasAttribute('data-prevent-submit')) {
            event.preventDefault();
            return;
        }

        const message = form.getAttribute('data-confirm');

        if (message && !window.confirm(message)) {
            event.preventDefault();
            return;
        }

        if (form.hasAttribute('data-clear-storage')) {
            try {
                ['cartItems', 'totalPricePLN', 'totalPriceEUR', 'ordersOwnerFilters', 'diggingFilters'].forEach(function (key) {
                    localStorage.removeItem(key);
                });
                sessionStorage.clear();
            } catch (error) {
            }
        }

        addTokenToForm(form);
    }, true);

    document.addEventListener('click', function (event) {
        const target = event.target.closest('[data-href], [data-back], [data-open], [data-close], [data-confirm], [data-on-click]');

        if (!target || target.tagName === 'FORM') {
            return;
        }

        if (target.hasAttribute('data-confirm') && !window.confirm(target.getAttribute('data-confirm'))) {
            event.preventDefault();
            return;
        }

        if (target.hasAttribute('data-href')) {
            event.preventDefault();
            const destination = new URL(target.getAttribute('data-href'), window.location.href);

            if (destination.origin === window.location.origin) {
                window.location.href = destination.href;
            }
        } else if (target.hasAttribute('data-back')) {
            event.preventDefault();
            window.history.back();
        } else if (target.hasAttribute('data-open')) {
            event.preventDefault();
            const element = document.querySelector(target.getAttribute('data-open'));
            if (element) element.style.display = 'block';
        } else if (target.hasAttribute('data-close')) {
            event.preventDefault();
            const element = document.querySelector(target.getAttribute('data-close'));
            if (element) element.style.display = 'none';
        } else if (target.hasAttribute('data-on-click')) {
            callHandler(target, event, 'data-on-click');
        }
    });

    document.addEventListener('change', function (event) {
        const target = event.target;

        if (target.hasAttribute && target.hasAttribute('data-autosubmit') && target.form) {
            target.form.submit();
        }
    });

    document.addEventListener('input', function (event) {
        if (event.target.hasAttribute && event.target.hasAttribute('data-on-input')) {
            callHandler(event.target, event, 'data-on-input');
        }
    });

    const keyboardSelector = '[data-href], [data-back], [data-open], [data-close], [data-on-click], .accordion-header';

    function makeKeyboardAccessible(root) {
        root.querySelectorAll(keyboardSelector).forEach(function (element) {
            const isNative = element.matches('button, input, select, textarea, a[href]');

            if (isNative || element.hasAttribute('tabindex')) {
                return;
            }

            element.setAttribute('tabindex', '0');
            element.setAttribute('role', 'button');
            element.setAttribute('data-keyboard-button', '');
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }

        const target = event.target;

        if (target.hasAttribute && target.hasAttribute('data-keyboard-button')) {
            event.preventDefault();
            target.click();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        makeKeyboardAccessible(document);

        new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                mutation.addedNodes.forEach(function (node) {
                    if (node.nodeType === 1) {
                        makeKeyboardAccessible(node.parentNode || node);
                    }
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    });

    document.addEventListener('focusout', function (event) {
        if (event.target.hasAttribute && event.target.hasAttribute('data-on-blur')) {
            callHandler(event.target, event, 'data-on-blur');
        }
    });


})();