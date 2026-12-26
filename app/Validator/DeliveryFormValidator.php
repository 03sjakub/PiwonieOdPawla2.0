<?php

namespace App\Validator;

class DeliveryFormValidator
{
    public const MAX_LENGTHS = [
        'name' => 50,
        'surname' => 50,
        'country' => 3,
        'street' => 100,
        'houseNumber' => 8,
        'apartmentNumber' => 8,
        'zipCode' => 9,
        'city' => 100,
        'email' => ClientValidator::EMAIL_MAX_LENGTH,
        'phoneNumber' => 15,
        'countryCode' => 4,
    ];

    public const DELIVERY_METHODS = ['own_pickup', 'dpd', 'inpost'];
    public const PAYMENT_METHODS = ['bank_transfer', 'cash_on_delivery'];
    public const PARCEL_POINT_CODE_MAX = 20;

    public const PARCEL_POINT_NAME_MAX = 150;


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

        if ($paymentMethod === 'cash_on_delivery' && $deliveryMethod === 'inpost') {
            return false;
        }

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

    public static function parcelPoint(mixed $code, mixed $name): ?array
    {
        if (!is_string($code) || !is_string($name)) {
            return null;
        }

        $code = strtoupper(trim($code));
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $name));

        if (!preg_match('/\A[A-Z0-9]{2,}(?:-[A-Z0-9]+)*\z/', $code) || strlen($code) > self::PARCEL_POINT_CODE_MAX) {
            return null;
        }

        if (mb_strlen($name) > self::PARCEL_POINT_NAME_MAX) {
            $name = mb_substr($name, 0, self::PARCEL_POINT_NAME_MAX);
        }

        return ['code' => $code, 'name' => $name];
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