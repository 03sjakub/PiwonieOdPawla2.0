<?php

namespace Tests\Unit;

use App\Core\OrderPricing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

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
        return (new OrderPricing())->$method($_SESSION);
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
            'DPD Poland PLN' => ['PLN', 'PL', 'dpd', 20],
            'DPD abroad PLN' => ['PLN', 'DE', 'dpd', 85],
            'DPD Poland EUR' => ['EUR', 'PL', 'dpd', 5],
            'DPD abroad EUR' => ['EUR', 'DE', 'dpd', 20],
            'InPost Poland PLN' => ['PLN', 'PL', 'inpost', 22],
            'InPost Poland EUR' => ['EUR', 'PL', 'inpost', 5],
            'InPost abroad is not priced' => ['PLN', 'DE', 'inpost', 0],
            'unknown delivery is not priced' => ['PLN', 'PL', 'drone', 0],
            'personal pickup PLN' => ['PLN', 'PL', 'own_pickup', 0],
            'personal pickup EUR' => ['EUR', 'DE', 'own_pickup', 0],
        ];
    }

    #[DataProvider('deliveryCosts')]
    public function testDeliveryCost(string $currency, string $country, string $delivery, int $expected): void
    {
        $this->order($currency, $country, $delivery, 'bank_transfer');

        $this->assertSame($expected, $this->call('deliveryCost'));
    }

    public function testDeliveryCostIsZeroWithoutDeliveryData(): void
    {
        $this->assertSame(0, $this->call('deliveryCost'));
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

        $this->assertSame($expected, $this->call('additionalFee'));
    }

    public function testPricingInPln(): void
    {
        $this->order('PLN', 'PL', 'dpd', 'cash_on_delivery');

        $pricing = $this->call('calculate');

        $this->assertSame('PLN', $pricing['currency']);
        $this->assertEquals(100, $pricing['productsPrice']);
        $this->assertSame(20, $pricing['deliveryCost']);
        $this->assertSame(8, $pricing['additionalFee']);
        $this->assertEquals(128, $pricing['fullPrice']);
    }

    public function testPricingInEur(): void
    {
        $this->order('EUR', 'DE', 'dpd', 'bank_transfer');

        $pricing = $this->call('calculate');

        $this->assertSame('EUR', $pricing['currency']);
        $this->assertEquals(25, $pricing['productsPrice']);
        $this->assertSame(20, $pricing['deliveryCost']);
        $this->assertSame(0, $pricing['additionalFee']);
        $this->assertEquals(45, $pricing['fullPrice']);
    }

    public function testDpdCashOnDeliveryInPolandCostsSevenEuro(): void
    {
        $this->order('EUR', 'PL', 'dpd', 'cash_on_delivery');

        $pricing = $this->call('calculate');

        $this->assertSame(7, $pricing['deliveryCost'] + $pricing['additionalFee']);
    }

    public function testFormPricesMatchServerPrices(): void
    {
        $pln = OrderPricing::pricesForForm('PLN');
        $eur = OrderPricing::pricesForForm('EUR');

        $this->assertSame([20, 85, 22, 8, 'zł'], [$pln['delivery']['dpd']['PL'], $pln['delivery']['dpd']['abroad'], $pln['delivery']['inpost']['PL'], $pln['cashOnDelivery'], $pln['symbol']]);
        $this->assertSame([5, 20, 5, 2, '€'], [$eur['delivery']['dpd']['PL'], $eur['delivery']['dpd']['abroad'], $eur['delivery']['inpost']['PL'], $eur['cashOnDelivery'], $eur['symbol']]);
        $this->assertSame('+8 zł', OrderPricing::format(8, 'PLN', true));
        $this->assertSame('0 €', OrderPricing::format(0, 'EUR', true));
    }

    public function testPersonalPickupCostsOnlyProducts(): void
    {
        $this->order('PLN', 'PL', 'own_pickup', 'bank_transfer');

        $pricing = $this->call('calculate');

        $this->assertEquals(100, $pricing['fullPrice']);
    }

    public function testStoreInSessionKeepsOnlyCurrentCurrencyTotal(): void
    {
        $_SESSION['app']['fullPricePLN'] = 999;

        (new OrderPricing())->storeInSession([
            'currency' => 'EUR',
            'productsPrice' => 25,
            'deliveryCost' => 6,
            'additionalFee' => 2,
            'fullPrice' => 33,
        ]);

        $this->assertArrayNotHasKey('fullPricePLN', $_SESSION['app']);
        $this->assertSame(33, $_SESSION['app']['fullPriceEUR']);
        $this->assertSame(8, $_SESSION['app']['deliveryCost']);
        $this->assertSame(25, $_SESSION['app']['totalProductsPrice']);
    }
}