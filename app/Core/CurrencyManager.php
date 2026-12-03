<?php

namespace App\Core;

class CurrencyManager
{
    protected $currency;

    public function __construct()
    {
        $this->currency = self::normalize($_SESSION['user']['currency'] ?? 'PLN');
    }
    public function setCurrency($currency)
    {
        $currency = self::normalize($currency);
        $this->currency = $currency;
        $_SESSION['user']['currency'] = $currency;
    }

    private static function normalize($currency): string
    {
        return in_array($currency, ['PLN', 'EUR'], true) ? $currency : 'PLN';
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }
}