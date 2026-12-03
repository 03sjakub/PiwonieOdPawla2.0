document.addEventListener("DOMContentLoaded", function () {
    const sekcje = document.querySelectorAll(".sekcja");

    const observer = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add("visible");
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.3 }
    );

    sekcje.forEach((sekcja) => {
        observer.observe(sekcja);
    });
});