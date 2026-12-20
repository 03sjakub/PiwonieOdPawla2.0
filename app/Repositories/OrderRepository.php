<?php

namespace App\Repositories;

use App\Core\BaseRepository;
use App\Entities\Order;
use Config\Database;

class OrderRepository extends BaseRepository {
    public function __construct(Database $database) {
        parent::__construct($database);
    }

    public function findOneOrderById(int $id): ?Order {
        $row = $this->selectOne("SELECT * FROM `orders` WHERE id = ?", [$id]);

        if(!$row) return null;

        return new Order($row);
    }

    public function getAllOrdersByUserId(int $userId): array {
        $sql = "SELECT id, orderId, orderYear, orderDate, totalPrice, orderStatus, paymentStatus 
                FROM orders
                WHERE clientId = ? 
                ORDER BY orderDate DESC";

        $rows = $this->select($sql, [$userId]);

        $orders = [];

        foreach ($rows as $row) {
            $orders[] = new Order($row);
        }

        return $orders;
    }

    public function getNextOrderNumber(int $year): int {
        $sql = "
        SELECT COALESCE(MAX(orderId), 0) + 1 as nextId
        FROM orders
        WHERE orderYear = ?
        FOR UPDATE
    ";

        $row = $this->selectOne($sql, [$year]);

        return (int)$row['nextId'];
    }

    public function insertOrder(Order $order): int {
        $sql = "INSERT INTO orders
                (orderId, clientId, guestId, orderYear, deliveryCost, fullPrice, 
                 
                 totalPrice, currency, orderStatus, paymentStatus, paymentMethod, 
                 deliveryMethod, parcelPointCode, parcelPointName, orderDate, deposit, discount, endPrice, printed)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        return $this->insertQuery($sql, $order->toInsertArray());
    }

    public function updateOrderAmounts(float $discount, float $deposit, float $fullPrice, float $endPrice, int $id): bool {
        $sql = "
            UPDATE orders
            SET
                discount = ?,
                deposit = ?,
                fullPrice = ?,
                endPrice = ?
            WHERE id = ?
        ";

        return $this->updateQuery($sql, [$discount, $deposit, $fullPrice, $endPrice, $id]) > 0;
    }
    public function updateOrderStatus(int $id, string $status): bool
    {
        $sql = "
            UPDATE orders 
            SET orderStatus = ?
            WHERE id = ? AND orderStatus <> ?
        ";

        $affected = $this->updateQuery($sql, [$status, $id, $status]);

        return $affected > 0;
    }

    public function updateParcelPoint(int $id, string $code, string $name): bool {
        return $this->updateQuery(
                "UPDATE orders SET parcelPointCode = ?, parcelPointName = ? WHERE id = ? AND deliveryMethod = 'inpost'",
                [$code, $name, $id]
            ) > 0;
    }

    public function updatePaymentStatus(int $id, string $paymentStatus): bool {
        $sql = "
            UPDATE orders
            SET paymentStatus = ?
            WHERE id = ?
              AND paymentStatus <> ?
        ";

        return $this->updateQuery($sql, [$paymentStatus, $id, $paymentStatus]) > 0;
    }

    public function deleteOrderById(int $id): bool {
        $sql = "DELETE FROM orders WHERE id = ?";
        return $this->deleteQuery($sql, [$id]);
    }

    public function getAllOrders(array $filters): array {
        $query =
            "SELECT DISTINCT orders.id, orders.orderId, orders.orderYear, orders.orderDate, 
                orders.totalPrice, orders.orderStatus, orders.clientId, orders.guestId, 
                orders.paymentStatus, orders.paymentMethod, orders.deliveryMethod, orders.parcelPointCode, orders.currency,
                COALESCE(oc1.name, oc2.name) AS customerName,
                COALESCE(oc1.surname, oc2.surname) AS customerSurname
            FROM orders  
            LEFT JOIN orderingcustomers AS oc1 ON orders.id = oc1.orderId
			LEFT JOIN orderingcustomers AS oc2 ON orders.guestId = oc2.guestId
            WHERE 1=1";

    $params = [];

    if (!empty($filters['statusOrder'])) {
        $query .= " AND orders.orderStatus = ?";
        $params[] = $filters['statusOrder'];
    }

    if (!empty($filters['paymentMethod'])) {
        $query .= " AND orders.paymentMethod = ?";
        $params[] = $filters['paymentMethod'];
    }

    if (!empty($filters['deliveryMethod'])) {
        $query .= " AND orders.deliveryMethod = ?";
        $params[] = $filters['deliveryMethod'];
    }

    if (!empty($filters['statusPayment'])) {
        $query .= " AND orders.paymentStatus = ?";
        $params[] = $filters['statusPayment'];
    }

    if (!empty($filters['orderYear'])) {
        $query .= " AND orders.orderYear = ?";
        $params[] = $filters['orderYear'];
    }

    if (!empty($filters['search'])) {
        $search = '%' . $filters['search'] . '%';

        $query .= " AND (
                CAST(orders.orderId AS CHAR) LIKE ?
                OR oc1.name LIKE ?
                OR oc1.surname LIKE ?
                OR oc2.name LIKE ?
                OR oc2.surname LIKE ?
            )";

        $params = array_merge(
            $params,
            [
                $search,
                $search,
                $search,
                $search,
                $search
            ]
        );
    }

