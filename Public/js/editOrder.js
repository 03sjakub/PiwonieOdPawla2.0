const select = document.querySelector("select[name=\'new_product_id\']");
    const qtyInput = document.getElementById("new_product_quantity");

    select.addEventListener("change", function() {
        const selected = select.options[select.selectedIndex];
        const maxQty = parseInt(selected.getAttribute("data-available"), 10);

        if (maxQty) {
            qtyInput.max = maxQty;
            qtyInput.placeholder = "Max: " + maxQty;

            qtyInput.value = "";
        } else {
            qtyInput.removeAttribute("max");
            qtyInput.placeholder = "";
        }
    });

    qtyInput.addEventListener("input", function() {
        const max = parseInt(qtyInput.max, 10);
        const val = parseInt(qtyInput.value, 10);

        if (!isNaN(val) && val > max) {
            showToast((language === "pl" ? "Dostępna maksymalna ilość to " : "The maximum available quantity is ") + max + "!");
            qtyInput.value = max;
        }
    });

document.querySelectorAll(".existing-qty").forEach(function(input) {
        input.addEventListener("input", function() {
            const max = parseInt(input.getAttribute("max"), 10);
            const val = parseInt(input.value, 10);

            if (!isNaN(val) && val > max) {
                showToast((language === "pl" ? "Dostępna maksymalna ilość dla tego produktu to " : "The maximum available quantity for this product is ") + max + "!");
                input.value = max;
            }
        });
    });

