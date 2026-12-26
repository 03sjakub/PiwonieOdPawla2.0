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
    emailChanged: {
        pl: 'Adres e-mail został zmieniony!',
        en: 'Email address has been changed!'
    },
    emailConfirmSent: {
        pl: 'Wysłaliśmy link na nowy adres. Adres zmieni się po jego kliknięciu (link ważny 1 godzinę).',
        en: 'We sent a link to the new address. The address changes once you click it (valid for 1 hour).'
    },
    tooManyEmailChanges: {
        pl: 'Zbyt wiele próśb o zmianę adresu. Spróbuj ponownie za godzinę.',
        en: 'Too many email change requests. Please try again in an hour.'
    },
    sameEmail: {
        pl: 'To jest Twój obecny adres e-mail.',
        en: 'This is already your email address.'
    },
    tooManyPasswordAttempts: {
        pl: 'Zbyt wiele błędnych haseł. Spróbuj ponownie za 15 minut.',
        en: 'Too many wrong passwords. Please try again in 15 minutes.'
    },
    sessionExpired: {
        pl: 'Twoja sesja wygasła (np. po godzinie bezczynności). Zaloguj się ponownie.',
        en: 'Your session has expired (e.g. after an hour of inactivity). Please sign in again.'
    },
    emailChangeCancelled: {
        pl: 'Zmiana adresu e-mail została anulowana. Sprawdź skrzynkę – wysłaliśmy link do ustawienia nowego hasła.',
        en: 'The email address change has been cancelled. Check your inbox for a link to set a new password.'
    },
    googleExpired: {
        pl: 'Rejestracja przez Google wygasła. Zaloguj się przez Google jeszcze raz.',
        en: 'Google sign-up has expired. Please sign in with Google again.'
    },
    googleLinked: {
        pl: 'Logowanie przez Google zostało połączone z istniejącym kontem na ten adres e-mail. Sprawdź swoje dane (imię, adres, telefon) w zakładce Konto.',
        en: 'Google sign-in has been linked to the existing account for this email address. Please check your details (name, address, phone) in the Account tab.'
    },
    emailTaken: {
        pl: 'Ten adres e-mail jest już używany.',
        en: 'This email address is already in use.'
    },
    invalidEmail: {
        pl: 'Nieprawidłowy adres e-mail.',
        en: 'Invalid email address.'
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
        pl: 'Jeśli konto z tym adresem e-mail istnieje, wysłaliśmy na nie wiadomość.',
        en: 'If an account with this email address exists, we have sent it a message.'
    },
    accountBlocked: {
        pl: 'Logowanie na to konto jest tymczasowo zablokowane z powodu wielu nieudanych prób. Jeśli podane hasło jest poprawne, wysłaliśmy na adres e-mail konta link, który pozwoli zalogować się od razu.',
        en: 'Logging in to this account is temporarily blocked because of many failed attempts. If the password you entered is correct, we have sent a link to the account email address that lets you log in right away.'
    },
    tooManyAttempts: {
        pl: 'Zbyt wiele nieudanych prób logowania. Spróbuj ponownie za 15 minut.',
        en: 'Too many failed login attempts. Please try again in 15 minutes.'
    },
    csrfExpired: {
        pl: 'Strona była otwarta zbyt długo. Spróbuj ponownie.',
        en: 'The page was open for too long. Please try again.'
    },
    tooManyRegistrations: {
        pl: 'Założono zbyt wiele kont w krótkim czasie. Spróbuj ponownie za godzinę.',
        en: 'Too many accounts have been created in a short time. Please try again in an hour.'
    },
    orderLimit: {
        pl: 'Złożono zbyt wiele zamówień w krótkim czasie. Spróbuj ponownie później lub skontaktuj się z nami.',
        en: 'Too many orders have been placed in a short time. Please try again later or contact us.'
    },
    totalChanged: {
        pl: 'Kwota zamówienia się zmieniła. Sprawdź podsumowanie i zatwierdź je jeszcze raz.',
        en: 'The order total has changed. Please check the summary and confirm it again.'
    },
    connectionError: {
        pl: 'Nie udało się połączyć ze sklepem. Sprawdź internet i spróbuj ponownie.',
        en: 'Could not connect to the shop. Check your internet connection and try again.'
    },
    mailFailed: {
        pl: 'Nie udało się wysłać wiadomości. Spróbuj ponownie za chwilę.',
        en: 'The message could not be sent. Please try again in a moment.'
    },
    orderFailed: {
        pl: 'Nie udało się złożyć zamówienia. Spróbuj ponownie, a jeśli problem się powtórzy, skontaktuj się z nami.',
        en: 'Your order could not be placed. Please try again, and if the problem persists, contact us.'
    },
    emptyCart: {
        pl: 'Twój koszyk jest pusty.',
        en: 'Your cart is empty.'
    },
    customerUpdated: {
        pl: 'Dane zostały zaktualizowane.',
        en: 'The data has been updated.'
    },
    noOrdersToPrint: {
        pl: 'Nie ma nowych zamówień do wydrukowania.',
        en: 'There are no new orders to print.'
    }
};

const recentToasts = {};

window.showToast = function (text, type = 'error') {
    const now = Date.now();

    if (recentToasts[text] && now - recentToasts[text] < 4000) {
        return;
    }

    recentToasts[text] = now;

    const background = type === 'success'
        ? 'linear-gradient(to right,rgb(4, 122, 0), rgb(25, 202, 19))'
        : 'linear-gradient(to right,rgb(100, 0, 8), rgb(175, 0, 15))';

    Toastify({
        escapeMarkup: true,
        text: text,
        duration: 4000,
        close: true,
        gravity: "top",
        position: "right",
        style: { background: background }
    }).showToast();
};
window.showMessage = function (key) {
    window.showToast(window.messages[key][language] || window.messages[key].pl);
};

document.addEventListener("DOMContentLoaded", function() {
    if (window.deleteError) {
        Toastify({
            escapeMarkup: true,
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

            const successKeys = ['emailChangeCancelled', 'googleLinked', 'aktualizacjadanychT', 'passwordconfirm', 'emailChanged', 'emailConfirmSent',
                'createAccountT', 'sendMail', 'productDeleted', "noOrdersToPrint", 'customerUpdated'];
            const isSuccess = successKeys.includes(key);
            const bgColor = isSuccess
                ? 'linear-gradient(to right,rgb(4, 122, 0), rgb(25, 202, 19))'
                : 'linear-gradient(to right,rgb(100, 0, 8), rgb(175, 0, 15))';

            Toastify({
                escapeMarkup: true,
                text: message,
                duration: key === 'googleLinked' || key === 'accountBlocked' || key === 'orderFailed' || key === 'totalChanged' ? 12000 : 5000,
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