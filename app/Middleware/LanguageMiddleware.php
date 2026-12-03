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

        $lang = $_SESSION['user']['lang'] ?? $this->detectBrowserLanguage();
        $_SESSION['user']['lang'] = $lang;

        $this->langManager->setLanguage($_SESSION['user']['lang']);

        $next();
    }

    private function detectBrowserLanguage(): string
    {
        $header = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';

        if (trim($header) === '') {
            return 'pl';
        }

        $bestLang = null;
        $bestQuality = -1.0;

        foreach (explode(',', $header) as $part) {
            $pieces = explode(';', trim($part));
            $tag = strtolower(trim($pieces[0]));
            $quality = 1.0;

            foreach (array_slice($pieces, 1) as $param) {
                $param = trim($param);
                if (str_starts_with($param, 'q=')) {
                    $quality = (float) substr($param, 2);
                }
            }

            if ($tag === '' || $tag === '*') {
                continue;
            }

            if ($quality > $bestQuality) {
                $bestQuality = $quality;
                $bestLang = $tag;
            }
        }

        if ($bestLang === null) {
            return 'pl';
        }

        return str_starts_with($bestLang, 'pl') ? 'pl' : 'en';
    }
}