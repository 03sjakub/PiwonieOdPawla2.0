<?php

namespace App\Entities;

use App\Core\BaseEntity;

class OrderItems extends BaseEntity
{
    public const JOINED_FIELDS = ['availableQuantity'];

    private int $id = 0;
    private int $orderId = 0;
    private int $peonyId = 0;
    private int $quantity = 0;
    private float $unitPrice = 0.0;
    private float $totalPrice = 0.0;
    private string $currency = '';
    private string $peonyName = '';
    private int $availableQuantity = 0;

    public function getId(): int { return $this->id; }
    public function getOrderId(): int { return $this->orderId; }
    public function getPeonyId(): int { return $this->peonyId; }
    public function getQuantity(): int { return $this->quantity; }
    public function getUnitPrice(): float { return $this->unitPrice; }
    public function getTotalPrice(): float { return $this->totalPrice; }
    public function getCurrency(): string { return $this->currency; }
    public function getPeonyName(): string { return $this->peonyName; }
    public function getAvailableQuantity(): int { return $this->availableQuantity; }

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