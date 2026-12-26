document.addEventListener("DOMContentLoaded", function () {
    const template = document.getElementById("mailTemplate");
    const lang = document.getElementById("mailLang");
    const subject = document.getElementById("mailSubject");
    const frame = document.getElementById("mailFrame");
    const tab = document.querySelector('.tab[data-tab="email"]');

    if (!template || !lang || !subject || !frame || !tab) {
        return;
    }

    let request = 0;

    async function load() {
        const current = ++request;
        const query = new URLSearchParams({ template: template.value, lang: lang.value });

        try {
            const response = await fetch(window.BASE_URL + "/podgladMaila?" + query);

            if (!response.ok) {
                throw new Error(String(response.status));
            }

            const preview = await response.json();

            if (current !== request) {
                return;
            }

            subject.textContent = "Temat: " + preview.subject
                + (preview.lang !== lang.value ? " (ten mail jest tylko po polsku)" : "");
            frame.srcdoc = preview.html;
        } catch (error) {
            if (current === request) {
                subject.textContent = "Nie udało się wczytać podglądu.";
                frame.srcdoc = "";
            }
        }
    }

    template.addEventListener("change", load);
    lang.addEventListener("change", load);
    tab.addEventListener("click", function () {
        if (!request) {
            load();
        }
    });

    if (window.location.hash === "#email") {
        load();
    }
});