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
});