<?php

namespace App\Validator;

class DeliveryFormValidator
{
    public const MAX_LENGTHS = [
        'name' => 25,
        'surname' => 25,
        'country' => 3,
        'street' => 100,
        'houseNumber' => 8,
        'apartmentNumber' => 8,
        'zipCode' => 9,
        'city' => 100,
        'email' => 40,
        'phoneNumber' => 15,
        'countryCode' => 4,
    ];

    public const DELIVERY_METHODS = ['own_pickup', 'dpd', 'inpost'];

    public const PAYMENT_METHODS = ['bank_transfer', 'cash_on_delivery'];

    public static function isValid(array $data, string $deliveryMethod, string $paymentMethod): bool
    {
        if (!in_array($deliveryMethod, self::DELIVERY_METHODS, true)) {
            return false;
        }

        if (!in_array($paymentMethod, self::PAYMENT_METHODS, true)) {
            return false;
        }

        foreach (self::MAX_LENGTHS as $field => $max) {
            if (!isset($data[$field]) || !is_string($data[$field]) || mb_strlen($data[$field]) > $max) {
                return false;
            }
        }

        foreach (['zipCode', 'phoneNumber', 'country', 'countryCode'] as $field) {
            if ($data[$field] === '') {
                return false;
            }
        }

        $countries = self::countries();
        $country = $countries[$data['country']] ?? null;

        if (!$country) {
            return false;
        }

        $options = $country['delivery'] ?? [];
        $requiredOption = match ($deliveryMethod) {
            'own_pickup' => 'pickup',
            'inpost' => 'inpost',
            default => null,
        };

        if ($requiredOption !== null && ($options[$requiredOption] ?? false) !== true) {
            return false;
        }

        if ($paymentMethod === 'cash_on_delivery' && ($options['cashOnDelivery'] ?? false) !== true) {
            return false;
        }

        $zipRegex = $country['postalCode']['regex'] ?? null;

        if ($zipRegex && !preg_match('/' . str_replace('/', '\\/', $zipRegex) . '/u', $data['zipCode'])) {
            return false;
        }

        if (!preg_match('/^\+?\d{1,4}$/', $data['countryCode'])) {
            return false;
        }

        if (!preg_match('/^[\d\s-]{4,15}$/', $data['phoneNumber'])) {
            return false;
        }

        $validator = new ClientValidator('update');

        return $validator->validate($data);
    }

    private static function countries(): array
    {
        static $countries = null;

        if ($countries === null) {
            $json = file_get_contents(__DIR__ . '/../../Public/data/countries.json');
            $countries = json_decode($json ?: '[]', true) ?: [];
        }

        return $countries;
    }
}