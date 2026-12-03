window.BASE_URL = window.BASE_URL ?? '';

function url(path = '') {
    return window.BASE_URL + '/' + path.replace(/^\/+/, '');
}

function asset(path = '') {
    return window.BASE_URL + '/' + path.replace(/^\/+/, '');
}

function api(path = '') {
    return window.BASE_URL + '/' + path.replace(/^\/+/, '');
}

function apiUrl(path = '') {
    return window.BASE_URL + '/api/' + path.replace(/^\/+/, '');
}