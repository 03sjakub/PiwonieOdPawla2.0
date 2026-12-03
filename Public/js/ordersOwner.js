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

        fetch(filterForm.action || window.location.href, {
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

            statusPayment: filterForm.querySelector(
                '[name="statusPayment"]'
            )?.value || "",

            orderYear: filterForm.querySelector(
                '[name="orderYear"]'
            )?.value || "26",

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

            if (statusPayment) {
                statusPayment.value =
                    filters.statusPayment ?? "";
            }

            if (orderYear) {
                orderYear.value =
                    filters.orderYear || "26";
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

            if (statusPayment) {
                statusPayment.value = "";
            }

            if (orderYear) {
                orderYear.value = "26";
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
    const hasSavedFilters = loadSavedFilters();

    if (hasSavedFilters) {
        loadOrders();
    }

});