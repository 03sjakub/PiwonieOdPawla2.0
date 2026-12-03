document.addEventListener("DOMContentLoaded", async function () {

    const form = document.querySelector(
        'form input[name="dop_form"]'
    )?.closest("form");

    if (!form) {
        return;
    }

    const countrySelect =
        form.querySelector('[name="country"]');

    const deliveryPrice =
        form.querySelector("#deliveryPrice");

    const inpostOption =
        form.querySelector("#inpostOption");

    const inpostPointContainer =
        form.querySelector("#inpostPointContainer");

    const selectedInpostPoint =
        form.querySelector("#selectedInpostPoint");

    const pickupOption =
        form.querySelector("#pickupOption");

    const cashOnDeliveryOption =
        form.querySelector("#cashOnDeliveryOption");

    const cashOnDeliveryPrice =
        form.querySelector("#cashOnDeliveryPrice");

    const chooseInpostPoint =
        form.querySelector("#chooseInpostPoint");

    if (chooseInpostPoint) {
        chooseInpostPoint.addEventListener("click", function () {
            if (!window.Furgonetka) {
                console.error("Furgonetka nie jest jeszcze załadowana.");
                return;
            }

            const map = new window.Furgonetka.Map({
                apiKey: chooseInpostPoint.dataset.apiKey,
                courierServices: ["inpost"],

                callback: function (params) {
                    console.log("WYBRANY PUNKT:", params.point);
                }
            });

            map.show();
        });
    }

    try {

        await loadCountries();

        populateCountries(form);
        populateCountryCodes(form);

    } catch (error) {

        console.error(error);
        return;
    }

    function updateDeliveryAndPayment() {
        const country = countries[countrySelect.value];

        if (!country) {
            return;
        }

        const currency = document.body.dataset.currency;

        const inpostRadio =
            inpostOption?.querySelector('input[type="radio"]');

        const pickupRadio =
            pickupOption?.querySelector('input[type="radio"]');

        const cashRadio =
            cashOnDeliveryOption?.querySelector('input[type="radio"]');

        if (pickupRadio?.checked) {
            cashOnDeliveryPrice.textContent =
                currency === "PLN"
                    ? "0 zł"
                    : "0 €";
        } else {
            cashOnDeliveryPrice.textContent =
                currency === "PLN"
                    ? "+8 zł"
                    : "+2 €";
        }

        if (currency === "PLN") {

            deliveryPrice.textContent =
                countrySelect.value === "PL"
                    ? "22 zł"
                    : "85 zł";

        } else {

            deliveryPrice.textContent = "20 €";
        }

        const inpostAvailable =
            country.delivery?.inpost === true;

        if (inpostAvailable) {

            inpostOption.style.display = "";

        } else {

            inpostOption.style.display = "none";

            inpostPointContainer.style.display = "none";

            if (inpostRadio) {
                inpostRadio.checked = false;
            }

            if (selectedInpostPoint) {
                selectedInpostPoint.textContent = "";
            }
        }

        const pickupAvailable =
            country.delivery?.pickup === true;

        if (pickupAvailable) {

            pickupOption.style.display = "";

        } else {

            pickupOption.style.display = "none";

            if (pickupRadio) {
                pickupRadio.checked = false;
            }
        }

        const cashOnDeliveryAvailable =
            country.delivery?.cashOnDelivery === true;

        if (cashOnDeliveryAvailable) {

            cashOnDeliveryOption.style.display = "";

        } else {

            cashOnDeliveryOption.style.display = "none";

            if (cashRadio) {
                cashRadio.checked = false;
            }
        }


        if (
            inpostAvailable &&
            inpostRadio &&
            inpostRadio.checked
        ) {

            inpostPointContainer.style.display = "block";

        } else {

            inpostPointContainer.style.display = "none";
        }
    }

    const deliveryRadios =
        form.querySelectorAll(
            'input[name="deliveryMethod"]'
        );

    deliveryRadios.forEach(radio => {

        radio.addEventListener("change", function () {

            if (
                this.value === "inpost" &&
                countries[countrySelect.value]?.delivery?.inpost === true
            ) {

                inpostPointContainer.style.display = "block";

            } else {

                inpostPointContainer.style.display = "none";
            }

            updateDeliveryAndPayment();
        });
    });

    if (countrySelect) {

        countrySelect.addEventListener("change", function () {
            updateCountryCode(form);
            updateDeliveryAndPayment();
        });
    }

    updateDeliveryAndPayment();

    const bankAccountInfo =
        form.querySelector("#bankAccountInfo");

    const bankAccountNumber =
        form.querySelector("#bankAccountNumber");

    const paymentRadios =
        form.querySelectorAll('input[name="paymentMethod"]');

    function updateBankAccountInfo() {
        if (!bankAccountInfo) {
            return;
        }

        const selected =
            form.querySelector('input[name="paymentMethod"]:checked');

        if (selected?.value !== "bank_transfer") {
            bankAccountInfo.hidden = true;
            return;
        }

        const currency = document.body.dataset.currency;

        bankAccountNumber.textContent =
            currency === "EUR"
                ? bankAccountInfo.dataset.accountEur
                : bankAccountInfo.dataset.accountPln;

        bankAccountInfo.hidden = false;
    }

    paymentRadios.forEach(radio => {
        radio.addEventListener("change", updateBankAccountInfo);
    });

    updateBankAccountInfo();

    form.addEventListener("submit", function (event) {
        let errors = false;

        const messages = {

            pl: {
                paymentMethod: "Wybierz metodę płatności.",
                deliveryMethod: "Wybierz sposób dostawy."
            },

            en: {
                paymentMethod: "Please select a payment method.",
                deliveryMethod: "Please select a delivery method."
            }
        };

        if (!validateAddressForm(form)) {
            errors = true;
        }

        const deliveryMethod =
            form.querySelector(
                'input[name="deliveryMethod"]:checked'
            );

        const deliveryError =
            form.querySelector("#delivery_formError");

        if (!deliveryMethod) {

            if (deliveryError) {
                deliveryError.innerText =
                    messages[language].deliveryMethod;
            }

            errors = true;
        }

        const paymentMethod =
            form.querySelector(
                'input[name="paymentMethod"]:checked'
            );

        const paymentError =
            form.querySelector("#payment_formError");

        if (!paymentMethod) {

            if (paymentError) {
                paymentError.innerText =
                    messages[language].paymentMethod;
            }

            errors = true;
        }

        if (errors) {
            event.preventDefault();
        }

    });
});