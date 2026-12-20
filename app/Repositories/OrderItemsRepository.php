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

    private static function toEntities(array $rows): array {
        return array_map(fn (array $row) => new OrderItems($row), $rows);
    }

    public function getOrderItemsByOrderId(int $orderId): array {
        return self::toEntities($this->select("SELECT * FROM `orderitems` WHERE orderId = ? ORDER BY peonyName ASC", [$orderId]));
    }

    public function getQuantityForEachPeonyByOrderId(int $orderId, bool $forUpdate = false): array {
        return self::toEntities($this->select("SELECT * FROM orderitems WHERE orderId = ?" . ($forUpdate ? " FOR UPDATE" : ""), [$orderId]));
    }

    public function getRootCounts(array $orderIds): array {
        $orderIds = array_values(array_unique(array_map('intval', $orderIds)));

        if (!$orderIds) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($orderIds), '?'));
        $counts = [];

        foreach ($this->select("SELECT orderId, SUM(quantity) AS roots FROM orderitems WHERE orderId IN ($placeholders) GROUP BY orderId", $orderIds) as $row) {
            $counts[(int) $row['orderId']] = (int) $row['roots'];
        }

        return $counts;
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
        $sql = "SELECT oi.*, s.peonyName, 
                    s.quantity as availableQuantity 
                FROM orderitems oi
                JOIN storage s ON oi.peonyId = s.peonyId
                WHERE oi.orderId = ?
                ORDER BY s.peonyName ASC
            ";

        return self::toEntities($this->select($sql, [$orderId]));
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

    public function getDiggingTotals(?int $orderYear): array
    {
        $sql = "
            SELECT
                oi.peonyId,
                MAX(oi.peonyName) AS peonyName,
                SUM(oi.quantity) AS ordered,
                SUM(CASE WHEN o.orderStatus IN ('packed', 'shipped', 'delivered') THEN oi.quantity ELSE 0 END) AS packed
            FROM orderitems oi
                JOIN orders o ON oi.orderId = o.id
            " . ($orderYear !== null ? "WHERE o.orderYear = ?" : "") . "
            GROUP BY oi.peonyId
        ";

        return $this->select($sql, $orderYear !== null ? [$orderYear] : []);
    }
}