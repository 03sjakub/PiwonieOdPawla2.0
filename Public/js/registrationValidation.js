let countries = {};

async function loadCountries() {
    const response = await fetch(url("Public/data/countries.json"));

    if (!response.ok) {
        throw new Error("Nie udało się pobrać danych krajów.");
    }

    countries = await response.json();
}

function populateCountries(form) {
    const select = form.querySelector('[name="country"]');

    if (!select) {
        return;
    }

    const selectedCountry = select.dataset.selected || "PL";

    select.innerHTML = "";

    for (const [iso, country] of Object.entries(countries)) {
        const option = document.createElement("option");

        option.value = iso;
        option.textContent = country.name[language];

        if (iso === selectedCountry) {
            option.selected = true;
        }

        select.appendChild(option);
    }
}

function populateCountryCodes(form) {
    const select = form.querySelector('[name="countryCode"]');

    if (!select) {
        return;
    }

    const selectedCode = select.dataset.selected || "+48";

    select.innerHTML = "";

    for (const [iso, country] of Object.entries(countries)) {
        const option = document.createElement("option");

        option.value = country.dialCode;
        option.textContent = `${country.dialCode} (${iso})`;

        if (country.dialCode === selectedCode) {
            option.selected = true;
        }

        select.appendChild(option);
    }
}

function updateCountryCode(form) {
    const countrySelect = form.querySelector('[name="country"]');
    const countryCodeSelect = form.querySelector('[name="countryCode"]');

    if (!countrySelect || !countryCodeSelect) {
        return;
    }

    const country = countries[countrySelect.value];

    if (!country) {
        return;
    }

    countryCodeSelect.value = country.dialCode;
}

function getCountryByDialCode(dialCode) {
    for (const [iso, country] of Object.entries(countries)) {
        if (country.dialCode === dialCode) {
            return iso;
        }
    }

    return null;
}

function hasDialCode(phone, countryCode, parsedPhone) {
    if (/^(\+|00)/.test(phone)) {
        return true;
    }

    const digits = phone.replace(/\D/g, "");

    return Boolean(parsedPhone) &&
        digits === countryCode.replace(/\D/g, "") + parsedPhone.nationalNumber;
}

function showError(form, field, message) {
    const errorElement = form.querySelector(`[id="${field}Error"]`);

    if (errorElement) {
        errorElement.innerText = message;
        errorElement.style.display = "block";
    }

    const inputElement = form.querySelector(`[name="${field}"]`);

    if (inputElement) {
        inputElement.classList.add("error-field");
    }
}

function scrollToError(element) {
    if (!element) {
        return;
    }

    element.scrollIntoView({ block: "center" });
    element.focus({ preventScroll: true });
}

function clearErrors(form) {
    form.querySelectorAll(".error").forEach(field => {
        field.innerText = "";
        field.style.display = "";
    });

    form.querySelectorAll("input, select").forEach(input => {
        input.classList.remove("error-field");
    });
}

