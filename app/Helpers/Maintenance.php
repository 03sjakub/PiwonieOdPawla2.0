<?php

namespace App\Helpers;

class Maintenance
{
    public static function isActive(): bool
    {
        if (!env_bool('MAINTENANCE_MODE')) {
            return false;
        }

        $until = self::until();

        return $until === null || $until->getTimestamp() > time();
    }

    public static function until(): ?\DateTimeImmutable
    {
        $value = env('MAINTENANCE_UNTIL');

        if ($value === null) {
            return null;
        }

        foreach (['!Y-m-d H:i', '!Y-m-d H:i:s', '!Y-m-d\TH:i', '!Y-m-d\TH:i:s'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, trim($value), new \DateTimeZone('Europe/Warsaw'));

            if ($date && !\DateTimeImmutable::getLastErrors()) {
                return $date;
            }
        }

        error_log('MAINTENANCE_UNTIL: wrong date, expected 2026-12-28 18:00');

        return null;
    }
}