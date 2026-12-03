document.getElementById("forgot-password-Form").addEventListener("submit", function(event) {

    let errors = false;

    const errorMessages = {
        pl: {
            newpassword: "Hasło musi zawierać dużą literę i mieć co najmniej 8 znaków!",
            confirmpassword: "Hasła nie pasują do siebie!",
        },
        en: {
            newpassword: "Password must contain at least one uppercase letter and be at least 8 characters long!",
            confirmpassword: "Passwords do not match!",
        }
    };    

    function showError(id, message) {
        document.getElementById(id).innerText = message;
        errors = true;

        const inputElement = document.getElementById(id.replace('Error', ''));
        if (inputElement) {
            inputElement.classList.add('error-field');
        }
    }

    function clearErrors() {
        document.querySelectorAll(".error").forEach(field => field.innerText = "");
        document.querySelectorAll("input, select").forEach(input => input.classList.remove('error-field'));
        errors = false;
    }

    clearErrors();

    var newpassword = document.getElementById("newpassword").value;
    var confirmpassword = document.getElementById("confirmpassword").value;

    let newpasswordRegex = /^(?=.*[A-Z]).{8,}$/;

    if (!newpasswordRegex.test(newpassword)) showError("newpasswordError", errorMessages[language].newpassword);
    if (newpassword !== confirmpassword) showError ("confirmpasswordError", errorMessages[language].confirmpassword);

    if (!errors) {
        console.log("Brak błędów, wysyłam formularz!");
        event.target.submit();
    } else {
        event.preventDefault();
    }
});
