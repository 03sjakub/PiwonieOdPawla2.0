<?php

namespace App\Helpers;

class RateLimiter
{
    private string $dir;

    public function __construct(?string $dir = null)
    {
        $this->dir = $dir ?? dirname(__DIR__, 2) . '/storage/ratelimit';
    }

    public function tooManyAttempts(string $key, int $maxAttempts, int $decaySeconds): bool
    {
        return count($this->recentHits($key, $decaySeconds)) >= $maxAttempts;
    }

    public function hit(string $key, int $decaySeconds): void
    {
        $this->withFile($key, function (array $hits) use ($decaySeconds): array {
            $hits = $this->filterRecent($hits, $decaySeconds);
            $hits[] = time();

            return $hits;
        });

        if (random_int(1, 100) === 1) {
            $this->removeStaleFiles();
        }
    }

    public function reserve(string $key, int $maxAttempts, int $decaySeconds): bool
    {
        $allowed = true;

        $this->withFile($key, function (array $hits) use ($maxAttempts, $decaySeconds, &$allowed): array {
            $hits = $this->filterRecent($hits, $decaySeconds);

            if (count($hits) >= $maxAttempts) {
                $allowed = false;
                return $hits;
            }

            $hits[] = time();

            return $hits;
        });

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
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }

    private function recentHits(string $key, int $decaySeconds): array
    {
        $path = $this->path($key);

        if (!is_file($path)) {
            return [];
        }

        $hits = json_decode((string) @file_get_contents($path), true);

        return $this->filterRecent(is_array($hits) ? $hits : [], $decaySeconds);
    }

    private function filterRecent(array $hits, int $decaySeconds): array
    {
        $from = time() - $decaySeconds;

        return array_values(array_filter($hits, fn($time) => is_int($time) && $time > $from));
    }

    private function withFile(string $key, callable $update): void
    {
        if (!is_dir($this->dir) && !@mkdir($this->dir, 0775, true) && !is_dir($this->dir)) {
            return;
        }

        $handle = @fopen($this->path($key), 'c+');

        if (!$handle) {
            return;
        }

        try {
            flock($handle, LOCK_EX);

            $hits = json_decode((string) stream_get_contents($handle), true);
            $hits = $update(is_array($hits) ? $hits : []);

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($hits));
            fflush($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function removeStaleFiles(): void
    {
        $from = time() - 86400;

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