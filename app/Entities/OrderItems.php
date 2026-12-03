<?php

namespace App\Entities;

use App\Core\BaseEntity;

class OrderItems extends BaseEntity
{
    private int $id;
    private int $orderId;
    private int $peonyId;
    private int $quantity;
    private float $unitPrice;
    private float $totalPrice;
    private string $currency;
    private string $peonyName;

    public function getId(): int { return $this->id; }
    public function getOrderId(): int { return $this->orderId; }
    public function getPeonyId(): int { return $this->peonyId; }
    public function getQuantity(): int { return $this->quantity; }
    public function getUnitPrice(): float { return $this->unitPrice; }
    public function getTotalPrice(): float { return $this->totalPrice; }
    public function getCurrency(): string { return $this->currency; }
    public function getPeonyName(): string { return $this->peonyName; }

    public function setOrderId(int $orderId): void { $this->orderId = $orderId; }
    public function setPeonyId(int $peonyId): void { $this->peonyId = $peonyId; }
    public function setQuantity(int $quantity): void { $this->quantity = $quantity; }
    public function setUnitPrice(float $unitPrice): void { $this->unitPrice = $unitPrice; }
    public function setTotalPrice(float $totalPrice): void { $this->totalPrice = $totalPrice; }
    public function setCurrency(string $currency): void { $this->currency = $currency; }
    public function setPeonyName(string $peonyName): void { $this->peonyName = $peonyName; }

    public function toInsertArray(): array {
        return [
            $this->getOrderId(),
            $this->getPeonyId(),
            $this->getQuantity(),
            $this->getUnitPrice(),
            $this->getTotalPrice(),
            $this->getCurrency(),
            $this->getPeonyName(),
        ];
    }

    public function toUpdateArray(): array {
        return [
            $this->getOrderId(),
            $this->getPeonyId(),
            $this->getQuantity(),
            $this->getUnitPrice(),
            $this->getTotalPrice(),
            $this->getCurrency(),
            $this->getPeonyName(),
            $this->getId()
        ];
    }
}