<?php

namespace App\Helpers;

class RateLimiter
{
    public const STALE_SECONDS = 7200;
    private string $dir;

    public function __construct(?string $dir = null)
    {
        $this->dir = $dir ?? dirname(__DIR__, 2) . '/storage/ratelimit';
    }

    public function reserve(string $key, int $maxAttempts, int $decaySeconds): bool
    {
        $allowed = true;

        $written = $this->withFile($key, function (array $hits) use ($maxAttempts, $decaySeconds, &$allowed): array {
            $hits = $this->filterRecent($hits, $decaySeconds);

            if (count($hits) >= $maxAttempts) {
                $allowed = false;
                return $hits;
            }

            $hits[] = time();

            return $hits;
        });

        if (!$written) {
            error_log('RateLimiter: cannot write ' . $this->dir);
            return false;
        }

        if (random_int(1, 100) === 1) {
            $this->removeStaleFiles();
        }

        return $allowed;
    }

    public function release(string $key): void
    {
        $this->withFile($key, function (array $hits): array {
            array_pop($hits);

            return $hits;
        });
    }

    public function clear(string $key): void
    {
        $path = $this->path($key);

        if (is_file($path)) {
            @unlink($path);
        }
    }

    public static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $packed = inet_pton($ip);

            if ($packed !== false && strlen($packed) === 16 && !str_starts_with($packed, str_repeat("\0", 10) . "\xff\xff")) {
                return inet_ntop(substr($packed, 0, 8) . str_repeat("\0", 8)) . '/64';
            }
        }

        return $ip;
    }

    private function filterRecent(array $hits, int $decaySeconds): array
    {
        $from = time() - $decaySeconds;

        return array_values(array_filter($hits, fn($time) => is_int($time) && $time > $from));
    }

    private function withFile(string $key, callable $update): bool
    {
        if (!is_dir($this->dir) && !@mkdir($this->dir, 0755, true) && !is_dir($this->dir)) {
            return false;
        }

        $handle = @fopen($this->path($key), 'c+');

        if (!$handle) {
            return false;
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                return false;
            }

            $hits = json_decode((string) stream_get_contents($handle), true);
            $hits = $update(is_array($hits) ? $hits : []);

            ftruncate($handle, 0);
            rewind($handle);
            $ok = fwrite($handle, json_encode($hits)) !== false;
            fflush($handle);

            return $ok;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function removeStaleFiles(): void
    {
        $from = time() - self::STALE_SECONDS;

        foreach (glob($this->dir . '/*.json') ?: [] as $file) {
            if (@filemtime($file) < $from) {
                @unlink($file);
            }
        }
    }

    private function path(string $key): string
    {
        return $this->dir . '/' . hash('sha256', $key) . '.json';
    }
}