document.addEventListener("DOMContentLoaded", function () {
    const SHOW_TIME = 4000;
    const LOAD_LIMIT = 3000;
    const splash = document.getElementById("splash");

    if (!splash) {
        return;
    }

    const image = splash.querySelector("img");

    function hide() {
        splash.classList.add("hide");
    }

    let timer = window.setTimeout(hide, LOAD_LIMIT);

    function start() {
        window.clearTimeout(timer);
        timer = window.setTimeout(hide, SHOW_TIME);
    }

    if (image.complete) {
        start();
    } else {
        image.addEventListener("load", start);
        image.addEventListener("error", hide);
    }

    splash.addEventListener("click", hide);
});