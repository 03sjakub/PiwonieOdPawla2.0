<?php
date_default_timezone_set('Europe/Warsaw');

$dotenv = file_exists(__DIR__ . '/.env') ? @parse_ini_file(__DIR__ . '/.env', false, INI_SCANNER_RAW) : [];
if ($dotenv === false) {
    $dotenvError = error_get_last()['message'] ?? 'nieznany błąd';
    error_log('.env: ' . $dotenvError);
    http_response_code(500);
    exit('Plik .env ma błąd składni: ' . (PHP_SAPI === 'cli' || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) ? htmlspecialchars($dotenvError) : 'szczegóły w logu serwera.'));
}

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

if (PHP_SAPI !== 'cli') {
    $appDebug = env_bool('APP_DEBUG');

    error_reporting(E_ALL);
    ini_set('display_errors', $appDebug ? '1' : '0');
    ini_set('log_errors', '1');

    if (!$appDebug) {
        set_exception_handler(function (Throwable $e): void {
            error_log((string) $e);

            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/html; charset=utf-8');
            }

            echo '<!DOCTYPE html><html lang="pl"><head><meta charset="utf-8"><title>Błąd</title></head><body style="font-family:sans-serif;text-align:center;padding:60px 20px">'
                . '<h1>Coś poszło nie tak</h1><p>Spróbuj ponownie za chwilę.</p>'
                . '<p style="color:#666">Something went wrong. Please try again in a moment.</p>'
                . '</body></html>';
        });
    }
}

define('CSP_NONCE', base64_encode(random_bytes(16)));

function csp_nonce(): string {
    return CSP_NONCE;
}


if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), usb=(), payment=()');
    header('Content-Security-Policy: ' . implode('; ', [
            "default-src 'self'",
            "script-src 'nonce-" . CSP_NONCE . "' 'strict-dynamic'",
            "style-src 'self' 'unsafe-inline' https://furgonetka.pl https://*.furgonetka.pl",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data: https://furgonetka.pl https://*.furgonetka.pl",
            "connect-src 'self' https://*.facebook.com https://*.facebook.net https://furgonetka.pl https://*.furgonetka.pl",
            "frame-src https://*.facebook.com https://furgonetka.pl https://*.furgonetka.pl",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self' https://furgonetka.pl https://*.furgonetka.pl",
            "frame-ancestors 'self'",
        ]));

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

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

function current_path_for_form(): string {
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $path = (string) (parse_url($uri, PHP_URL_PATH) ?? '/');
    $query = parse_url($uri, PHP_URL_QUERY);

    $path = '/' . ltrim(str_replace('\\', '/', $path), '/');

    return $path . ($query !== null && $query !== false && $query !== '' ? '?' . $query : '');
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

function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? $value : '';
}