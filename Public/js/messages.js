window.messages = {
    aktualizacjadanychT: {
        pl: 'Dane zaktualizowane pomyślnie!',
        en: 'Data updated successfully!'
    },
    aktualizacjadanychF: {
        pl: 'Błędne dane.',
        en: 'Incorrect data.'
    },
    productDeleted: {
        pl: 'Produkt usunięty',
        en: 'Product deleted'
    },
    bladzapytania: {
        pl: 'Błęd wykonania zapytania.',
        en: 'Query execution error.'
    },
    passwordconfirm: {
        pl: 'Hasło zostało zmienione!',
        en: 'Password has been changed!'
    },
    diffrentpassword: {
        pl: 'Hasła nie są zgodne.',
        en: 'Passwords do not match.'
    },
    weakPassword: {
        pl: 'Hasło musi mieć co najmniej 8 znaków i jedną wielką literę.',
        en: 'The password must be at least 8 characters long and contain one uppercase letter.'
    },
    wrongLink: {
        pl: 'Nieprawidłowy lub wygasły link.',
        en: 'Invalid or expired link.'
    },
    emptytoken: {
        pl: 'Brak tokena.',
        en: 'Missing token.'
    },
    createAccountT: {
        pl: 'Konto utworzone. Zalogowano automatycznie.',
        en: 'Account created. You were logged in automatically.'
    },
    sendMail: {
        pl: 'Link został wysłany na podany adres email jeśli istnieje.',
        en: 'The link has been sent to the provided email address if exist.'
    },
    emptyCart: {
        pl: 'Twój koszyk jest pusty.',
        en: 'Your cart is empty.'
    },
    googleAccount: {
        pl: 'Mail został wysłany, jeżeli konto istnieje. Sprawdź swoją skrzynkę e-mail.',
        en: 'An email has been sent if the account exists. Please check your inbox.'
    },
	noOrdersToPrint: {
        pl: 'Nie ma nowych zamówień do wydrukowania.',
        en: 'There are no new orders to print.'
    }
};
document.addEventListener("DOMContentLoaded", function() {
    if (window.deleteError) {
        Toastify({
            text: window.errorMessage,
            duration: 4000,
            gravity: "top",
            position: "right",
            backgroundColor: "#ff4d4f",
        }).showToast();
    }

    Object.keys(window.messages).forEach(key => {
        if (window[key]) {
            const message = window.messages[key][language] || window.messages[key].pl;

            const successKeys = ['aktualizacjadanychT', 'passwordconfirm', 'createAccountT', 'sendMail', 'productDeleted', "googleAccount", "noOrdersToPrint"];
            const isSuccess = successKeys.includes(key);
            const bgColor = isSuccess
                ? 'linear-gradient(to right,rgb(4, 122, 0), rgb(25, 202, 19))'
                : 'linear-gradient(to right,rgb(100, 0, 8), rgb(175, 0, 15))';

            Toastify({
                text: message,
                duration: 5000,
                close: true,
                gravity: "top",
                position: "right",
                style: {
                    background: bgColor
                }
            }).showToast();
        }
    });
});