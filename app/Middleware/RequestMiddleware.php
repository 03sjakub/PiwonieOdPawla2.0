<?php

namespace App\Middleware;

use App\Core\MiddlewareInterface;

class RequestMiddleware implements MiddlewareInterface
{
    public function handle(callable $next): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['lang']) && in_array($_POST['lang'], ['pl', 'en'], true)) {
                $_SESSION['user']['lang'] = $_POST['lang'];
            }

            if (isset($_POST['currency']) && in_array($_POST['currency'], ['PLN', 'EUR'], true)) {
                $_SESSION['user']['currency'] = $_POST['currency'];
            }
        }

        $next();
    }
}