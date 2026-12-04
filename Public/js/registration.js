document.addEventListener("DOMContentLoaded", async function () {

    const form = document.getElementById("registration-form");

    if (!form) {
        return;
    }

    try {
        await loadCountries();

        populateCountries(form);
        populateCountryCodes(form);

        const countrySelect = form.querySelector('[name="country"]');

        if (countrySelect) {
            countrySelect.addEventListener("change", function () {
                updateCountryCode(form);
            });
        }

    } catch (error) {
        console.error(error);
    }

    if (window.loginExists) {

        const loginError = form.querySelector("#loginError");

        if (loginError) {
            loginError.textContent =
                language === "pl"
                    ? "Użytkownik o podanym loginie już istnieje."
                    : "User with this login already exists.";

            loginError.style.display = "block";
        }

        const input = form.querySelector('[name="login"]');

        if (input) {
            input.classList.add("error-field");
        }
    }

    if (window.emailExists) {

        const emailError = form.querySelector("#emailError");

        if (emailError) {
            emailError.textContent =
                language === "pl"
                    ? "Użytkownik o podanym emailu już istnieje."
                    : "User with this email already exists.";

            emailError.style.display = "block";
        }

        const input = form.querySelector('[name="email"]');

        if (input) {
            input.classList.add("error-field");
        }
    }

    form.querySelectorAll(".togglePassword").forEach(button => {

        const input = form.querySelector(
            `#${button.dataset.target}`
        );

        const icon = button.querySelector("i");

        if (!input || !icon) {
            return;
        }

        const showPassword = () => {
            input.type = "text";
            icon.classList.remove("fa-eye");
            icon.classList.add("fa-eye-slash");
        };

        const hidePassword = () => {
            input.type = "password";
            icon.classList.remove("fa-eye-slash");
            icon.classList.add("fa-eye");
        };

        button.addEventListener("mousedown", showPassword);
        button.addEventListener("mouseup", hidePassword);
        button.addEventListener("mouseleave", hidePassword);

        button.addEventListener("touchstart", showPassword);
        button.addEventListener("touchend", hidePassword);
        button.addEventListener("touchcancel", hidePassword);
    });

    form.addEventListener("submit", function (event) {

        let errors = false;

        const login = form
            .querySelector('[name="login"]')
            .value
            .trim();

        const password = form
            .querySelector('[name="password"]')
            .value;

        const confirmPassword = form
            .querySelector('[name="confirmPassword"]')
            .value;


        const messages = {
            pl: {
                login: "Login musi mieć co najmniej 4 znaki bez polskich znaków.",
                password: "Hasło musi zawierać dużą literę i mieć co najmniej 8 znaków!",
                confirmPassword: "Hasła się różnią!"
            },

            en: {
                login: "Login has to be at least 4 characters long.",
                password: "Password must contain at least one uppercase letter and be at least 8 characters long.",
                confirmPassword: "The passwords do not match."
            }
        };

        const loginRegex =
            /^[0-9A-Za-z_-]{4,24}$/;

        const passwordRegex =
            /^(?=.*\p{Lu}).{8,}$/u;


        function showRegistrationError(field, message) {

            const errorElement =
                form.querySelector(`#${field}Error`);

            if (errorElement) {
                errorElement.innerText = message;
            }

            const input =
                form.querySelector(`[name="${field}"]`);

            if (input) {
                input.classList.add("error-field");
            }

            errors = true;
        }

        if (!loginRegex.test(login)) {

            showRegistrationError(
                "login",
                messages[language].login
            );
        }

        if (!passwordRegex.test(password)) {

            showRegistrationError(
                "password",
                messages[language].password
            );
        }

        if (password !== confirmPassword) {

            showRegistrationError(
                "confirmPassword",
                messages[language].confirmPassword
            );
        }

        if (!validateAddressForm(form)) {
            errors = true;
        }


        if (errors) {
            event.preventDefault();
            return;
        }

        HTMLFormElement.prototype.submit.call(form);
    });
});