document.addEventListener("DOMContentLoaded", function () {
    const filterForm = document.getElementById("product-filter-form");
    const container = document.querySelector(".containerZamow");

    const sliderEl = document.getElementById("price_range");
    const minCena = document.getElementById("min_cena");
    const maxCena = document.getElementById("max_cena");
    const minCenaValue = document.getElementById("min-cena-value");
    const maxCenaValue = document.getElementById("max-cena-value");

    const searchInput = filterForm.querySelector('input[name="name"]');
    const resetButton = document.querySelector(".reset-filters-button");

    const positionKey = "offerPosition";
    const filtersKey = "offerFilters";
    const maxPrice = 5000;

    let timeout = null;

    function savePosition(event) {
        const link = event.target.closest(".product-link, .edit-button, .delete-button");

        if (!link) return;

        const product = link.closest("[data-product]");

        sessionStorage.setItem(positionKey, JSON.stringify({
            id: product.dataset.product,
            top: product.getBoundingClientRect().top,
            scroll: window.scrollY
        }));

        sessionStorage.setItem("offerProducts", JSON.stringify(
            Array.from(container.querySelectorAll(".product")).map(item => ({
                id: item.dataset.product,
                path: item.querySelector(".product-link").pathname,
                name: item.querySelector(".product-title").textContent
            }))
        ));
    }

    function restorePosition() {
        const saved = sessionStorage.getItem(positionKey);
        if (!saved) return;

        sessionStorage.removeItem(positionKey);

        const position = JSON.parse(saved);
        const product = container.querySelector(`[data-product="${Number(position.id)}"]`);

        function scrollToPosition() {
            window.scrollTo({
                top: product
                    ? product.getBoundingClientRect().top + window.scrollY - position.top
                    : position.scroll,
                behavior: "instant"
            });
        }

        scrollToPosition();
        requestAnimationFrame(() => requestAnimationFrame(scrollToPosition));
    }

    function saveFilters() {
        const data = Object.fromEntries(new FormData(filterForm));

        data.min_cena = minCena.value;
        data.max_cena = maxCena.value;

        sessionStorage.setItem(filtersKey, JSON.stringify(data));

        history.pushState(data, "", "");
    }

    function restoreFilters() {
        const saved = sessionStorage.getItem(filtersKey);
        if (!saved) return;

        const data = JSON.parse(saved);

        Object.keys(data).forEach(key => {
            const el = filterForm.querySelector(`[name="${key}"]`);
            if (el) el.value = data[key];
        });

        if (data.min_cena && data.max_cena && sliderEl.noUiSlider) {
            sliderEl.noUiSlider.set([data.min_cena, data.max_cena]);
        }
    }

    async function fetchProducts(push = true) {
        const formData = new FormData(filterForm);

        if (push) {
            saveFilters();
        }

        try {
            const res = await fetch(window.location.href, {
                method: "POST",
                body: formData
            });

            const html = await res.text();

            const parser = new DOMParser();
            const doc = parser.parseFromString(html, "text/html");

            const newProducts = doc.querySelector(".containerZamow");

            if (newProducts) {
                container.innerHTML = newProducts.innerHTML;
            }

        } catch (err) {
            console.error("Fetch error:", err);
        }
    }

    function debounceFetch() {
        clearTimeout(timeout);
        timeout = setTimeout(() => fetchProducts(true), 300);
    }

    noUiSlider.create(sliderEl, {
        start: [0, maxPrice],
        connect: true,
        range: {
            min: [0, 1],
            "50%": [300, 5],
            "75%": [1000, 50],
            max: maxPrice
        },
        format: {
            to: v => Math.round(v),
            from: v => Math.round(v)
        }
    });

    sliderEl.noUiSlider.on("update", function (values, handle, unencoded, tap, positions) {
        const min = Number(values[0]);
        const max = Number(values[1]);

        minCena.value = min;
        maxCena.value = max;

        minCenaValue.innerText = min;
        maxCenaValue.innerText = max;

        minCenaValue.style.left = positions[0] + "%";
        maxCenaValue.style.left = positions[1] + "%";
    });

    sliderEl.noUiSlider.on("change", debounceFetch);

    searchInput.addEventListener("input", debounceFetch);
    filterForm.querySelectorAll("select").forEach(select => select.addEventListener("change", debounceFetch));

    resetButton?.addEventListener("click", function () {

        sessionStorage.removeItem(filtersKey);

        filterForm.reset();
        sliderEl.noUiSlider.set([0, maxPrice]);

        history.pushState({}, "", "");

        fetchProducts(false);
    });

    window.addEventListener("popstate", function (event) {
        const state = event.state;

        if (!state) return;

        Object.keys(state).forEach(key => {
            const el = filterForm.querySelector(`[name="${key}"]`);
            if (el) el.value = state[key];
        });

        if (state.min_cena && state.max_cena) {
            sliderEl.noUiSlider.set([state.min_cena, state.max_cena]);
        }

        fetchProducts(false);
    });

    container.addEventListener("click", savePosition);

    if (sessionStorage.getItem(positionKey)) {
        history.scrollRestoration = "manual";
    }

    restoreFilters();
    fetchProducts(false).then(function () {
        restorePosition();
        history.scrollRestoration = "auto";
    });

});

function limitCartQuantity(input) {
    const max = parseInt(input.dataset.availableStock, 10);
    const value = parseInt(input.value, 10);

    if (input.value === '') {
        return;
    }

    if (isNaN(value) || value < 1) {
        input.value = 1;
        return;
    }

    if (value > max) {
        input.value = max;
    }
}

function validateCartQuantity(input) {
    const max = parseInt(input.dataset.availableStock, 10);
    let value = parseInt(input.value, 10);

    if (isNaN(value) || value < 1) {
        input.value = 1;
        return;
    }

    if (value > max) {
        input.value = max;
    }
}