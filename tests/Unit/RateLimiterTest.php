<?php

namespace Tests\Unit;

use App\Helpers\RateLimiter;
use PHPUnit\Framework\TestCase;

class RateLimiterTest extends TestCase
{
    private string $dir;
    private RateLimiter $limiter;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/ratelimit_test_' . bin2hex(random_bytes(4));
        $this->limiter = new RateLimiter($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            unlink($file);
        }

        if (is_dir($this->dir)) {
            rmdir($this->dir);
        }
    }

    public function testAllowsAttemptsBelowLimit(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->limiter->hit('login:jan', 900);
        }

        $this->assertFalse($this->limiter->tooManyAttempts('login:jan', 5, 900));
    }

    public function testBlocksAfterLimit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->limiter->hit('login:jan', 900);
        }

        $this->assertTrue($this->limiter->tooManyAttempts('login:jan', 5, 900));
    }

    public function testKeysAreIndependent(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->limiter->hit('login:jan', 900);
        }

        $this->assertFalse($this->limiter->tooManyAttempts('login:anna', 5, 900));
    }

    public function testClearResetsAttempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->limiter->hit('login:jan', 900);
        }

        $this->limiter->clear('login:jan');

        $this->assertFalse($this->limiter->tooManyAttempts('login:jan', 5, 900));
    }

    public function testOldAttemptsExpire(): void
    {
        mkdir($this->dir, 0775, true);
        file_put_contents(
            $this->dir . '/' . hash('sha256', 'login:jan') . '.json',
            json_encode(array_fill(0, 5, time() - 1000))
        );

        $this->assertFalse($this->limiter->tooManyAttempts('login:jan', 5, 900));
    }
}