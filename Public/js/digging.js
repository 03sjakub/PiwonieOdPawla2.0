document.addEventListener("DOMContentLoaded", function () {
    const filterForm = document.getElementById("digging-filters");
    const list = document.getElementById("digging-list");
    const pdfLink = document.getElementById("digging-pdf-link");
    const resetButton = document.getElementById("digging-filter-reset");
    const template = document.getElementById("digging-form-template");

    if (!filterForm || !list || !template) {
        return;
    }

    const endpoint = filterForm.dataset.endpoint;
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const quantityMax = Number(template.content.querySelector('input[name="quantity"]').max) || 100000;
    const cache = new Map();
    const STORAGE_KEY = "diggingFilters";
    let listController = null;
    let debounceTimer = null;
    let openForm = null;

    filterForm.classList.add("is-live");

    const page = filterForm.closest(".digging-page");

    function updateStickyOffset() {
        if (page) {
            page.style.setProperty("--digging-filters-height", filterForm.offsetHeight + "px");
        }
    }

    updateStickyOffset();
    window.addEventListener("resize", updateStickyOffset);

    function toast(text, type) {
        if (typeof window.showToast === "function") {
            window.showToast(text, type);
        }
    }

    function currentFilters() {
        return {
            type: filterForm.elements.type.value,
            year: filterForm.elements.year.value,
            purpose: filterForm.elements.purpose.value,
            size: filterForm.elements.size.value
        };
    }

    function saveFilters(filters) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(filters));
        } catch (error) {
        }
    }

    function clearSavedFilters() {
        try {
            localStorage.removeItem(STORAGE_KEY);
        } catch (error) {
        }
    }

    function restoreSavedFilters() {
        let saved = null;

        try {
            saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || "null");
        } catch (error) {
            clearSavedFilters();
            return false;
        }

        if (!saved || typeof saved !== "object") {
            return false;
        }

        let changed = false;

        ["type", "year", "purpose", "size"].forEach(function (name) {
            const select = filterForm.elements[name];
            const value = saved[name];

            if (!select || typeof value !== "string" || select.value === value) {
                return;
            }

            if (Array.prototype.some.call(select.options, function (option) { return option.value === value; })) {
                select.value = value;
                changed = true;
            }
        });

        return changed;
    }

    function filtersKey(filters) {
        return new URLSearchParams(filters).toString();
    }

    function appendFilters(formData, filters) {
        Object.keys(filters).forEach(function (key) {
            formData.append("filters[" + key + "]", filters[key]);
        });
    }

    function post(formData, signal) {
        return fetch(endpoint, {
            method: "POST",
            body: formData,
            credentials: "same-origin",
            signal: signal,
            headers: {
                "Accept": "application/json",
                "X-Requested-With": "XMLHttpRequest",
                "X-CSRF-Token": csrfMeta ? csrfMeta.content : ""
            }
        }).then(function (response) {
            const contentType = response.headers.get("Content-Type") || "";

            if (!contentType.includes("application/json")) {
                throw new Error("Sesja wygasła lub nie masz uprawnień. Odśwież stronę.");
            }

            return response.json();
        }).then(function (data) {
            if (data && data.error === "csrf") {
                throw new Error("Sesja wygasła. Odśwież stronę.");
            }

            return data;
        });
    }

    function applyList(data, filters) {
        list.innerHTML = data.html;

        if (pdfLink && data.pdfUrl) {
            pdfLink.href = data.pdfUrl;
        }

        const query = filtersKey(filters);
        window.history.replaceState(null, "", window.location.pathname + "?" + query);
    }

    function loadList(options) {
        const filters = currentFilters();
        const key = filtersKey(filters);

        closeForm();

        if (!options || options.save !== false) {
            saveFilters(filters);
        }

        if (cache.has(key)) {
            applyList(cache.get(key), filters);
            return;
        }

        if (listController) {
            listController.abort();
        }

        listController = new AbortController();
        list.classList.add("is-loading");

        const formData = new FormData();
        formData.append("ajax", "list");
        appendFilters(formData, filters);

        post(formData, listController.signal)
            .then(function (data) {
                if (!data.success) {
                    throw new Error(data.error || "Nie udało się pobrać listy.");
                }

                cache.set(key, data);

                if (key === filtersKey(currentFilters())) {
                    applyList(data, filters);
                }
            })
            .catch(function (error) {
                if (error.name !== "AbortError") {
                    toast(error.message, "error");
                }
            })
            .finally(function () {
                list.classList.remove("is-loading");
            });
    }

    function scheduleLoad() {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(loadList, 150);
    }

    filterForm.addEventListener("change", scheduleLoad);

    filterForm.addEventListener("submit", function (event) {
        event.preventDefault();
        loadList();
    });

    if (resetButton) {
        resetButton.addEventListener("click", function () {
            Array.prototype.forEach.call(filterForm.querySelectorAll("select"), function (select) {
                select.value = select.dataset.default || "";
            });

            clearSavedFilters();
            loadList({ save: false });
        });
    }

    function randomToken() {
        const bytes = new Uint8Array(16);
        window.crypto.getRandomValues(bytes);

        return Array.prototype.map.call(bytes, function (byte) {
            return byte.toString(16).padStart(2, "0");
        }).join("");
    }

    function closeForm() {
        if (openForm) {
            openForm.remove();
            openForm = null;
        }
    }

    function showFormError(form, message) {
        const box = form.querySelector(".digging-form-error");
        box.textContent = message;
        box.hidden = !message;
    }

    function setChecked(form, name, value) {
        const input = form.querySelector('input[name="' + name + '"][value="' + value + '"]');

        if (input) {
            input.checked = true;
        }
    }

    function ensureYearOption(select, year) {
        if (!year || select.querySelector('option[value="' + year + '"]')) {
            return;
        }

        const option = document.createElement("option");
        option.value = year;
        option.textContent = String(2000 + Number(year));
        select.appendChild(option);
    }

    function openEntryForm(card, entryRow) {
        closeForm();

        const form = template.content.firstElementChild.cloneNode(true);
        form.dataset.peonyId = card.dataset.peonyId;
        form.dataset.requestToken = randomToken();

        const filterYear = filterForm.elements.year.value;

        if (entryRow) {
            form.dataset.entryId = entryRow.dataset.entryId;
            form.querySelector(".digging-form-title").textContent = "Edycja wpisu";
            setChecked(form, "size", entryRow.dataset.size);
            setChecked(form, "purpose", entryRow.dataset.purpose);
            form.elements.quantity.value = entryRow.dataset.quantity;
            ensureYearOption(form.elements.year, entryRow.dataset.year);
            form.elements.year.value = entryRow.dataset.year;
        } else {
            if (filterYear) {
                ensureYearOption(form.elements.year, filterYear);
                form.elements.year.value = filterYear;
            }

            if (filterForm.elements.size.value) {
                setChecked(form, "size", filterForm.elements.size.value);
            }

            if (filterForm.elements.purpose.value) {
                setChecked(form, "purpose", filterForm.elements.purpose.value);
            }
        }

        card.querySelector(".digging-form-slot").appendChild(form);
        openForm = form;

        const firstField = form.querySelector('input[name="size"]:checked') ? form.elements.quantity : form.querySelector('input[name="size"]');
        firstField.focus();
    }

    function validateForm(form) {
        if (!form.querySelector('input[name="size"]:checked')) {
            return "Wybierz rozmiar.";
        }

        const quantity = form.elements.quantity.value.trim();

        if (!/^[1-9][0-9]*$/.test(quantity) || Number(quantity) > quantityMax) {
            return "Podaj ilość od 1 do " + quantityMax + ".";
        }

        if (!form.querySelector('input[name="purpose"]:checked')) {
            return "Wybierz przeznaczenie.";
        }

        if (!form.elements.year.value) {
            return "Wybierz rok.";
        }

        return "";
    }

    function replaceCard(peonyId, html) {
        const card = list.querySelector('.digging-card[data-peony-id="' + peonyId + '"]');

        if (!card) {
            return;
        }

        if (!html) {
            card.remove();
            return;
        }

        const wrapper = document.createElement("div");
        wrapper.innerHTML = html.trim();
        const fresh = wrapper.firstElementChild;

        if (fresh) {
            card.replaceWith(fresh);
        }
    }

    function submitForm(form) {
        if (form.dataset.busy === "1") {
            return;
        }

        const error = validateForm(form);
        showFormError(form, error);

        if (error) {
            return;
        }

        const submitButton = form.querySelector('button[type="submit"]');
        form.dataset.busy = "1";
        submitButton.disabled = true;
        submitButton.textContent = "Zapisywanie…";

        const formData = new FormData();
        formData.append("ajax", "save");
        formData.append("requestToken", form.dataset.requestToken);
        formData.append("peonyId", form.dataset.peonyId);

        if (form.dataset.entryId) {
            formData.append("id", form.dataset.entryId);
        }

        formData.append("size", form.querySelector('input[name="size"]:checked').value);
        formData.append("purpose", form.querySelector('input[name="purpose"]:checked').value);
        formData.append("quantity", form.elements.quantity.value.trim());
        formData.append("year", form.elements.year.value);
        appendFilters(formData, currentFilters());

        post(formData)
            .then(function (data) {
                if (!data.success) {
                    throw new Error(data.error || "Nie udało się zapisać wpisu.");
                }

                cache.clear();
                closeForm();
                replaceCard(data.peonyId, data.html);
                toast(data.message, "success");
            })
            .catch(function (error) {
                if (form.isConnected) {
                    showFormError(form, error.message);
                    form.dataset.busy = "0";
                    submitButton.disabled = false;
                    submitButton.textContent = "Zapisz";
                } else {
                    toast(error.message, "error");
                }
            });
    }

    function askDelete(row) {
        const cell = row.querySelector(".digging-entry-actions");

        if (cell.querySelector(".digging-confirm")) {
            return;
        }

        const original = Array.prototype.slice.call(cell.children);
        original.forEach(function (child) {
            child.hidden = true;
        });

        const confirmBox = document.createElement("span");
        confirmBox.className = "digging-confirm";

        const question = document.createElement("span");
        question.textContent = "Usunąć wpis?";

        const yes = document.createElement("button");
        yes.type = "button";
        yes.className = "digging-link digging-link-danger";
        yes.dataset.diggingAction = "confirm-delete";
        yes.textContent = "Tak";

        const no = document.createElement("button");
        no.type = "button";
        no.className = "digging-link";
        no.dataset.diggingAction = "cancel-delete";
        no.textContent = "Nie";

        confirmBox.append(question, yes, no);
        cell.appendChild(confirmBox);
        no.focus();
    }

    function cancelDelete(row) {
        const cell = row.querySelector(".digging-entry-actions");
        const confirmBox = cell.querySelector(".digging-confirm");

        if (confirmBox) {
            confirmBox.remove();
        }

        Array.prototype.forEach.call(cell.children, function (child) {
            child.hidden = false;
        });
    }

    function deleteEntry(row, button) {
        if (button.disabled) {
            return;
        }

        button.disabled = true;

        const formData = new FormData();
        formData.append("ajax", "delete");
        formData.append("id", row.dataset.entryId);
        appendFilters(formData, currentFilters());

        post(formData)
            .then(function (data) {
                if (!data.success) {
                    throw new Error(data.error || "Nie udało się usunąć wpisu.");
                }

                cache.clear();
                replaceCard(data.peonyId, data.html);
                toast(data.message, "success");
            })
            .catch(function (error) {
                button.disabled = false;
                cancelDelete(row);
                toast(error.message, "error");
            });
    }

    list.addEventListener("click", function (event) {
        const button = event.target.closest("[data-digging-action]");

        if (!button || !list.contains(button)) {
            return;
        }

        const card = button.closest(".digging-card");
        const row = button.closest("tr[data-entry-id]");

        switch (button.dataset.diggingAction) {
            case "add":
                openEntryForm(card, null);
                break;
            case "edit":
                openEntryForm(card, row);
                break;
            case "cancel":
                closeForm();
                break;
            case "delete":
                askDelete(row);
                break;
            case "cancel-delete":
                cancelDelete(row);
                break;
            case "confirm-delete":
                deleteEntry(row, button);
                break;
        }
    });

    list.addEventListener("submit", function (event) {
        const form = event.target.closest(".digging-form");

        if (form) {
            event.preventDefault();
            submitForm(form);
        }
    });

    list.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && openForm) {
            closeForm();
        }
    });

    if (!window.location.search && restoreSavedFilters()) {
        loadList();
    }
});