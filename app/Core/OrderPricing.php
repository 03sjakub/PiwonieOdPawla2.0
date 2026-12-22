<?php

namespace App\Core;

class OrderPricing
{
    public function calculate(array $session): array
    {
        $currency = ($session['user']['currency'] ?? 'PLN') === 'EUR' ? 'EUR' : 'PLN';
        $cart = $session['app']['koszyk'] ?? [];

        $productsPrice = $currency === 'PLN'
            ? ($cart['totalPricePLN'] ?? 0)
            : ($cart['totalPriceEUR'] ?? 0);

        $deliveryCost = $this->deliveryCost($session);
        $additionalFee = $this->additionalFee($session);

        return [
            'currency' => $currency,
            'productsPrice' => $productsPrice,
            'deliveryCost' => $deliveryCost,
            'additionalFee' => $additionalFee,
            'fullPrice' => $productsPrice + $deliveryCost + $additionalFee
        ];
    }

    public const DELIVERY_PRICES = [
        'dpd' => [
            'PL' => ['PLN' => 22, 'EUR' => 5],
            'abroad' => ['PLN' => 85, 'EUR' => 20],
        ],
        'inpost' => [
            'PL' => ['PLN' => 22, 'EUR' => 5],
        ],
        'own_pickup' => [
            'PL' => ['PLN' => 0, 'EUR' => 0],
            'abroad' => ['PLN' => 0, 'EUR' => 0],
        ],
    ];

    public const CASH_ON_DELIVERY_FEE = ['PLN' => 8, 'EUR' => 2];

    public static function deliveryPrice(string $deliveryMethod, string $country, string $currency): ?int
    {
        $zone = $country === 'PL' ? 'PL' : 'abroad';

        return self::DELIVERY_PRICES[$deliveryMethod][$zone][$currency] ?? null;
    }

    public static function cashOnDeliveryFee(string $deliveryMethod, string $country, string $currency): int
    {
        if ($deliveryMethod !== 'dpd' || $country !== 'PL') {
            return 0;
        }

        return self::CASH_ON_DELIVERY_FEE[$currency] ?? 0;
    }

    public static function pricesForForm(string $currency): array
    {
        $currency = $currency === 'EUR' ? 'EUR' : 'PLN';
        $prices = [];

        foreach (self::DELIVERY_PRICES as $method => $zones) {
            foreach ($zones as $zone => $amounts) {
                $prices[$method][$zone] = $amounts[$currency];
            }
        }

        return [
            'currency' => $currency,
            'symbol' => $currency === 'EUR' ? '€' : 'zł',
            'delivery' => $prices,
            'cashOnDelivery' => self::CASH_ON_DELIVERY_FEE[$currency],
        ];
    }

    public static function format(int $amount, string $currency, bool $signed = false): string
    {
        return ($signed && $amount > 0 ? '+' : '') . $amount . ' ' . ($currency === 'EUR' ? '€' : 'zł');
    }

    public function deliveryCost(array $session): int
    {
        if (!isset(
            $session['app']['deliveryMethod'],
            $session['user']['currency'],
            $session['app']['dostawa']['country']
        )) {
            return 0;
        }

        return self::deliveryPrice(
            (string) $session['app']['deliveryMethod'],
            (string) $session['app']['dostawa']['country'],
            $session['user']['currency'] === 'EUR' ? 'EUR' : 'PLN'
        ) ?? 0;
    }

    public function additionalFee(array $session): int
    {
        if (!isset(
            $session['app']['paymentMethod'],
            $session['app']['deliveryMethod'],
            $session['app']['dostawa']['country'],
            $session['user']['currency']
        )) {
            return 0;
        }

        if ($session['app']['paymentMethod'] !== 'cash_on_delivery') {
            return 0;
        }

        return self::cashOnDeliveryFee(
            (string) $session['app']['deliveryMethod'],
            (string) $session['app']['dostawa']['country'],
            $session['user']['currency'] === 'EUR' ? 'EUR' : 'PLN'
        );
    }

    public function storeInSession(array $pricing): void
    {
        $_SESSION['app']['deliveryCost'] = $pricing['deliveryCost'] + $pricing['additionalFee'];
        $_SESSION['app']['totalProductsPrice'] = $pricing['productsPrice'];

        unset($_SESSION['app']['fullPricePLN'], $_SESSION['app']['fullPriceEUR']);

        if ($pricing['currency'] === 'PLN') {
            $_SESSION['app']['fullPricePLN'] = $pricing['fullPrice'];
        } else {
            $_SESSION['app']['fullPriceEUR'] = $pricing['fullPrice'];
        }
    }
}