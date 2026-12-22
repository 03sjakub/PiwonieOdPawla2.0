<?php

namespace Tests\Unit;

use App\Entities\Order;
use App\Validator\DeliveryFormValidator;
use PHPUnit\Framework\TestCase;

class ParcelPointTest extends TestCase
{
    public function testValidPointsAreNormalized(): void
    {
        $this->assertSame(['code' => 'KRA01M', 'name' => 'Kraków, ul. Długa 1'], DeliveryFormValidator::parcelPoint(' kra01m ', ' Kraków, ul. Długa 1 '));
        $this->assertSame(['code' => 'POP-WAW12', 'name' => ''], DeliveryFormValidator::parcelPoint('POP-WAW12', ''));
        $this->assertSame(['code' => 'WAW114M', 'name' => 'a b'], DeliveryFormValidator::parcelPoint('WAW114M', "a\nb"));
        $this->assertSame(DeliveryFormValidator::PARCEL_POINT_NAME_MAX, mb_strlen(DeliveryFormValidator::parcelPoint('WAW1', str_repeat('ż', 300))['name']));
    }

    public function testInvalidPointsAreRejected(): void
    {
        foreach (['', 'K', '<script>', 'WAW 01', 'WAW01M;DROP', '-WAW', 'WAW-', str_repeat('A', 21)] as $code) {
            $this->assertSame(null, DeliveryFormValidator::parcelPoint($code, 'x'));
        }

        $this->assertSame(null, DeliveryFormValidator::parcelPoint(['WAW01M'], 'x'));
        $this->assertSame(null, DeliveryFormValidator::parcelPoint('WAW01M', null));
    }

    public function testOrderLabel(): void
    {
        $order = new Order([]);
        $this->assertSame(null, $order->getParcelPointLabel());

        $order->setParcelPoint('KRA01M', 'Kraków, ul. Długa 1');
        $this->assertSame('KRA01M – Kraków, ul. Długa 1', $order->getParcelPointLabel());

        $order->setParcelPoint('KRA01M', 'KRA01M');
        $this->assertSame('KRA01M', $order->getParcelPointLabel());
    }
}