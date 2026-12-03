<?php

namespace App\Core;

class CurrencyManager
{
    protected $currency;

    public function __construct()
    {
        $this->currency = $_SESSION['user']['currency'] ?? 'PLN';
    }
    public function setCurrency($currency)
    {
        $this->currency = $currency;
        $_SESSION['user']['currency'] = $currency;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }
}