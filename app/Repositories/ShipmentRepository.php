<?php

namespace App\Repositories;

use App\Core\BaseRepository;
use App\Entities\Shipment;
use Config\Database;

class ShipmentRepository extends BaseRepository
{
    public function __construct(Database $database)
    {
        parent::__construct($database);
    }

    public function findByOrderId(int $orderId): ?Shipment
    {
        $row = $this->selectOne("SELECT * FROM shipments WHERE orderId = ?", [$orderId]);

        return $row ? new Shipment($row) : null;
    }

    public function findByOrderIds(array $orderIds): array
    {
        $orderIds = array_values(array_unique(array_map('intval', $orderIds)));

        if (!$orderIds) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($orderIds), '?'));
        $shipments = [];

        foreach ($this->select("SELECT * FROM shipments WHERE orderId IN ($placeholders)", $orderIds) as $row) {
            $shipment = new Shipment($row);
            $shipments[$shipment->getOrderId()] = $shipment;
        }

        return $shipments;
    }

    public function saveSize(int $orderId, string $size): void
    {
        $this->insertQuery(
            "INSERT INTO shipments (orderId, carrier, size, status)
             VALUES (?, 'inpost', ?, 'pending')
             ON DUPLICATE KEY UPDATE size = IF(status = 'sent', size, VALUES(size))",
            [$orderId, $size],
            'is'
        );
    }

    public function save(Shipment $shipment): void
    {
        $this->insertQuery(
            "INSERT INTO shipments (orderId, carrier, size, status, furgonetkaPackageId, trackingNumber, error)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                carrier = VALUES(carrier),
                size = VALUES(size),
                status = VALUES(status),
                furgonetkaPackageId = VALUES(furgonetkaPackageId),
                trackingNumber = VALUES(trackingNumber),
                error = VALUES(error)",
            $shipment->toSaveArray(),
            'issssss'
        );
    }
}