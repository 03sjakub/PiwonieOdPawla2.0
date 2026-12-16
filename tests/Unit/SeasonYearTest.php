<?php

namespace Tests\Unit;

use App\Managers\OrderManager;
use PHPUnit\Framework\TestCase;

class SeasonYearTest extends TestCase
{
    public function testDecemberBelongsToNextSeason(): void
    {
        $this->assertSame(27, OrderManager::seasonYear(new \DateTime('2026-12-01 00:00:00')));
        $this->assertSame(27, OrderManager::seasonYear(new \DateTime('2026-12-31 23:59:59')));
    }

    public function testJanuaryToNovemberKeepTheCalendarYear(): void
    {
        $this->assertSame(27, OrderManager::seasonYear(new \DateTime('2027-01-01 00:00:00')));
        $this->assertSame(26, OrderManager::seasonYear(new \DateTime('2026-11-30 23:59:59')));
    }

    public function testCenturyWrap(): void
    {
        $this->assertSame(0, OrderManager::seasonYear(new \DateTime('2099-12-15')));
    }
}