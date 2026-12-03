<?php
$dotenv = file_exists(__DIR__ . '/.env') ? parse_ini_file(__DIR__ . '/.env', false, INI_SCANNER_RAW) : false;
if ($dotenv) {
    foreach ($dotenv as $key => $value) {
        putenv("$key=$value");
    }
}

function env(string $key, $default = null) {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

function env_bool(string $key, bool $default = false): bool {
    $value = env($key);
    if ($value === null) {
        return $default;
    }
    return filter_var($value, FILTER_VALIDATE_BOOLEAN);
}


session_set_cookie_params([
    'lifetime' => 0, // sesja kończy się po zamknięciu przeglądarki
    'path' => '/', // dostępność cookie w całej witrynie
    'domain' => env('SESSION_COOKIE_DOMAIN', ''),
    'secure' => env_bool('SESSION_COOKIE_SECURE', true), // cookie tylko przez HTTPS
    'httponly' => true, // zapewnia, że cookie nie będzie dostępne z JavaScript
    'samesite' => 'Lax', // Lax do GoogleAuth
]);
session_start();

define('BASE_URL', rtrim(str_replace('index.php', '', $_SERVER['SCRIPT_NAME']), '/'));

function asset(string $path): string {
    return BASE_URL . '/' . ltrim($path, '/');
}

function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path, array $params = []): void {
    $url = BASE_URL . '/' . ltrim($path, '/');

    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }

    header("Location: " . $url);
    exit;
}

function url_with_params(string $path, array $params = []): string {
    $url = BASE_URL . '/' . ltrim($path, '/');

    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }

    return $url;
}

function bank_account(string $currency): string {
    return $currency === 'EUR'
        ? 'PL08 1020 3176 0000 5102 0335 3695'
        : '82 1020 3176 0000 5902 0209 0777';
}