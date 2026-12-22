document.addEventListener("DOMContentLoaded", function () {
    const list = document.getElementById("homeSlides");

    if (!list) {
        return;
    }

    list.addEventListener("click", function (event) {
        const button = event.target.closest("[data-move]");

        if (!button) {
            return;
        }

        const slide = button.closest(".home-slide");

        if (button.dataset.move === "-1" && slide.previousElementSibling) {
            slide.previousElementSibling.before(slide);
        } else if (button.dataset.move === "1" && slide.nextElementSibling) {
            slide.nextElementSibling.after(slide);
        }

        button.focus();
    });
});