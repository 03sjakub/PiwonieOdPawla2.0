document.addEventListener("DOMContentLoaded", function () {
    if (window.wrongPassword) {
        const passwordError = document.getElementById("passwordError");
        const inputElement = document.getElementById("password");

        if (passwordError) {
            passwordError.textContent = language === "pl"
                ? "Hasło niepoprawne."
                : "Wrong password.";

            passwordError.style.display = "block";
        }

        if (inputElement) {
            inputElement.classList.add("error-field");
        }
    }

    function setupPasswordToggle(buttonId, inputId) {

        const button = document.getElementById(buttonId);
        const passwordInput = document.getElementById(inputId);

        if (!button || !passwordInput) {
            return;
        }

        const icon = button.querySelector("i");

        function showPassword(event) {
            event.preventDefault();

            passwordInput.type = "text";

            if (icon) {
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            }
        }

        function hidePassword(event) {
            event.preventDefault();

            passwordInput.type = "password";

            if (icon) {
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            }
        }

        button.addEventListener("mousedown", showPassword);
        button.addEventListener("mouseup", hidePassword);
        button.addEventListener("mouseleave", hidePassword);

        button.addEventListener("touchstart", showPassword, {
            passive: false
        });

        button.addEventListener("touchend", hidePassword, {
            passive: false
        });

        button.addEventListener("touchcancel", hidePassword, {
            passive: false
        });
    }

    setupPasswordToggle(
        "togglePassword",
        "password"
    );

    setupPasswordToggle(
        "togglePassword1",
        "newpassword"
    );

    const form = document.getElementById("edit-password-Form");

    if (!form) {
        return;
    }


    form.addEventListener("submit", function (event) {

        let errors = false;


        const errorMessages = {
            pl: {
                newpassword:
                    "Hasło musi zawierać dużą literę i mieć co najmniej 8 znaków!",

                confirmpassword:
                    "Hasła się różnią!"
            },

            en: {
                newpassword:
                    "The password must contain an uppercase letter and be at least 8 characters long!",

                confirmpassword:
                    "The passwords do not match!"
            }
        };

        function showError(id, message) {

            const errorElement = document.getElementById(id);

            if (errorElement) {
                errorElement.innerText = message;
            }

            errors = true;

            const inputElement = document.getElementById(
                id.replace("Error", "")
            );

            if (inputElement) {
                inputElement.classList.add("error-field");
            }
        }

        function clearErrors() {

            document
                .querySelectorAll("#edit-password-Form .error")
                .forEach(function (field) {
                    field.innerText = "";
                });

            document
                .querySelectorAll("#edit-password-Form input")
                .forEach(function (input) {
                    input.classList.remove("error-field");
                });

            errors = false;
        }


        clearErrors();

        const newpassword =
            document.getElementById("newpassword").value;

        const confirmpassword =
            document.getElementById("confirmpassword").value;

        const newpasswordRegex = validationRule('password');


        if (!newpasswordRegex.test(newpassword)) {

            showError(
                "newpasswordError",
                errorMessages[language].newpassword
            );
        }

        if (newpassword !== confirmpassword) {

            showError(
                "confirmpasswordError",
                errorMessages[language].confirmpassword
            );
        }

        if (errors) {
            event.preventDefault();
        }
    });

});

function goBack() {
    let previous = null;

    try {
        previous = document.referrer ? new URL(document.referrer) : null;
    } catch (error) {
        previous = null;
    }

    if (previous && previous.origin === window.location.origin) {
        window.location.href = previous.href;
    } else {
        window.location.href = (window.BASE_URL || '') + '/';
    }
}