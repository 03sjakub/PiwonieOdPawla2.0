<?php

namespace Tests\Unit;

use App\Validator\DeliveryFormValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DeliveryFormValidatorTest extends TestCase
{
    private function validData(): array
    {
        return [
            'name' => 'Jan',
            'surname' => 'Kowalski',
            'country' => 'PL',
            'street' => 'Lipowa',
            'houseNumber' => '12A',
            'apartmentNumber' => '3',
            'zipCode' => '20-001',
            'city' => 'Lublin',
            'email' => 'jan@example.com',
            'phoneNumber' => '600700800',
            'countryCode' => '+48',
        ];
    }

    public function testValidFormPasses(): void
    {
        $this->assertTrue(DeliveryFormValidator::isValid($this->validData(), 'dpd', 'bank_transfer'));
    }

    public static function methods(): array
    {
        return [
            'personal pickup' => ['own_pickup', 'bank_transfer', true],
            'dpd cash on delivery in Poland' => ['dpd', 'cash_on_delivery', true],
            'inpost with bank transfer in Poland' => ['inpost', 'bank_transfer', true],
            'inpost cannot be paid on delivery' => ['inpost', 'cash_on_delivery', false],
            'unknown delivery' => ['drone', 'bank_transfer', false],
            'empty delivery' => ['', 'bank_transfer', false],
            'unknown payment' => ['dpd', 'bitcoin', false],
            'polish legacy payment name' => ['dpd', 'pobranie', false],
        ];
    }

    #[DataProvider('methods')]
    public function testDeliveryAndPaymentMethods(string $delivery, string $payment, bool $expected): void
    {
        $this->assertSame($expected, DeliveryFormValidator::isValid($this->validData(), $delivery, $payment));
    }

    public static function invalidFields(): array
    {
        return [
            'house number longer than database column' => ['houseNumber', '123456789'],
            'apartment number longer than database column' => ['apartmentNumber', '123456789'],
            'email longer than database column' => ['email', str_repeat('a', 60) . '@' . str_repeat('b', 40) . '.com'],
            'unknown country' => ['country', 'US'],
            'country lowercase' => ['country', 'pl'],
            'polish zip code in wrong format' => ['zipCode', '20001'],
            'empty zip code' => ['zipCode', ''],
            'phone with letters' => ['phoneNumber', '600abc800'],
            'phone too short' => ['phoneNumber', '123'],
            'empty phone' => ['phoneNumber', ''],
            'country code with letters' => ['countryCode', '+4a'],
            'name longer than database column' => ['name', str_repeat('a', 51)],
            'invalid email' => ['email', 'jan@'],
        ];
    }

    #[DataProvider('invalidFields')]
    public function testInvalidFieldIsRejected(string $field, string $value): void
    {
        $data = $this->validData();
        $data[$field] = $value;

        $this->assertFalse(DeliveryFormValidator::isValid($data, 'dpd', 'bank_transfer'));
    }

    public function testMissingFieldIsRejected(): void
    {
        $data = $this->validData();
        unset($data['city']);

        $this->assertFalse(DeliveryFormValidator::isValid($data, 'dpd', 'bank_transfer'));
    }

    public static function foreignZipCodes(): array
    {
        return [
            'Germany' => ['DE', '10115', true],
            'Netherlands with space' => ['NL', '1012 AB', true],
            'Ireland' => ['IE', 'D02 X285', true],
            'Lithuania with prefix' => ['LT', 'LT-01100', true],
            'Germany too short' => ['DE', '1011', false],
        ];
    }

    #[DataProvider('foreignZipCodes')]
    public function testZipCodeFollowsCountryFormat(string $country, string $zip, bool $expected): void
    {
        $data = $this->validData();
        $data['country'] = $country;
        $data['zipCode'] = $zip;

        $this->assertSame($expected, DeliveryFormValidator::isValid($data, 'dpd', 'bank_transfer'));
    }

    public function testOptionalFieldsCanBeEmpty(): void
    {
        $data = $this->validData();
        $data['street'] = '';
        $data['apartmentNumber'] = '';

        $this->assertTrue(DeliveryFormValidator::isValid($data, 'own_pickup', 'bank_transfer'));
    }

    public static function foreignOptions(): array
    {
        return [
            'personal pickup abroad' => ['own_pickup', 'bank_transfer', false],
            'cash on delivery abroad' => ['dpd', 'cash_on_delivery', false],
            'courier with transfer abroad' => ['dpd', 'bank_transfer', true],
        ];
    }

    #[DataProvider('foreignOptions')]
    public function testCountryDeliveryOptionsAreEnforced(string $delivery, string $payment, bool $expected): void
    {
        $data = $this->validData();
        $data['country'] = 'DE';
        $data['zipCode'] = '10115';
        $data['countryCode'] = '+49';

        $this->assertSame($expected, DeliveryFormValidator::isValid($data, $delivery, $payment));
    }
}