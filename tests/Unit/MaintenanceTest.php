<?php

namespace Tests\Unit;

use App\Helpers\Maintenance;
use PHPUnit\Framework\TestCase;

class MaintenanceTest extends TestCase
{
    private const KEYS = ['MAINTENANCE_MODE', 'MAINTENANCE_UNTIL'];

    private array $previous = [];

    protected function setUp(): void
    {
        foreach (self::KEYS as $key) {
            $this->previous[$key] = getenv($key);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->previous as $key => $value) {
            $this->set($key, $value === false ? null : $value);
        }
    }

    private function set(string $key, ?string $value): void
    {
        if ($value === null) {
            putenv($key);
            unset($_ENV[$key]);
            return;
        }

        putenv("$key=$value");
        $_ENV[$key] = $value;
    }

    private function isActive(string $mode, ?string $until): bool
    {
        $this->set('MAINTENANCE_MODE', $mode);
        $this->set('MAINTENANCE_UNTIL', $until);

        return Maintenance::isActive();
    }

    private function date(string $change): string
    {
        return (new \DateTimeImmutable($change, new \DateTimeZone('Europe/Warsaw')))->format('Y-m-d H:i');
    }

    public function testShopOpensAfterTheGivenDate(): void
    {
        $this->assertSame(true, $this->isActive('true', $this->date('+1 hour')));
        $this->assertSame(false, $this->isActive('true', $this->date('-1 hour')));
    }

    public function testShopStaysClosedWithoutValidDate(): void
    {
        $this->assertSame(true, $this->isActive('true', null));
        $this->assertSame(true, $this->isActive('true', 'jutro o 18'));
    }

    public function testShopIsOpenWhenMaintenanceIsOff(): void
    {
        $this->assertSame(false, $this->isActive('false', $this->date('+1 hour')));
    }

    public function testDateIsReadInPolishTime(): void
    {
        $this->set('MAINTENANCE_UNTIL', '2026-12-28 18:00');

        $this->assertSame('2026-12-28T17:00:00+00:00', Maintenance::until()->setTimezone(new \DateTimeZone('UTC'))->format('c'));
    }
}