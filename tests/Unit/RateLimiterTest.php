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

    private function fill(string $key, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->limiter->reserve($key, 1000, 900);
        }
    }

    public function testAllowsAttemptsBelowLimit(): void
    {
        $this->fill('login-account:7', 4);

        $this->assertTrue($this->limiter->reserve('login-account:7', 5, 900));
    }

    public function testBlocksAfterLimit(): void
    {
        $this->fill('login-account:7', 5);

        $this->assertFalse($this->limiter->reserve('login-account:7', 5, 900));
    }

    public function testKeysAreIndependent(): void
    {
        $this->fill('login-account:7', 5);

        $this->assertTrue($this->limiter->reserve('login-account:8', 5, 900));
    }

    public function testClearResetsAttempts(): void
    {
        $this->fill('login-account:7', 5);

        $this->limiter->clear('login-account:7');

        $this->assertTrue($this->limiter->reserve('login-account:7', 5, 900));
    }

    public function testOldAttemptsExpire(): void
    {
        mkdir($this->dir, 0755, true);
        file_put_contents(
            $this->dir . '/' . hash('sha256', 'login-account:7') . '.json',
            json_encode(array_fill(0, 5, time() - 1000))
        );

        $this->assertTrue($this->limiter->reserve('login-account:7', 5, 900));
    }

    public function testReserveRefusesWhenStorageIsNotWritable(): void
    {
        file_put_contents($this->dir, 'x');

        try {
            $limiter = new RateLimiter($this->dir . '/sub');
            $this->assertFalse($limiter->reserve('login-ip:1.2.3.4', 5, 900));
        } finally {
            unlink($this->dir);
        }
    }

    public function testStaleFilesAreRemovedByReserve(): void
    {
        mkdir($this->dir, 0755, true);
        $stale = $this->dir . '/' . hash('sha256', 'login-account:99') . '.json';
        file_put_contents($stale, '[]');
        touch($stale, time() - 3 * 86400);

        for ($i = 0; $i < 1000 && is_file($stale); $i++) {
            $this->limiter->reserve('login-ip:1.2.3.4', 100000, 900);
        }

        $this->assertFalse(is_file($stale));
    }

    public function testReserveCountsTheAttemptAndStopsAtTheLimit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->assertTrue($this->limiter->reserve('order-ip:1.2.3.4', 5, 3600));
        }

        $this->assertFalse($this->limiter->reserve('order-ip:1.2.3.4', 5, 3600));
    }

    public function testReleaseGivesBackOneAttempt(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->limiter->reserve('register-ip:1.2.3.4', 5, 3600);
        }

        $this->limiter->release('register-ip:1.2.3.4');

        $this->assertTrue($this->limiter->reserve('register-ip:1.2.3.4', 5, 3600));
        $this->assertFalse($this->limiter->reserve('register-ip:1.2.3.4', 5, 3600));
    }

    public function testSimultaneousRequestsCannotGoOverTheLimit(): void
    {
        if (!function_exists('proc_open')) {
            $this->markTestSkipped('proc_open is not available.');
        }

        $class = dirname(__DIR__, 2) . '/app/Helpers/RateLimiter.php';
        $startAt = microtime(true) + 1.0;
        $code = 'require ' . var_export($class, true) . ';'
            . '$l = new App\Helpers\RateLimiter(' . var_export($this->dir, true) . ');'
            . 'while (microtime(true) < ' . $startAt . ') { usleep(1000); }'
            . 'echo $l->reserve("order-ip:race", 5, 3600) ? "1" : "0";';

        $processes = [];

        for ($i = 0; $i < 12; $i++) {
            $process = proc_open([PHP_BINARY, '-r', $code], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            $processes[] = [$process, $pipes];
        }

        $allowed = 0;

        foreach ($processes as [$process, $pipes]) {
            $allowed += (int) trim((string) stream_get_contents($pipes[1]));
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
        }

        $this->assertSame(5, $allowed);
    }

    public function testIpv6AddressesShareTheirSlash64(): void
    {
        $previous = $_SERVER['REMOTE_ADDR'] ?? null;

        try {
            $_SERVER['REMOTE_ADDR'] = '2001:db8:1:2:3:4:5:6';
            $first = RateLimiter::clientIp();
            $_SERVER['REMOTE_ADDR'] = '2001:db8:1:2:ffff::1';
            $second = RateLimiter::clientIp();
            $_SERVER['REMOTE_ADDR'] = '203.0.113.7';
            $ipv4 = RateLimiter::clientIp();
        } finally {
            $_SERVER['REMOTE_ADDR'] = $previous;
        }

        $this->assertSame('2001:db8:1:2::/64', $first);
        $this->assertSame($first, $second);
        $this->assertSame('203.0.113.7', $ipv4);
    }
}