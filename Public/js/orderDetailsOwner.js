document.addEventListener("DOMContentLoaded", function () {
    const statusSelect = document.querySelector(".status-dropdown");
    const parcelSize = document.querySelector(".parcel-size-label");

    if (!statusSelect || !parcelSize) {
        return;
    }

    statusSelect.addEventListener("change", function () {
        parcelSize.hidden = statusSelect.value !== "packed";
    });
});