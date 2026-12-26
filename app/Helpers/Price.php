<?php

namespace App\Helpers;

class Price
{
    public static function parse(mixed $value): ?float
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }

        $value = str_replace(',', '.', (string) preg_replace('/\s+/u', '', (string) $value));

        if (preg_match('/\A\d{1,6}(\.\d{1,2})?\z/', $value) !== 1 || (float) $value <= 0) {
            return null;
        }

        return (float) $value;
    }

    public static function shown(float $amount, string $currency): string
    {
        return number_format($amount, 2, '.', '') . ' ' . $currency;
    }
}