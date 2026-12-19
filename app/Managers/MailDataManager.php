<?php

namespace App\Managers;

use App\Entities\Order;
use App\Entities\OrderingCustomer;
use App\Managers\CountryManager;

class MailDataManager
{
    private CountryManager $countryManager;

    public function __construct(CountryManager $countryManager)
    {
        $this->countryManager = $countryManager;
    }

    public function buildComplexVariables(Order $order, OrderingCustomer $customer): array
    {
        $lang = $this->countryManager->getDocumentLanguage($customer->getCountry());
        $countryName = $this->countryManager->getCountryName($customer->getCountry(), $lang);
        $currency = $order->getCurrency();

        return [
            'customerName' => $customer->getName() . ' ' . $customer->getSurname(),
            'orderNumber' => $order->getOrderNumber(),
            'orderAmount' => number_format($order->getTotalPrice(), 2, '.', '') . ' ' . $currency,
            'deliveryAmount' => number_format($order->getDeliveryCost(), 2, '.', '') . ' ' . $currency,
            'fullAmount' => number_format($order->getFullPrice(), 2, '.', '') . ' ' . $currency,
            'fullPhoneNumber' => $customer->getCountryCode() . $customer->getPhoneNumber(),
            'fullAddress' => $customer->getStreet() . ' ' . $customer->getHouseNumber() .
                ($customer->getApartmentNumber() ? '/' . $customer->getApartmentNumber() : '') .
                ', ' . $customer->getZipCode() . ' ' . $customer->getCity() . ' ' . $countryName,
            'name' => $customer->getName(),
            'surname' => $customer->getSurname(),
            'email' => $customer->getEmail(),
            'orderDate' => $order->getOrderDate()?->format('Y-m-d H:i') ?? '',
            'deposit' => $order->getDeposit(),
            'discount' => $order->getDiscount(),
            'currency' => $currency,
            'endPrice' => $order->getEndPrice(),
            'paymentMethod' => $order->getPaymentMethod(),
            'paymentStatus' => $order->getPaymentStatus(),
            'deliveryMethod' => $order->getDeliveryMethod(),
            'parcelPoint' => $order->getParcelPointLabel() ?? '',
        ];
    }
}