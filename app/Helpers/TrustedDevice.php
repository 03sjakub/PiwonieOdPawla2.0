<?php

namespace App\Helpers;

use App\Entities\Client;

class TrustedDevice
{
    public const COOKIE = 'pp_device';
    public const LIFETIME_SECONDS = 2592000;

    private string $keyFile;

    public function __construct(?string $keyFile = null)
    {
        $this->keyFile = $keyFile ?? dirname(__DIR__, 2) . '/storage/keys/device.key';
    }

    public function isTrusted(Client $client): bool
    {
        $value = $_COOKIE[self::COOKIE] ?? null;

        if (!is_string($value) || strlen($value) > 200) {
            return false;
        }

        $parts = explode('.', $value);

        if (count($parts) !== 4 || !ctype_digit($parts[0]) || !ctype_digit($parts[1]) || !ctype_xdigit($parts[2])) {
            return false;
        }

        [$clientId, $expires, $nonce, $signature] = $parts;

        if ((int) $clientId !== $client->getId() || (int) $expires < time()) {
            return false;
        }

        $key = $this->key();

        if ($key === null) {
            return false;
        }

        return hash_equals($this->sign($key, $client, (int) $expires, $nonce), $signature);
    }

    public function remember(Client $client): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        $token = $this->issue($client);

        if ($token === null) {
            return;
        }

        setcookie(self::COOKIE, $token, [
            'expires' => time() + self::LIFETIME_SECONDS,
            'path' => '/',
            'secure' => env_bool('SESSION_COOKIE_SECURE', true),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public function issue(Client $client): ?string
    {
        $key = $this->key();

        if ($key === null) {
            return null;
        }

        $expires = time() + self::LIFETIME_SECONDS;
        $nonce = bin2hex(random_bytes(16));

        return $client->getId() . '.' . $expires . '.' . $nonce . '.' . $this->sign($key, $client, $expires, $nonce);
    }

    private function sign(string $key, Client $client, int $expires, string $nonce): string
    {
        $passwordBinding = hash('sha256', (string) $client->getPassword());

        $deviceKey = hash_hmac('sha256', 'pp_device-v1', $key, true);

        return hash_hmac('sha256', $client->getId() . '|' . $expires . '|' . $nonce . '|' . $passwordBinding, $deviceKey);
    }

    private function key(): ?string
    {
        $configured = env('APP_KEY');

        if (is_string($configured) && strlen($configured) >= 32) {
            return $configured;
        }

        if (is_file($this->keyFile)) {
            $stored = file_get_contents($this->keyFile);

            return is_string($stored) && strlen($stored) === 64 ? $stored : null;
        }

        $dir = dirname($this->keyFile);

        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            error_log('TrustedDevice: cannot create ' . $dir);
            return null;
        }

        $generated = bin2hex(random_bytes(32));
        $handle = @fopen($this->keyFile, 'x');

        if ($handle === false) {
            $stored = @file_get_contents($this->keyFile);

            return is_string($stored) && strlen($stored) === 64 ? $stored : null;
        }

        fwrite($handle, $generated);
        fclose($handle);
        @chmod($this->keyFile, 0600);

        return $generated;
    }
}