document.addEventListener("DOMContentLoaded", function() {
    if (window.wrongLogin) {
        const passwordError = document.getElementById('passwordError');

        if (passwordError) {
            passwordError.textContent = language === 'pl'
                ? 'Nieprawidłowy login lub hasło.'
                : 'Incorrect login or password.';

            passwordError.style.display = 'block';
        }

        ['login', 'password'].forEach(id => {
            const inputElement = document.getElementById(id);
            if (inputElement) {
                inputElement.classList.add('error-field');
            }
        });
    }

    document.addEventListener("keydown", function(e) {
        if (e.key === "Escape") {
            const modal = document.getElementById("forgotModal");
            if (modal) modal.style.display = "none";
        }
    });

    window.onclick = function(event) {
        const modal = document.getElementById("forgotModal");
        if (event.target === modal) {
            modal.style.display = "none";
        }
    }

    document.querySelectorAll("#login-form .togglePassword").forEach(button => {
        const input = document.getElementById(button.dataset.target);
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