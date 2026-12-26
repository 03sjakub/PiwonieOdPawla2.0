document.addEventListener("DOMContentLoaded", function () {
    const nav = document.querySelector(".product-nav");
    const products = JSON.parse(sessionStorage.getItem("offerProducts") || "[]");
    const position = JSON.parse(sessionStorage.getItem("offerPosition") || "null");
    const index = products.findIndex(product => product.id === nav.dataset.product);

    if (index === -1) {
        return;
    }

    [["prev", products[index - 1]], ["next", products[index + 1]]].forEach(function ([direction, product]) {
        const link = nav.querySelector(".product-nav-" + direction);

        link.hidden = !product;

        if (product) {
            link.href = product.path;
            link.querySelector("span").textContent = product.name;
        }
    });

    if (position) {
        position.id = nav.dataset.product;
        sessionStorage.setItem("offerPosition", JSON.stringify(position));
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const galleryItems = document.querySelectorAll('.gallery-item');
    const mainImage = document.getElementById('main-image');

    const lightbox = document.createElement('div');
    lightbox.id = 'lightbox';
    lightbox.innerHTML = `
        <div class="lightbox-content">
            <span id="close-lightbox">&times;</span>
            <button id="prev-image">&#10094;</button>
            <img id="lightbox-image" src="" alt="${language === 'pl' ? 'Podgląd' : 'Preview'}">
            <button id="next-image">&#10095;</button>
        </div>
        <div class="lightbox-thumbnails"></div>
    `;
    document.body.appendChild(lightbox);

    const lightboxImage = document.getElementById('lightbox-image');
    const closeLightbox = document.getElementById('close-lightbox');
    const prevImage = document.getElementById('prev-image');
    const nextImage = document.getElementById('next-image');
    const menu = document.querySelector('nav');

    let images = [];
    let currentIndex = 0;
    const thumbnailsContainer = lightbox.querySelector('.lightbox-thumbnails');

    galleryItems.forEach((item, index) => {
        images.push(item.getAttribute('data-image'));

        item.addEventListener('click', function (event) {
            event.preventDefault();
            mainImage.src = images[index];
            currentIndex = index;
        });

        const thumb = document.createElement('img');
        thumb.src = item.querySelector('img').src;
        thumb.classList.add('lightbox-thumb');
        thumb.addEventListener('click', function() {
            lightboxImage.src = images[index];
            currentIndex = index;
        });
        thumbnailsContainer.appendChild(thumb);
    });

    mainImage.addEventListener('click', function () {
        lightbox.classList.add('active');
        lightboxImage.src = mainImage.src;
        menu.style.display = 'none';
    });

    function closeLightboxFunc() {
        lightbox.classList.remove('active');
        menu.style.display = '';
    }

    closeLightbox.addEventListener('click', closeLightboxFunc);
    lightbox.addEventListener('click', function (e) {
        if (e.target === lightbox) {
            closeLightboxFunc();
        }
    });

    function showNextImage() {
        currentIndex = (currentIndex + 1) % images.length;
        lightboxImage.src = images[currentIndex];
    }

    function showPrevImage() {
        currentIndex = (currentIndex - 1 + images.length) % images.length;
        lightboxImage.src = images[currentIndex];
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeLightboxFunc();
        if (e.key === 'ArrowRight') showNextImage();
        if (e.key === 'ArrowLeft') showPrevImage();
    });

    nextImage.addEventListener('click', showNextImage);
    prevImage.addEventListener('click', showPrevImage);

    const prevBtn = document.getElementById('prev-thumbs');
    const nextBtn = document.getElementById('next-thumbs');
    const container = document.querySelector('.thumbnails-container');
    const thumbnails = document.querySelectorAll('.gallery-thumb');
    
    function checkArrowsVisibility() {
        const containerWidth = container.clientWidth;
        const thumbWidth = thumbnails[0].clientWidth;
        const thumbsPerPage = Math.floor(containerWidth / thumbWidth);
        const totalThumbs = thumbnails.length;

        if (totalThumbs <= thumbsPerPage) {
            prevBtn.style.display = 'none';
            nextBtn.style.display = 'none';
        } else {
            prevBtn.style.display = 'block';
            nextBtn.style.display = 'block';
        }
    }

    checkArrowsVisibility();

    prevBtn.addEventListener('click', function() {
        const containerWidth = container.clientWidth;
        container.scrollLeft -= containerWidth * 0.8;
    });

    nextBtn.addEventListener('click', function() {
        const containerWidth = container.clientWidth;
        container.scrollLeft += containerWidth * 0.8;
    });

    window.addEventListener('resize', checkArrowsVisibility);
});
