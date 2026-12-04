<?php

namespace App\Managers;

use App\Core\LanguageManager;
use App\Entities\Order;
use App\Entities\OrderingCustomer;
use App\Managers\CountryManager;

class MailDataManager
{
    private CountryManager $countryManager;
    private LanguageManager $languageManager;

    public function __construct(CountryManager $countryManager, LanguageManager $languageManager)
    {
        $this->countryManager = $countryManager;
        $this->languageManager = $languageManager;
    }

    public function toArray(Order $order, OrderingCustomer $orderingCustomer): array
    {
        return [
            'order' => [
                'orderId' => $order->getOrderId(),
                'clientId' => $order->getClientId(),
                'guestId' => $order->getGuestId(),
                'orderYear' => $order->getOrderYear(),
                'deliveryCost' => $order->getDeliveryCost(),
                'fullPrice' => $order->getFullPrice(),
                'totalPrice' => $order->getTotalPrice(),
                'currency' => $order->getCurrency(),
                'orderStatus' => $order->getOrderStatus(),
                'paymentStatus' => $order->getPaymentStatus(),
                'paymentMethod' => $order->getPaymentMethod(),
                'deliveryMethod' => $order->getDeliveryMethod(),
                'orderDate' => $order->getOrderDate()->format('Y-m-d H:i'),
                'deposit' => $order->getDeposit(),
                'discount' => $order->getDiscount(),
                'endPrice' => $order->getEndPrice()
            ],
            'orderingCustomer' => [
                'clientId' => $orderingCustomer->getId(),
                'orderId' => $orderingCustomer->getOrderId(),
                'name' => $orderingCustomer->getName(),
                'surname' => $orderingCustomer->getSurname(),
                'email' => $orderingCustomer->getEmail(),
                'country' => $orderingCustomer->getCountry(),
                'city' => $orderingCustomer->getCity(),
                'street' => $orderingCustomer->getStreet(),
                'houseNumber' => $orderingCustomer->getHouseNumber(),
                'apartmentNumber' => $orderingCustomer->getApartmentNumber(),
                'zipCode' => $orderingCustomer->getZipCode(),
                'countryCode' => $orderingCustomer->getCountryCode(),
                'phoneNumber' => $orderingCustomer->getPhoneNumber(),
                'guestId' => $orderingCustomer->getGuestId(),
            ]
        ];
    }

    public function buildComplexVariables(array $data): array
    {
        $order = $data['order'];
        $orderingCustomer = $data['orderingCustomer'];

        $lang = $this->countryManager->getDocumentLanguage($orderingCustomer['country']);

        $countryName = $this->countryManager->getCountryName(
            $orderingCustomer['country'],
            $lang
        );


        return [
            'customerName' => $orderingCustomer['name'] . " " . $orderingCustomer['surname'],
            'orderNumber' => $order['orderNumber'] ?? ($order['orderId'] . '/' . $order['orderYear']),
            'orderAmount' =>  $order['totalPrice'] . " " .$order['currency'],
            'deliveryAmount' =>  $order['deliveryCost']. " " .$order['currency'],
            'fullAmount' => $order['fullPrice'] . " " .$order['currency'],
            'fullPhoneNumber' => $orderingCustomer['countryCode'] . $orderingCustomer['phoneNumber'],
            'fullAddress' => $orderingCustomer['street']. " " . $orderingCustomer['houseNumber'] .
                (!empty($orderingCustomer['apartmentNumber']) ? "/" . $orderingCustomer['apartmentNumber'] : "") .
                ", " . $orderingCustomer['zipCode'] . " " . $orderingCustomer['city'] . " " . $countryName,

            'name' => $orderingCustomer['name'],
            'surname' => $orderingCustomer['surname'],
            'email' => $orderingCustomer['email'],

            'orderDate' => $order['orderDate'],
            'deposit' =>  $order['deposit'] ?? 0,
            'discount' =>  $order['discount'] ?? 0,
            'currency' => $order['currency'],
            'endPrice' => $order['endPrice'],
            'paymentMethod' => $order['paymentMethod'],
            'paymentStatus' => $order['paymentStatus'],
            'deliveryMethod' => $order['deliveryMethod'],

            'order' => $order,
            'customer' => $orderingCustomer
        ];
    }
}