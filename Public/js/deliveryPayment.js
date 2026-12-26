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

    const inpostPrice =
        form.querySelector("#inpostPrice");

    const prices = JSON.parse(form.dataset.prices || "{}");

    function formatPrice(amount, signed) {
        return (signed && amount > 0 ? "+" : "") + amount + " " + prices.symbol;
    }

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

    const parcelPointCode =
        form.querySelector("#parcelPointCode");

    const parcelPointName =
        form.querySelector("#parcelPointName");

    const inpostPointError =
        form.querySelector("#inpostPoint_formError");

    function showParcelPoint(code, name) {
        if (!selectedInpostPoint) {
            return;
        }

        if (!code) {
            selectedInpostPoint.textContent = "";
            return;
        }

        const label = selectedInpostPoint.dataset.label || "";
        const details = name && name !== code ? " – " + name : "";

        selectedInpostPoint.textContent = label + ": " + code + details;
    }

    function mapStartOptions() {
        const options = {};
        const cityInput = form.querySelector('[name="city"]');
        const zipInput = form.querySelector('[name="zipCode"]');

        if (parcelPointCode && parcelPointCode.value) {
            options.pointId = parcelPointCode.value;
            return options;
        }

        if (cityInput && cityInput.value.trim()) {
            options.city = cityInput.value.trim();
        }

        if (zipInput && zipInput.value.trim()) {
            options.postcode = zipInput.value.trim();
        }

        return options;
    }

    function updateChooseButton() {
        if (!chooseInpostPoint) {
            return;
        }

        chooseInpostPoint.textContent = parcelPointCode && parcelPointCode.value
            ? chooseInpostPoint.dataset.labelChange
            : chooseInpostPoint.dataset.labelChoose;
    }

    function openInpostMap(attempt) {
        if (!chooseInpostPoint) {
            return;
        }

        if (!window.Furgonetka) {
            if ((attempt || 0) < 20) {
                window.setTimeout(function () {
                    openInpostMap((attempt || 0) + 1);
                }, 250);
            } else {
                window.showMessage("connectionError");
            }

            return;
        }

        new window.Furgonetka.Map(Object.assign({
            apiKey: chooseInpostPoint.dataset.apiKey,
            courierServices: ["inpost"],
            availableServiceTypes: ["parcel_machine"],
            showServiceTypeFilter: false,

            callback: function (params) {
                const point = params && params.point ? params.point : {};
                const code = typeof point.code === "string" ? point.code.trim() : "";
                const name = typeof point.name === "string" ? point.name.trim() : "";

                if (!code) {
                    return;
                }

                parcelPointCode.value = code;
                parcelPointName.value = name;
                showParcelPoint(code, name);
                updateChooseButton();

                if (inpostPointError) {
                    inpostPointError.innerText = "";
                }
            }
        }, mapStartOptions())).show();
    }

    if (chooseInpostPoint) {
        chooseInpostPoint.addEventListener("click", function () {
            openInpostMap();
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

        const inpostRadio =
            inpostOption?.querySelector('input[type="radio"]');

        const pickupRadio =
            pickupOption?.querySelector('input[type="radio"]');

        const cashRadio =
            cashOnDeliveryOption?.querySelector('input[type="radio"]');

        const zone =
            countrySelect.value === "PL" ? "PL" : "abroad";

        const dpdRadio =
            form.querySelector('input[name="deliveryMethod"][value="dpd"]');

        const codFee =
            dpdRadio?.checked && zone === "PL"
                ? prices.cashOnDelivery
                : 0;

        cashOnDeliveryPrice.textContent =
            pickupRadio?.checked ? formatPrice(0) : formatPrice(codFee, true);

        deliveryPrice.textContent =
            formatPrice(prices.delivery.dpd[zone]);

        if (inpostPrice && prices.delivery.inpost.PL !== undefined) {
            inpostPrice.textContent =
                formatPrice(prices.delivery.inpost.PL);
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

            if (parcelPointCode) {
                parcelPointCode.value = "";
                parcelPointName.value = "";
            }

            showParcelPoint("", "");
            updateChooseButton();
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
            country.delivery?.cashOnDelivery === true &&
            !(inpostRadio && inpostRadio.checked);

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

            const bankRadio =
                form.querySelector('input[name="paymentMethod"][value="bank_transfer"]');

            if (bankRadio && !bankRadio.checked) {
                bankRadio.checked = true;
                bankRadio.dispatchEvent(new Event("change", { bubbles: true }));
            }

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

            updateDeliveryAndPayment();

            if (
                this.value === "inpost" &&
                this.checked &&
                !(parcelPointCode && parcelPointCode.value)
            ) {
                openInpostMap();
            }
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
                deliveryMethod: "Wybierz sposób dostawy.",
                parcelPoint: "Wybierz paczkomat na mapie."
            },

            en: {
                paymentMethod: "Please select a payment method.",
                deliveryMethod: "Please select a delivery method.",
                parcelPoint: "Please choose a parcel locker on the map."
            }
        };

        const addressIsValid = validateAddressForm(form);

        if (!addressIsValid) {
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

        if (
            deliveryMethod &&
            deliveryMethod.value === "inpost" &&
            parcelPointCode &&
            !parcelPointCode.value
        ) {

            if (inpostPointError) {
                inpostPointError.innerText =
                    messages[language].parcelPoint;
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

        if (errors && addressIsValid) {
            scrollToError([deliveryError, inpostPointError, paymentError].find(element => element?.innerText));
        }

    });
});