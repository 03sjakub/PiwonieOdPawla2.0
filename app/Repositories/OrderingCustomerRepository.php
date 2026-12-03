<?php

namespace App\Repositories;

use App\Core\BaseRepository;
use Config\Database;
use App\Entities\OrderingCustomer;

class OrderingCustomerRepository extends BaseRepository
{
    public function __construct(Database $database) {
        parent::__construct($database);
    }

    public function findByOrderId(int $orderId): ?OrderingCustomer {
        $row = $this->selectOne(
            "SELECT id, clientId, name, surname, email, country, city, street, 
                        houseNumber, apartmentNumber, zipCode, countryCode, phoneNumber, date, guestId
                    FROM `orderingcustomers` 
                    WHERE orderId = ?", [$orderId]);

        if(!$row) return null;

        return new OrderingCustomer($row);
    }

    public function findByCustomerId(int $customerId): ?OrderingCustomer {
        $row = $this->selectOne(
            "SELECT clientId, orderId, name, surname, guestId
                    FROM `orderingcustomers` 
                    WHERE id = ?", [$customerId]);

        if(!$row) return null;

        return new OrderingCustomer($row);
    }

    public function insertOrderingCustomer(OrderingCustomer $customer): int {
        $sql = "INSERT INTO orderingcustomers
            (clientId, orderId, name, surname, email, country, city, street, 
             houseNumber, apartmentNumber, zipCode, countryCode, phoneNumber, date, guestId)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        return $this->insertQuery($sql, $customer->toInsertArray());
    }

    public function updateById(OrderingCustomer $customer): bool {
        $sql = "UPDATE orderingcustomers SET
                clientId = ?, orderId = ?, name = ?, surname = ?, email = ?, country = ?, city = ?, street = ?, 
                houseNumber = ?, apartmentNumber = ?, zipCode = ?, countryCode = ?, phoneNumber = ?, date = ?, guestId = ?
            WHERE id = ?";

        return $this->updateQuery($sql, $customer->toUpdateArray());
    }
}