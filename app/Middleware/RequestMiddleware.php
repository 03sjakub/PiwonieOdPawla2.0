<?php

namespace App\Middleware;

use App\Core\MiddlewareInterface;
use App\Helpers\Csrf;

class RequestMiddleware implements MiddlewareInterface
{
    public function handle(callable $next): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

            if (!Csrf::isValid($token)) {
                $this->rejectInvalidToken();
                return;
            }

            if (isset($_POST['lang']) && in_array($_POST['lang'], ['pl', 'en'], true)) {
                $_SESSION['user']['lang'] = $_POST['lang'];
            }

            if (isset($_POST['currency']) && in_array($_POST['currency'], ['PLN', 'EUR'], true)) {
                $_SESSION['user']['currency'] = $_POST['currency'];
            }

            if ((isset($_POST['lang']) || isset($_POST['currency'])) && !array_diff(array_keys($_POST), ['csrf_token', 'lang', 'currency'])) {
                $this->redirectToSamePage();
                return;
            }
        }

        $next();
    }

    private function rejectInvalidToken(): void
    {
        $isAjax = isset($_SERVER['HTTP_X_CSRF_TOKEN'])
            || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'
            || in_array($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '', ['cors', 'same-origin', 'no-cors'], true)
            || (!isset($_POST['csrf_token']) && str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'));

        if ($isAjax) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'csrf']);
            return;
        }

        $_SESSION['app']['csrfExpired'] = true;

        $this->redirectToSamePage();
    }

    private function redirectToSamePage(): void
    {
        $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $path = '/' . ltrim(str_replace('\\', '/', $path), '/');
        $query = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_QUERY);

        header('Location: ' . $path . ($query ? '?' . $query : ''), true, 303);
    }
}