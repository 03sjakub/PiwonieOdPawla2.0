<?php

namespace App\Entities;

use App\Core\BaseEntity;

class Shipment extends BaseEntity
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_SENDING = 'sending';
    public const STATUS_SENT = 'sent';
    public const STATUS_ERROR = 'error';

    private int $id = 0;
    private int $orderId = 0;
    private string $carrier = '';
    private ?string $size = null;
    private string $status = self::STATUS_PENDING;
    private ?string $furgonetkaPackageId = null;
    private ?string $orderCommandUuid = null;
    private ?string $trackingNumber = null;
    private ?string $error = null;
    private ?\DateTime $createdAt = null;
    private ?\DateTime $updatedAt = null;

    public function getId(): int { return $this->id; }
    public function getOrderId(): int { return $this->orderId; }
    public function getCarrier(): string { return $this->carrier; }
    public function getSize(): ?string { return $this->size; }
    public function getStatus(): string { return $this->status; }
    public function getFurgonetkaPackageId(): ?string { return $this->furgonetkaPackageId; }
    public function getOrderCommandUuid(): ?string { return $this->orderCommandUuid; }
    public function getTrackingNumber(): ?string { return $this->trackingNumber; }
    public function getError(): ?string { return $this->error; }
    public function getCreatedAt(): ?\DateTime { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTime { return $this->updatedAt; }

    public function isSent(): bool
    {
        return $this->status === self::STATUS_SENT;
    }

    public function isSending(): bool
    {
        return $this->status === self::STATUS_SENDING;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function getTrackingUrl(): ?string
    {
        if ($this->trackingNumber === null || $this->trackingNumber === '' || $this->carrier !== 'inpost') {
            return null;
        }

        return 'https://inpost.pl/sledzenie-przesylek?number=' . rawurlencode($this->trackingNumber);
    }

    public static function sent(int $orderId, string $carrier, string $size, string $packageId, ?string $trackingNumber): self
    {
        return new self([
            'orderId' => $orderId,
            'carrier' => $carrier,
            'size' => $size,
            'status' => self::STATUS_SENT,
            'furgonetkaPackageId' => $packageId,
            'trackingNumber' => $trackingNumber,
            'error' => null,
        ]);
    }

    public static function created(int $orderId, string $carrier, string $size, string $packageId): self
    {
        return new self([
            'orderId' => $orderId,
            'carrier' => $carrier,
            'size' => $size,
            'status' => self::STATUS_SENDING,
            'furgonetkaPackageId' => $packageId,
            'error' => null,
        ]);
    }

    public static function failed(int $orderId, string $carrier, string $size, string $error, ?string $packageId = null, ?string $orderCommandUuid = null): self
    {
        return new self([
            'orderId' => $orderId,
            'carrier' => $carrier,
            'size' => $size,
            'status' => self::STATUS_ERROR,
            'furgonetkaPackageId' => $packageId,
            'orderCommandUuid' => $orderCommandUuid,
            'error' => mb_substr($error, 0, 255),
        ]);
    }

    public function toSaveArray(): array
    {
        return [
            $this->orderId,
            $this->carrier,
            $this->size,
            $this->status,
            $this->furgonetkaPackageId,
            $this->orderCommandUuid,
            $this->trackingNumber,
            $this->error,
        ];
    }
}