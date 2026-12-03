document.addEventListener("DOMContentLoaded", function() {
    if (window.wrongLoginUsername) {
        const loginError = document.getElementById('loginError');
        if (language == 'pl') {
            loginError.textContent = 'Użytkownik o podanym loginie nie istnieje.';
        } else {
            loginError.textContent = 'The user with the provided login does not exist.';
        }

        loginError.style.display = 'block';

        const inputElement = document.getElementById('login');
        if (inputElement) {
            inputElement.classList.add('error-field');
        }
    }

    if (window.wrongLoginPassword) {
        const passwordError = document.getElementById('passwordError');
        if (language == 'pl') {
            passwordError.textContent = 'Podane hasło jest nieprawidłowe.';
        } else {
            passwordError.textContent = 'The entered password is incorrect.';
        }

        passwordError.style.display = 'block';

        const inputElement = document.getElementById('password');
        if (inputElement) {
            inputElement.classList.add('error-field');
        }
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
