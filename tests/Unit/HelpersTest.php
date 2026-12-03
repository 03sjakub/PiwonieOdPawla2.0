<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HelpersTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('TEST_HELPER_VALUE');
    }

    public function testEnvReturnsValue(): void
    {
        putenv('TEST_HELPER_VALUE=abc');

        $this->assertSame('abc', env('TEST_HELPER_VALUE'));
    }

    public function testEnvReturnsDefaultWhenMissing(): void
    {
        $this->assertSame('default', env('TEST_HELPER_VALUE', 'default'));
    }

    public function testEnvReturnsDefaultWhenEmpty(): void
    {
        putenv('TEST_HELPER_VALUE=');

        $this->assertSame('default', env('TEST_HELPER_VALUE', 'default'));
    }

    public static function boolValues(): array
    {
        return [
            ['true', true],
            ['1', true],
            ['yes', true],
            ['on', true],
            ['false', false],
            ['0', false],
            ['no', false],
            ['off', false],
        ];
    }

    #[DataProvider('boolValues')]
    public function testEnvBool(string $value, bool $expected): void
    {
        putenv("TEST_HELPER_VALUE=$value");

        $this->assertSame($expected, env_bool('TEST_HELPER_VALUE'));
    }

    public function testEnvBoolReturnsDefaultWhenMissing(): void
    {
        $this->assertTrue(env_bool('TEST_HELPER_VALUE', true));
        $this->assertFalse(env_bool('TEST_HELPER_VALUE', false));
    }

    public function testBankAccountForPln(): void
    {
        $this->assertSame('82 1020 3176 0000 5902 0209 0777', bank_account('PLN'));
    }

    public function testBankAccountForEur(): void
    {
        $this->assertSame('PL08 1020 3176 0000 5102 0335 3695', bank_account('EUR'));
    }

    public function testBankAccountFallsBackToPln(): void
    {
        $this->assertSame(bank_account('PLN'), bank_account('USD'));
    }

    public function testUrlBuildsPathFromBaseUrl(): void
    {
        $this->assertSame(BASE_URL . '/zamow', url('zamow'));
        $this->assertSame(BASE_URL . '/zamow', url('/zamow'));
    }

    public function testUrlWithParamsEncodesQuery(): void
    {
        $this->assertSame(
            BASE_URL . '/szczegolyZamowienia?id=5&name=a+b',
            url_with_params('szczegolyZamowienia', ['id' => 5, 'name' => 'a b'])
        );
    }

    public function testUrlWithParamsWithoutParams(): void
    {
        $this->assertSame(BASE_URL . '/konto', url_with_params('konto'));
    }

    public function testAsset(): void
    {
        $this->assertSame(BASE_URL . '/Public/css/style.css', asset('/Public/css/style.css'));
    }
}