    $query .= " ORDER BY orders.orderDate ASC";

        return array_map(fn (array $row) => new Order($row), $this->select($query, $params));
}

    public function getOrderYears(): array {
        return array_map(
            fn (array $row) => (int) $row['orderYear'],
            $this->select("SELECT DISTINCT orderYear FROM orders ORDER BY orderYear DESC")
        );
    }

    public function lockOrder(int $orderId): ?array {
        return $this->selectOne("SELECT id, currency FROM orders WHERE id = ? FOR UPDATE", [$orderId]);
    }

    public function getCurrencyByOrderId(int $orderId): string {
        $row = $this->selectOne("SELECT currency FROM orders WHERE id = ?", [$orderId]);

        return $row['currency'] ?? '';
    }

    public function getPaidOrders(string $paymentStatus, int $printed): array {
        $result = $this->select("SELECT id FROM orders WHERE paymentStatus = ? AND printed = ?", [$paymentStatus, $printed]);
        return array_column($result, 'id');
    }

    public function getCashOnDeliveryOrders(int $printed): array {
        $result = $this->select("SELECT id FROM orders WHERE paymentMethod = 'cash_on_delivery' AND printed = ?", [$printed]);
        return array_column($result, 'id');
    }

    public function getMoneyInfo(array $filters): array
    {
        $includeDeliveryCost = $filters['includeDeliveryCost'] ?? false;
        $includeDiscount = $filters['includeDiscount'] ?? true;
        $column = $includeDeliveryCost ? 'fullPrice' : 'totalPrice';

        if ($includeDiscount) {
            $column .= ' - COALESCE(discount, 0)';
        }

        $query = "
            SELECT
                SUM($column) AS cashValue,
                SUM(COALESCE(discount, 0)) AS discountValue
            FROM orders
        ";

        $where = [];
        $params = [];

        if (!empty($filters['currency'])) {
            $where[] = "currency = ?";
            $params[] = $filters['currency'];
        }

        if (!empty($filters['paymentStatus'])) {
            $where[] = "paymentStatus = ?";
            $params[] = $filters['paymentStatus'];
        }

        if (!empty($filters['paymentMethod'])) {
            $where[] = "paymentMethod = ?";
            $params[] = $filters['paymentMethod'];
        }

        if (!empty($filters['orderYear'])) {
            $where[] = "orderYear = ?";
            $params[] = $filters['orderYear'];
        }

        if ($where) {
            $query .= " WHERE " . implode(" AND ", $where);
        }

        $result = $this->selectOne($query, $params);

        return [
            'cashValue' => (float) ($result['cashValue'] ?? 0),
            'discountValue' => (float) ($result['discountValue'] ?? 0)
        ];
    }
	
	public function updatePrintedStatus(array $ordersId): void
	{
	    if (empty($ordersId)) {
	        return;
	    }
	
	    $placeholders = implode(',', array_fill(0, count($ordersId), '?'));
	
	    $query = "UPDATE orders 
	              SET printed = 1 
	              WHERE id IN ($placeholders)";
	
	    $this->updateQuery($query, $ordersId);
	}

	public function updateOrderPrices(int $orderId, float $totalPrice): void
	{
	    $this->updateQuery(
	        "UPDATE orders
	         SET totalPrice = ?, fullPrice = ? + deliveryCost, endPrice = fullPrice - deposit - discount
	         WHERE id = ?",
	        [$totalPrice, $totalPrice, $orderId]
	    );
	}
}