function validateAddressForm(form) {
    let errors = false;

    const errorMessages = {
        pl: {
            name: "Imię musi mieć 2-50 znaków, bez cyfr.",
            surname: "Nazwisko musi mieć 2-50 znaków, bez cyfr.",
            login: "Login: 4-24 znaki, tylko litery bez polskich znaków, cyfry, _ i -.",
            password: "Hasło musi zawierać dużą literę i mieć co najmniej 8 znaków!",
            confirmPassword: "Hasła się różnią!",
            email: "Podaj poprawny email (najwyżej 100 znaków).",
            city: "Miasto musi zaczynać się literą i mieć 2-100 znaków.",
            street: "Ulica musi mieć 2-100 znaków i nie może zawierać znaków specjalnych.",
            houseNumber: "Niepoprawny format.",
            apartmentNumber: "Niepoprawny format.",
            zip: "Niepoprawny format kodu pocztowego.",
            phone: "Niepoprawny numer telefonu.",
            phonePrefix: "Wpisz numer bez kierunkowego (np. bez +48). Kierunkowy wybierz z listy.",
            invalidCountry: "Wybierz poprawny kraj."
        },

        en: {
            name: "The name must be 2-50 characters long, without numbers.",
            surname: "The surname must be 2-50 characters long, without numbers.",
            login: "Login: 4-24 characters, only a-z letters, digits, _ and -.",
            password: "The password must contain an uppercase letter and be at least 8 characters long!",
            confirmPassword: "The passwords do not match.",
            email: "Please enter a valid email.",
            city: "Invalid format.",
            street: "Invalid format.",
            houseNumber: "Invalid format.",
            apartmentNumber: "Invalid format.",
            zip: "Invalid postal code format.",
            phone: "Invalid phone number.",
            phonePrefix: "Enter the number without the country code (e.g. without +48). Choose the code from the list.",
            invalidCountry: "Please select a valid country."
        }
    };

    const messages = errorMessages[language];

    clearErrors(form);

    const name = form.querySelector('[name="name"]').value.trim();
    const surname = form.querySelector('[name="surname"]').value.trim();

    const loginElement = form.querySelector('[name="login"]');
    const login = loginElement ? loginElement.value.trim() : "";

    const passwordElement = form.querySelector('[name="password"]');
    const confirmPasswordElement = form.querySelector('[name="confirmPassword"]');

    const password = passwordElement ? passwordElement.value : "";
    const confirmPassword = confirmPasswordElement ? confirmPasswordElement.value : "";

    const email = form.querySelector('[name="email"]').value.trim();
    const zipCode = form.querySelector('[name="zipCode"]').value.trim();
    const phone = form.querySelector('[name="phoneNumber"]').value.trim();
    const countryCode = form.querySelector('[name="countryCode"]').value;
    const country = form.querySelector('[name="country"]').value;
    const city = form.querySelector('[name="city"]').value.trim();
    const street = form.querySelector('[name="street"]').value.trim();
    const houseNumber = form.querySelector('[name="houseNumber"]').value.trim();
    const apartmentNumber = form.querySelector('[name="apartmentNumber"]').value.trim();

    const firstNameRegex = validationRule('name');

    const lastNameRegex = validationRule('surname');

    const nameRegex = validationRule('place');
    const streetRegex = validationRule('street');

    const loginRegex = validationRule('login');

    const passwordRegex = validationRule('password');

    const houseRegex = validationRule('houseNumber');

    const apartmentNumberRegex = validationRule('houseNumber');

    if (!firstNameRegex.test(name)) {
        showError(form, "name", messages.name);
        errors = true;
    }

    if (!lastNameRegex.test(surname)) {
        showError(form, "surname", messages.surname);
        errors = true;
    }

    if (loginElement && !loginRegex.test(login)) {
        showError(form, "login", messages.login);
        errors = true;
    }

    if (passwordElement && !passwordRegex.test(password)) {
        showError(form, "password", messages.password);
        errors = true;
    }

    if (
        confirmPasswordElement &&
        passwordElement &&
        password !== confirmPassword
    ) {
        showError(form, "confirmPassword", messages.confirmPassword);
        errors = true;
    }

    if (!nameRegex.test(city)) {
        showError(form, "city", messages.city);
        errors = true;
    }

    if (
        street !== "" &&
        !streetRegex.test(street)
    ) {
        showError(form, "street", messages.street);
        errors = true;
    }

    if (!houseRegex.test(houseNumber)) {
        showError(form, "houseNumber", messages.houseNumber);
        errors = true;
    }

    if (
        apartmentNumber !== "" &&
        !apartmentNumberRegex.test(apartmentNumber)
    ) {
        showError(form, "apartmentNumber", messages.apartmentNumber);
        errors = true;
    }

    if (!/^\S+@\S+\.\S+$/.test(email) || /^\.|\.\.|\.@/.test(email) || email.length > 100) {
        showError(form, "email", messages.email);
        errors = true;
    }

    const countryData = countries[country];

    if (!countryData) {
        showError(form, "country", messages.invalidCountry);
        errors = true;
    } else {
        const zipRegex = new RegExp(countryData.postalCode.regex);

        if (!zipRegex.test(zipCode)) {
            showError(
                form,
                "zipCode",
                `${messages.zip} ${countryData.postalCode.format}`
            );

            errors = true;
        }
    }

    const phoneCountry = getCountryByDialCode(countryCode);

    if (!phoneCountry) {
        showError(form, "phoneNumber", messages.phone);
        errors = true;
    } else if (
        typeof libphonenumber === "undefined" ||
        typeof libphonenumber.parsePhoneNumberFromString !== "function"
    ) {
        showError(form, "phoneNumber", messages.phone);
        errors = true;
    } else {
        const parsedPhone =
            libphonenumber.parsePhoneNumberFromString(
                phone,
                phoneCountry
            );

        if (hasDialCode(phone, countryCode, parsedPhone)) {
            showError(form, "phoneNumber", messages.phonePrefix);
            errors = true;
        } else if (
            !validationRule('phoneNumber').test(phone) ||
            !parsedPhone ||
            !parsedPhone.isValid()
        ) {
            showError(form, "phoneNumber", messages.phone);
            errors = true;
        }
    }

    if (errors) {
        scrollToError(form.querySelector(".error-field"));
    }

    return !errors;
}

document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("registration-form");

    if (!form) {
        return;
    }

    form.addEventListener("submit", function (event) {
        if (!validateAddressForm(form)) {
            event.preventDefault();
        }
    });
});