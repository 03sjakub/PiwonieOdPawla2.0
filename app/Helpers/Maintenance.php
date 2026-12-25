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

        return \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $value, new \DateTimeZone('Europe/Warsaw')) ?: null;
    }
}