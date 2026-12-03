document.addEventListener("DOMContentLoaded", async function () {
    const form = document.querySelector("#new-dane-Form");

    if (!form) {
        return;
    }

    try {

        await loadCountries();

        populateCountries(form);
        populateCountryCodes(form);

    } catch (error) {

        console.error(error);
        return;
    }


    const countrySelect =
        form.querySelector('[name="country"]');


    if (countrySelect) {

        countrySelect.addEventListener("change", function () {

            updateCountryCode(form);

        });
    }


    form.addEventListener("submit", function (event) {

        if (!validateAddressForm(form)) {
            event.preventDefault();
        }

    });

});