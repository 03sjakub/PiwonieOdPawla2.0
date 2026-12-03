<?php

namespace App\Managers;

use App\Entities\OrderingCustomer;
use App\Repositories\OrderingCustomerRepository;

class OrderingCustomerManager
{
    private OrderingCustomerRepository $orderingCustomerRepository;

    public function __construct(OrderingCustomerRepository $orderingCustomerRepository) {
        $this->orderingCustomerRepository = $orderingCustomerRepository;
    }

    public function getOrderingCustomerByOrderId(int $orderId): ?OrderingCustomer {
        return $this->orderingCustomerRepository->findByOrderId($orderId);
    }

    public function getOrderingCustomerByCustomerId(int $customerId): ?OrderingCustomer {
        return $this->orderingCustomerRepository->findByCustomerId($customerId);
    }

    public function updateOrderingCustomer(OrderingCustomer $orderingCustomer): bool {
        return $this->orderingCustomerRepository->updateById($orderingCustomer);
    }
}