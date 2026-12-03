<?php

namespace App\Core;

class LanguageManager
{
    protected $lang;
    protected $translations;

    public function __construct()
    {
        $this->lang = $_SESSION['user']['lang'] ?? 'pl';
        $this->loadTranslations();
    }

    protected function loadTranslations()
    {
        $this->translations = include(__DIR__ . "/../../lang/{$this->lang}.php");
    }

    public function getTranslationsForLanguage(string $lang): array
    {
        return include(__DIR__ . "/../../lang/{$lang}.php");
    }

    public function getTranslations()
    {
        return $this->translations;
    }

    public function setLanguage($lang)
    {
        $this->lang = $lang;
        $_SESSION['user']['lang'] = $lang;
        $this->loadTranslations();
    }

    public function getLanguage(): string
    {
        return $this->lang;
    }


    public function t(string $key): string
    {
        $keys = explode('.', $key);

        $value = $this->translations;

        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $key;
            }
            $value = $value[$k];
        }

        return $value;
    }
}