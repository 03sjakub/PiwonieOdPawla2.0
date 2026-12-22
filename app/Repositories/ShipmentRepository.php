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
             ON DUPLICATE KEY UPDATE size = IF(status IN ('sent', 'sending'), size, VALUES(size))",
            [$orderId, $size],
            'is'
        );
    }

    public function save(Shipment $shipment): void
    {
        $this->insertQuery(
            "INSERT INTO shipments (orderId, carrier, size, status, furgonetkaPackageId, orderCommandUuid, trackingNumber, error)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                carrier = VALUES(carrier),
                size = VALUES(size),
                status = VALUES(status),
                furgonetkaPackageId = VALUES(furgonetkaPackageId),
                orderCommandUuid = VALUES(orderCommandUuid),
                trackingNumber = VALUES(trackingNumber),
                error = VALUES(error)",
            $shipment->toSaveArray(),
            'isssssss'
        );
    }

    public function claim(int $orderId, string $size, int $staleSeconds): bool
    {
        $this->updateQuery(
            "INSERT IGNORE INTO shipments (orderId, carrier, size, status) VALUES (?, 'inpost', ?, 'pending')",
            [$orderId, $size],
            'is'
        );

        return $this->updateQuery(
                "UPDATE shipments
             SET status = 'sending', size = ?, error = NULL, updatedAt = NOW()
             WHERE orderId = ?
               AND (status IN ('pending', 'error') OR (status = 'sending' AND updatedAt < NOW() - INTERVAL ? SECOND))",
                [$size, $orderId, $staleSeconds],
                'sii'
            ) > 0;
    }

    public function setOrderCommand(int $orderId, string $uuid): void
    {
        $this->updateQuery(
            "UPDATE shipments SET orderCommandUuid = ? WHERE orderId = ? AND status = 'sending'",
            [$uuid, $orderId],
            'si'
        );
    }

    public function releaseClaim(int $orderId, string $error): void
    {
        $this->updateQuery(
            "UPDATE shipments SET status = 'error', error = ? WHERE orderId = ? AND status = 'sending'",
            [$error, $orderId],
            'si'
        );
    }
}