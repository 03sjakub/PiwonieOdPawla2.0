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

function loadFacebookSdk() {
    if (document.getElementById('facebook-jssdk')) return;

    const consent = document.getElementById('fb-consent');
    if (consent) consent.remove();

    const js = document.createElement('script');
    js.id = 'facebook-jssdk';
    js.src = document.documentElement.lang === 'en'
        ? 'https://connect.facebook.net/en_US/sdk.js'
        : 'https://connect.facebook.net/pl_PL/sdk.js';
    js.async = true;
    js.defer = true;

    document.head.appendChild(js);
}

document.addEventListener('click', event => {
    if (event.target.closest('#fb-load')) {
        loadFacebookSdk();
    }
});

window.addEventListener('resize', () => {
    if (typeof FB === 'undefined') return;

    const currentWidth = window.innerWidth;

    if (Math.abs(currentWidth - lastWidth) > 20) {
        clearTimeout(window.fbResizeTimeout);
        window.fbResizeTimeout = setTimeout(() => {
            renderFacebookWidget();
            lastWidth = currentWidth;
        }, 300);
    }
});

