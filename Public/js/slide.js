var slideIndex = 1;
var slideInterval = 4000;
var timer;
var isPaused = false;

document.addEventListener("DOMContentLoaded", function() {
  showSlides();
});

window.addEventListener("load", function() {
  document.querySelectorAll(".mySlides img[loading='lazy']").forEach(function(image) {
    image.loading = "eager";
  });
});

function showSlides(n) {
  var i;
  var slides = document.getElementsByClassName("mySlides");
  var dots = document.getElementsByClassName("dot");

  if (n > slides.length) {
      slideIndex = 1;
  }    
  if (n < 1) {
      slideIndex = slides.length;
  }

  for (i = 0; i < slides.length; i++) {
      slides[i].style.display = "none";
  }

  for (i = 0; i < dots.length; i++) {
      dots[i].classList.remove("active");
  }
  
  slides[slideIndex - 1].style.display = "block";
  dots[slideIndex - 1].classList.add("active");

  clearTimeout(timer);
  if (!isPaused) {
    timer = setTimeout(function() { plusSlides(1); }, slideInterval);
  }
}

function plusSlides(n) {
  showSlides(slideIndex += n);
}

function currentSlide(n) {
  showSlides(slideIndex = n);
}

function toggleSlideshow() {
  isPaused = !isPaused;

  var button = document.getElementById("toggleButton");
  if (isPaused) {
    clearTimeout(timer);
    button.innerText = "▶";
  } else {
    showSlides(slideIndex);
    button.innerText = "⏸";
  }
}
