<?php

namespace App\Middleware;

use App\Core\MiddlewareInterface;

class CurrencyMiddleware implements MiddlewareInterface {
    public function handle(callable $next): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['user']['currency'] = $_SESSION['user']['currency'] ?? 'PLN';

        $next();
    }
}