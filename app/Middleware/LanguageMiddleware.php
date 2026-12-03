<?php

namespace App\Middleware;

use App\Core\LanguageManager;
use App\Core\MiddlewareInterface;

class LanguageMiddleware implements MiddlewareInterface
{
    private LanguageManager $langManager;

    public function __construct(LanguageManager $langManager)
    {
        $this->langManager = $langManager;
    }

    public function handle(callable $next): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $lang = $_SESSION['user']['lang'] ?? 'pl';
        $_SESSION['user']['lang'] = $lang;

        $this->langManager->setLanguage($_SESSION['user']['lang']);

        $next();
    }
}