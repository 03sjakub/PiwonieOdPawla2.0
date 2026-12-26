<?php

namespace Tests\Unit;

use App\Helpers\Price;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PriceTest extends TestCase
{
    public static function prices(): array
    {
        return [
            ['49,99', 49.99], ['49.99', 49.99], ['1 200', 1200.0], [' 65 ', 65.0],
            ['', null], ['0', null], ['0,00', null], ['-5', null], ['abc', null], ['1.234,50', null], [null, null], [['5'], null],
        ];
    }

    #[DataProvider('prices')]
    public function testParse(mixed $value, ?float $expected): void
    {
        $this->assertSame($expected, Price::parse($value));
    }

    public function testShownAmountDoesNotDependOnFloatNoise(): void
    {
        $this->assertSame('99.90 PLN', Price::shown(33.3 * 3, 'PLN'));
        $this->assertSame('99.90 PLN', Price::shown(99.9, 'PLN'));
    }
}