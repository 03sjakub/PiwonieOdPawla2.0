<?php

namespace App\Repositories;

use App\Core\BaseRepository;
use Config\Database;
use App\Entities\OrderItems;

class OrderItemsRepository extends BaseRepository
{
    public function __construct(Database $database)
    {
        parent::__construct($database);
    }

    public function getOrderItemsByOrderId(int $orderId): array {
        return $this->select("SELECT peonyId, quantity, unitPrice, totalPrice, currency,peonyName FROM `orderitems` WHERE orderId = ? ORDER BY peonyName ASC", [$orderId]);
    }

    public function getQuantityForEachPeonyByOrderId(int $orderId, bool $forUpdate = false): array {
        return $this->select("SELECT peonyId, quantity, unitPrice FROM orderitems WHERE orderId = ?" . ($forUpdate ? " FOR UPDATE" : ""), [$orderId]);
    }

    public function insertItem(OrderItems $item): int {
        $sql = "INSERT INTO orderitems
            (orderId, peonyId, quantity, unitPrice, totalPrice, currency, peonyName)
            VALUES (?, ?, ?, ?, ?, ?, ?)";

        return $this->insertQuery($sql, $item->toInsertArray());
    }

    public function updateItem(int $orderId, int $peonyId, int $quantity, float $totalPrice): void {
        $this->updateQuery(
            "UPDATE orderitems 
                 SET quantity = ?, totalPrice = ? 
                 WHERE orderId = ? AND peonyId = ?",
            [$quantity, $totalPrice, $orderId, $peonyId]
        );
    }

    public function deleteItem(int $orderId, int $peonyId): void
    {
        $this->deleteQuery(
            "DELETE FROM orderitems WHERE orderId = ? AND peonyId = ?",
            [$orderId, $peonyId]
        );
    }

    public function getItemsWithProductData(int $orderId): array {
        $sql = "SELECT oi.id, oi.peonyId, 
                    oi.quantity, oi.unitPrice, 
                    oi.totalPrice, s.peonyName, 
                    s.quantity as availableQuantity 
                FROM orderitems oi
                JOIN storage s ON oi.peonyId = s.peonyId
                WHERE oi.orderId = ?
                ORDER BY s.peonyName ASC
            ";

        return $this->select($sql, [$orderId]);
    }

    public function exists(int $orderId, int $peonyId): bool
    {
        $row = $this->selectOne(
            "SELECT COUNT(*) AS cnt 
         FROM orderitems 
         WHERE orderId = ? AND peonyId = ?",
            [$orderId, $peonyId]
        );

        return ((int)$row['cnt']) > 0;
    }

    public function getTotalPrice(int $orderId): float
    {
        $row = $this->selectOne("SELECT COALESCE(SUM(totalPrice), 0) AS total FROM orderitems WHERE orderId = ?", [$orderId]);
        return (float)$row['total'];
    }

    public function updateOrderTotalPrice(int $orderId): float
    {
        $row = $this->selectOne("SELECT SUM(totalPrice) AS total FROM orderitems WHERE orderId = ?", [$orderId]);
        return (float)($row['total'] ?? 0.0);
    }

    public function getAllPeoniesOrderedPeoniesInYear(): array
    {
        return $this->select(
            "
        SELECT 
            oi.peonyName,
            SUM(oi.quantity) AS total_quantity
        FROM orderitems oi
            JOIN orders o 
                ON oi.orderId = o.id
        WHERE o.orderYear = YEAR(CURDATE()) - 2000
        GROUP BY oi.peonyName
        ORDER BY oi.peonyName ASC
        "
        );
    }

    public function getAllPeoniesPSDInYear(): array {
        return $this->select("
            SELECT 
                oi.peonyName, SUM(oi.quantity) AS packed_quantity 
            FROM orderitems oi 
                JOIN orders o 
                    ON oi.orderId = o.id 
            WHERE o.orderYear = YEAR(CURDATE()) - 2000 
            AND o.orderStatus 
            IN ('packed', 'shipped', 'delivered') 
            GROUP BY oi.peonyName;
    ");
    }
}