<?php

namespace App\Helpers;

use App\Entities\Client;

class TrustedDevice
{
    public const COOKIE = 'pp_device';
    public const LIFETIME_SECONDS = 2592000;
    public const UNLOCK_SECONDS = 1800;
    private const PURPOSE_DEVICE = 'pp_device-v1';
    private const PURPOSE_UNLOCK = 'login-unlock-v1';

    private string $keyFile;

    public function __construct(?string $keyFile = null)
    {
        $this->keyFile = $keyFile ?? dirname(__DIR__, 2) . '/storage/keys/device.key';
    }

    public function isTrusted(Client $client): bool
    {
        $value = $_COOKIE[self::COOKIE] ?? null;

        return is_string($value) && $this->verify($value, $client, self::PURPOSE_DEVICE) !== null;
    }

    public function issueUnlockToken(Client $client): ?string
    {
        return $this->issueToken($client, self::UNLOCK_SECONDS, self::PURPOSE_UNLOCK);
    }

    public function verifyUnlockToken(string $token, Client $client): ?string
    {
        return $this->verify($token, $client, self::PURPOSE_UNLOCK);
    }

    public static function tokenClientId(string $token): ?int
    {
        $parts = self::parse($token);

        return $parts === null ? null : (int) $parts[0];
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
        return $this->issueToken($client, self::LIFETIME_SECONDS, self::PURPOSE_DEVICE);
    }

    private function issueToken(Client $client, int $lifetime, string $purpose): ?string
    {
        $key = $this->key();

        if ($key === null) {
            return null;
        }

        $expires = time() + $lifetime;
        $nonce = bin2hex(random_bytes(16));

        return $client->getId() . '.' . $expires . '.' . $nonce . '.' . $this->sign($key, $client, $expires, $nonce, $purpose);
    }

    private function verify(string $token, Client $client, string $purpose): ?string
    {
        $parts = self::parse($token);

        if ($parts === null) {
            return null;
        }

        [$clientId, $expires, $nonce, $signature] = $parts;

        if ((int) $clientId !== $client->getId() || (int) $expires < time()) {
            return null;
        }

        $key = $this->key();

        if ($key === null || !hash_equals($this->sign($key, $client, (int) $expires, $nonce, $purpose), $signature)) {
            return null;
        }

        return $nonce;
    }

    private static function parse(string $token): ?array
    {
        if (strlen($token) > 200) {
            return null;
        }

        $parts = explode('.', $token);

        if (count($parts) !== 4 || !ctype_digit($parts[0]) || !ctype_digit($parts[1]) || !ctype_xdigit($parts[2]) || !ctype_xdigit($parts[3])) {
            return null;
        }

        return $parts;
    }

    private function sign(string $key, Client $client, int $expires, string $nonce, string $purpose): string
    {
        $passwordBinding = hash('sha256', (string) $client->getPassword());

        $purposeKey = hash_hmac('sha256', $purpose, $key, true);

        return hash_hmac('sha256', $client->getId() . '|' . $expires . '|' . $nonce . '|' . $passwordBinding, $purposeKey);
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