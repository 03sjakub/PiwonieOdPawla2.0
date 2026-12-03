<?php

namespace App\Middleware;

use App\Core\MiddlewareInterface;

class CurrencyMiddleware implements MiddlewareInterface {
    public function handle(callable $next): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $currency = $_SESSION['user']['currency'] ?? 'PLN';
        $_SESSION['user']['currency'] = in_array($currency, ['PLN', 'EUR'], true) ? $currency : 'PLN';

        $next();
    }
}