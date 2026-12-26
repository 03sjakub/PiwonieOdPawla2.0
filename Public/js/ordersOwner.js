document.addEventListener("DOMContentLoaded", function () {

    const filterForm = document.getElementById("order-filter-form");
    const ordersList = document.getElementById("ordersList");
    const ordersCount = document.getElementById("orders-count");

    const toggleBtn = document.getElementById("toggle-bulk-mode");
    const cancelBtn = document.getElementById("cancel-bulk-mode");
    const resetBtn = document.getElementById("reset-order-filters");

    if (!filterForm || !ordersList) {
        return;
    }

    if (toggleBtn) {
        toggleBtn.addEventListener("click", () => {
            document.body.classList.add("bulk-mode");
        });
    }

    if (cancelBtn) {
        cancelBtn.addEventListener("click", () => {

            document.body.classList.remove("bulk-mode");

            document.querySelectorAll(
                'input[name="selected_orders[]"]'
            ).forEach(el => {
                el.checked = false;
            });
        });
    }

    function loadOrders() {

        saveFilters();

        const formData = new FormData(filterForm);

        formData.append("ajax", "orders_filter");

        return fetch(filterForm.action || window.location.href, {
            method: "POST",
            body: formData,
            headers: {
                "X-Requested-With": "XMLHttpRequest"
            }
        })
            .then(response => {

                if (!response.ok) {
                    throw new Error(
                        "Błąd HTTP: " + response.status
                    );
                }

                return response.text();
            })
            .then(data => {

                ordersList.innerHTML = data;

                if (ordersCount) {

                    ordersCount.textContent =
                        ordersList.querySelectorAll(
                            ".order-item"
                        ).length;

                }

            })
            .catch(error => {

                console.error(
                    "Błąd ładowania zamówień:",
                    error
                );

            });
    }

    function saveFilters() {

        const filters = {
            statusOrder: filterForm.querySelector(
                '[name="statusOrder"]'
            )?.value || "",

            paymentMethod: filterForm.querySelector(
                '[name="paymentMethod"]'
            )?.value || "",

            deliveryMethod: filterForm.querySelector(
                '[name="deliveryMethod"]'
            )?.value || "",

            statusPayment: filterForm.querySelector(
                '[name="statusPayment"]'
            )?.value || "",

            orderYear: filterForm.querySelector(
                '[name="orderYear"]'
            )?.value ?? "",

            search: filterForm.querySelector(
                '[name="search"]'
            )?.value || ""
        };

        localStorage.setItem(
            "ordersOwnerFilters",
            JSON.stringify(filters)
        );
    }

    function loadSavedFilters() {

        const saved = localStorage.getItem(
            "ordersOwnerFilters"
        );

        if (!saved) {
            return false;
        }

        try {

            const filters = JSON.parse(saved);

            const statusOrder = filterForm.querySelector(
                '[name="statusOrder"]'
            );

            const paymentMethod = filterForm.querySelector(
                '[name="paymentMethod"]'
            );

            const statusPayment = filterForm.querySelector(
                '[name="statusPayment"]'
            );

            const orderYear = filterForm.querySelector(
                '[name="orderYear"]'
            );

            const searchInput = filterForm.querySelector(
                '[name="search"]'
            );


            if (statusOrder) {
                statusOrder.value =
                    filters.statusOrder ?? "";
            }

            if (paymentMethod) {
                paymentMethod.value =
                    filters.paymentMethod ?? "";
            }

            const deliveryMethod = filterForm.querySelector(
                '[name="deliveryMethod"]'
            );

            if (deliveryMethod) {
                deliveryMethod.value =
                    filters.deliveryMethod ?? "";
            }

            if (statusPayment) {
                statusPayment.value =
                    filters.statusPayment ?? "";
            }

            if (orderYear) {
                orderYear.value =
                    filters.orderYear ?? orderYear.dataset.default ?? "";
            }

            if (searchInput) {
                searchInput.value =
                    filters.search ?? "";
            }

            return true;

        } catch (error) {

            console.error(
                "Błąd odczytu zapisanych filtrów:",
                error
            );

            localStorage.removeItem(
                "ordersOwnerFilters"
            );

            return false;
        }
    }

    filterForm
        .querySelectorAll("select")
        .forEach(select => {

            select.addEventListener("change", function () {

                loadOrders();

            });

        });

    const searchInput = filterForm.querySelector(
        'input[name="search"]'
    );

    let searchTimeout = null;

    if (searchInput) {

        searchInput.addEventListener("input", function () {

            clearTimeout(searchTimeout);

            searchTimeout = setTimeout(() => {

                loadOrders();

            }, 300);

        });

    }

    if (resetBtn) {

        resetBtn.addEventListener("click", function () {

            const statusOrder = filterForm.querySelector(
                '[name="statusOrder"]'
            );

            const paymentMethod = filterForm.querySelector(
                '[name="paymentMethod"]'
            );

            const statusPayment = filterForm.querySelector(
                '[name="statusPayment"]'
            );

            const orderYear = filterForm.querySelector(
                '[name="orderYear"]'
            );


            if (statusOrder) {
                statusOrder.value = "";
            }

            if (paymentMethod) {
                paymentMethod.value = "";
            }

            const deliveryMethod = filterForm.querySelector(
                '[name="deliveryMethod"]'
            );

            if (deliveryMethod) {
                deliveryMethod.value = "";
            }

            if (statusPayment) {
                statusPayment.value = "";
            }

            if (orderYear) {
                orderYear.value = orderYear.dataset.default ?? "";
            }

            if (searchInput) {
                searchInput.value = "";
            }

            localStorage.removeItem(
                "ordersOwnerFilters"
            );

            loadOrders();
        });

    }
    const SCROLL_KEY = "ordersOwnerScroll";

    function rememberScroll() {
        sessionStorage.setItem(SCROLL_KEY, String(window.scrollY));
    }

    function restoreScroll() {
        const saved = sessionStorage.getItem(SCROLL_KEY);

        if (saved === null) {
            return;
        }

        sessionStorage.removeItem(SCROLL_KEY);

        const shippingReport = document.querySelector(".shipping-report");

        requestAnimationFrame(() => {
            if (shippingReport) {
                shippingReport.scrollIntoView({ block: "center" });
                return;
            }

            window.scrollTo(0, parseInt(saved, 10) || 0);
        });
    }

    document.addEventListener("submit", function (event) {
        if (event.target.id === "bulk-form") {
            rememberScroll();
        }
    });

    ordersList.addEventListener("click", function (event) {
        if (event.target.closest(".order-details-button")) {
            rememberScroll();
        }
    });

    const bulkStatusSelect = document.querySelector(".bulk-status-select");
    const bulkParcelSize = document.querySelector(".bulk-parcel-size");

    if (bulkStatusSelect && bulkParcelSize) {
        const syncParcelSize = () => {
            bulkParcelSize.hidden = bulkStatusSelect.value !== "packed";
        };

        bulkStatusSelect.addEventListener("change", syncParcelSize);
        syncParcelSize();
    }

    const hasSavedFilters = loadSavedFilters();

    if (hasSavedFilters) {
        loadOrders().then(restoreScroll);
    } else {
        restoreScroll();
    }

});