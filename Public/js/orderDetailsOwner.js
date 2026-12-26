document.addEventListener("DOMContentLoaded", function () {
    const button = document.getElementById("changeParcelPoint");
    const form = document.getElementById("parcelPointForm");

    if (!button || !form) {
        return;
    }

    const codeInput = form.querySelector('[name="parcelPointCode"]');
    const nameInput = form.querySelector('[name="parcelPointName"]');

    function openMap(attempt) {
        if (!window.Furgonetka) {
            if ((attempt || 0) < 20) {
                window.setTimeout(function () {
                    openMap((attempt || 0) + 1);
                }, 250);
            }

            return;
        }

        const options = {
            apiKey: button.dataset.apiKey,
            courierServices: ["inpost"],
            availableServiceTypes: ["parcel_machine"],
            showServiceTypeFilter: false,
            callback: function (params) {
                const point = params && params.point ? params.point : {};
                const code = typeof point.code === "string" ? point.code.trim() : "";
                const name = typeof point.name === "string" ? point.name.trim() : "";

                if (!code || code === codeInput.value) {
                    return;
                }

                codeInput.value = code;
                nameInput.value = name;
                form.submit();
            }
        };

        if (codeInput.value) {
            options.pointId = codeInput.value;
        }

        new window.Furgonetka.Map(options).show();
    }

    button.addEventListener("click", function () {
        openMap();
    });
});