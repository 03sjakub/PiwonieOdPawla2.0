let lastWidth = window.innerWidth;

function renderFacebookWidget() {
    const container = document.getElementById('fb-widget');
    if (!container) return;

    container.innerHTML = '';

    let width = window.innerWidth <= 500 ? 240 : 500;

    const fbDiv = document.createElement('div');
    fbDiv.className = 'fb-page';
    fbDiv.setAttribute('data-href', 'https://www.facebook.com/profile.php?id=100092427803891');
    fbDiv.setAttribute('data-tabs', 'timeline');
    fbDiv.setAttribute('data-width', width);
    fbDiv.setAttribute('data-height', '470');
    fbDiv.setAttribute('data-small-header', 'false');
    fbDiv.setAttribute('data-adapt-container-width', 'true');
    fbDiv.setAttribute('data-hide-cover', 'false');
    fbDiv.setAttribute('data-show-facepile', 'true');

    container.appendChild(fbDiv);

    if (typeof FB !== 'undefined') {
        FB.XFBML.parse(container);
    }
}

window.fbAsyncInit = function () {
    FB.init({
        xfbml: true,
        version: 'v12.0'
    });
    renderFacebookWidget();
};

(function (d, s, id) {
    if (d.getElementById(id)) return;
    let js = d.createElement(s);
    js.id = id;
    js.src = "https://connect.facebook.net/pl_PL/sdk.js";
    js.async = true;
    js.defer = true;
    d.getElementsByTagName(s)[0].parentNode.insertBefore(js, d.getElementsByTagName(s)[0]);
})(document, 'script', 'facebook-jssdk');

window.addEventListener('resize', () => {
    const currentWidth = window.innerWidth;

    if (Math.abs(currentWidth - lastWidth) > 20) {
        clearTimeout(window.fbResizeTimeout);
        window.fbResizeTimeout = setTimeout(() => {
            renderFacebookWidget();
            lastWidth = currentWidth;
        }, 300);
    }
});

