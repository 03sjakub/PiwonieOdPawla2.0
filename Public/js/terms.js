document.addEventListener("DOMContentLoaded", () => {
    const accordions = document.querySelectorAll(".accordion-item");

    accordions.forEach(item => {
      const header = item.querySelector(".accordion-header");
      const content = item.querySelector(".accordion-content");

      header.addEventListener("click", () => {
        accordions.forEach(other => {
          if (other !== item) {
            other.classList.remove("open");
            other.querySelector(".accordion-content").style.maxHeight = null;
          }
        });

        item.classList.toggle("open");

        if (item.classList.contains("open")) {
          content.style.maxHeight = content.scrollHeight + "px";
        } else {
          content.style.maxHeight = null;
        }
      });
    });
  });

