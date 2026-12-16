<?php

namespace Tests\Unit;

use App\Entities\Order;
use App\Entities\OrderingCustomer;
use App\Managers\CountryManager;
use App\Managers\MailDataManager;
use PHPUnit\Framework\TestCase;

class MailDataManagerTest extends TestCase
{
    public function testBuildsMailVariablesFromEntities(): void
    {
        $order = new Order([
            'orderId' => 7,
            'orderYear' => 27,
            'totalPrice' => '150',
            'deliveryCost' => '20.5',
            'fullPrice' => '170.5',
            'endPrice' => '170.5',
            'currency' => 'PLN',
            'orderDate' => '2026-12-16 10:15:00',
            'paymentMethod' => 'bank_transfer',
            'paymentStatus' => 'unpaid',
            'deliveryMethod' => 'courier',
        ]);

        $customer = new OrderingCustomer([
            'name' => 'Anna',
            'surname' => 'Nowak',
            'email' => 'anna@example.test',
            'country' => 'PL',
            'city' => 'Kraków',
            'street' => 'Lipowa',
            'houseNumber' => '5',
            'apartmentNumber' => '2',
            'zipCode' => '30-001',
            'countryCode' => '+48',
            'phoneNumber' => '600700800',
            'date' => '2026-12-16 10:15:00',
        ]);

        $data = (new MailDataManager(new CountryManager()))->buildComplexVariables($order, $customer);

        $this->assertSame('Anna Nowak', $data['customerName']);
        $this->assertSame('7/27', $data['orderNumber']);
        $this->assertSame('150.00 PLN', $data['orderAmount']);
        $this->assertSame('20.50 PLN', $data['deliveryAmount']);
        $this->assertSame('170.50 PLN', $data['fullAmount']);
        $this->assertSame('+48600700800', $data['fullPhoneNumber']);
        $this->assertSame('2026-12-16 10:15', $data['orderDate']);
        $this->assertSame(true, str_starts_with($data['fullAddress'], 'Lipowa 5/2, 30-001 Kraków '));
    }
}