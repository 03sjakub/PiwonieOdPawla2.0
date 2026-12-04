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

    public function deliveryCost(array $session): int
    {
        if (!isset(
            $session['app']['deliveryMethod'],
            $session['user']['currency'],
            $session['app']['dostawa']['country']
        )) {
            return 0;
        }

        $delivery = $session['app']['deliveryMethod'];
        $currency = $session['user']['currency'];
        $country = $session['app']['dostawa']['country'];

        if ($delivery === 'own_pickup') {
            return 0;
        }

        if ($currency === 'PLN') {
            return $country === 'PL' ? 22 : 85;
        }

        if ($currency === 'EUR') {
            return $country === 'PL' ? 6 : 20;
        }

        return 0;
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

        if (
            $session['app']['paymentMethod'] === 'cash_on_delivery' &&
            $session['app']['deliveryMethod'] === 'dpd' &&
            $session['app']['dostawa']['country'] === 'PL'
        ) {
            return $session['user']['currency'] === 'PLN' ? 8 : 2;
        }

        return 0;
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