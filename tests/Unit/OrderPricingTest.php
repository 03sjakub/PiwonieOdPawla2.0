<?php

namespace Tests\Unit;

use App\Controllers\OrderController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class OrderPricingTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    private function call(string $method): mixed
    {
        $reflection = new ReflectionClass(OrderController::class);
        $controller = $reflection->newInstanceWithoutConstructor();

        return $reflection->getMethod($method)->invoke($controller);
    }

    private function order(string $currency, string $country, string $delivery, string $payment): void
    {
        $_SESSION['user']['currency'] = $currency;
        $_SESSION['app']['dostawa']['country'] = $country;
        $_SESSION['app']['deliveryMethod'] = $delivery;
        $_SESSION['app']['paymentMethod'] = $payment;
        $_SESSION['app']['koszyk'] = [
            'items' => [],
            'totalPricePLN' => 100,
            'totalPriceEUR' => 25,
        ];
    }

    public static function deliveryCosts(): array
    {
        return [
            'DPD Poland PLN' => ['PLN', 'PL', 'dpd', 22],
            'DPD abroad PLN' => ['PLN', 'DE', 'dpd', 85],
            'DPD Poland EUR' => ['EUR', 'PL', 'dpd', 6],
            'DPD abroad EUR' => ['EUR', 'DE', 'dpd', 20],
            'InPost Poland PLN' => ['PLN', 'PL', 'inpost', 22],
            'personal pickup PLN' => ['PLN', 'PL', 'own_pickup', 0],
            'personal pickup EUR' => ['EUR', 'DE', 'own_pickup', 0],
        ];
    }

    #[DataProvider('deliveryCosts')]
    public function testDeliveryCost(string $currency, string $country, string $delivery, int $expected): void
    {
        $this->order($currency, $country, $delivery, 'bank_transfer');

        $this->assertSame($expected, $this->call('getDeliveryCost'));
    }

    public function testDeliveryCostIsZeroWithoutDeliveryData(): void
    {
        $this->assertSame(0, $this->call('getDeliveryCost'));
    }

    public static function additionalFees(): array
    {
        return [
            'cash on delivery DPD Poland PLN' => ['PLN', 'PL', 'dpd', 'cash_on_delivery', 8],
            'cash on delivery DPD Poland EUR' => ['EUR', 'PL', 'dpd', 'cash_on_delivery', 2],
            'cash on delivery DPD abroad' => ['PLN', 'DE', 'dpd', 'cash_on_delivery', 0],
            'cash on delivery InPost' => ['PLN', 'PL', 'inpost', 'cash_on_delivery', 0],
            'bank transfer DPD Poland' => ['PLN', 'PL', 'dpd', 'bank_transfer', 0],
        ];
    }

    #[DataProvider('additionalFees')]
    public function testCashOnDeliveryFee(string $currency, string $country, string $delivery, string $payment, int $expected): void
    {
        $this->order($currency, $country, $delivery, $payment);

        $this->assertSame($expected, $this->call('getAdditionalFee'));
    }

    public function testPricingInPln(): void
    {
        $this->order('PLN', 'PL', 'dpd', 'cash_on_delivery');

        $pricing = $this->call('calculatePricing');

        $this->assertSame('PLN', $pricing['currency']);
        $this->assertEquals(100, $pricing['productsPrice']);
        $this->assertSame(22, $pricing['deliveryCost']);
        $this->assertSame(8, $pricing['additionalFee']);
        $this->assertEquals(130, $pricing['fullPrice']);
    }

    public function testPricingInEur(): void
    {
        $this->order('EUR', 'DE', 'dpd', 'bank_transfer');

        $pricing = $this->call('calculatePricing');

        $this->assertSame('EUR', $pricing['currency']);
        $this->assertEquals(25, $pricing['productsPrice']);
        $this->assertSame(20, $pricing['deliveryCost']);
        $this->assertSame(0, $pricing['additionalFee']);
        $this->assertEquals(45, $pricing['fullPrice']);
    }

    public function testPersonalPickupCostsOnlyProducts(): void
    {
        $this->order('PLN', 'PL', 'own_pickup', 'bank_transfer');

        $pricing = $this->call('calculatePricing');

        $this->assertEquals(100, $pricing['fullPrice']);
    }
}
