<?php

namespace App\Entities;

use App\Core\BaseEntity;
use Entities\DateTime;

class Order extends BaseEntity{
    public const JOINED_FIELDS = ['customerName', 'customerSurname'];

    private int $id = 0;
    private int $orderId = 0;
    private ?int $clientId = null;
    private ?string $guestId = null;
    private int $orderYear = 0;
    private float $deliveryCost = 0.0;
    private float $fullPrice = 0.0;
    private float $totalPrice = 0.0;
    private string $currency = '';
    private string $orderStatus = '';
    private string $paymentStatus = '';
    private string $paymentMethod = '';
    private string $deliveryMethod = '';
    private ?string $parcelPointCode = null;
    private ?string $parcelPointName = null;
    private ?\DateTime $orderDate = null;
    private float $deposit = 0.0;
    private float $discount = 0.0;
    private float $endPrice = 0.0;
    private bool $printed = false;
    private ?string $customerName = null;
    private ?string $customerSurname = null;

    public function getId(): int { return $this->id; }
    public function getOrderId(): int { return $this->orderId; }
    public function getClientId(): ?int { return $this->clientId; }
    public function getGuestId(): ?string { return $this->guestId; }
    public function getOrderYear(): int { return $this->orderYear; }
    public function getDeliveryCost(): float { return $this->deliveryCost; }
    public function getFullPrice(): float { return $this->fullPrice; }
    public function getTotalPrice(): float { return $this->totalPrice; }
    public function getCurrency(): string { return $this->currency; }
    public function getOrderStatus(): string { return $this->orderStatus; }
    public function getPaymentStatus(): string { return $this->paymentStatus; }
    public function getPaymentMethod(): string { return $this->paymentMethod; }
    public function getDeliveryMethod(): string { return $this->deliveryMethod; }
    public function getParcelPointCode(): ?string { return $this->parcelPointCode; }
    public function getParcelPointName(): ?string { return $this->parcelPointName; }
    public function getParcelPointLabel(): ?string
    {
        if ($this->parcelPointCode === null || $this->parcelPointCode === '') {
            return null;
        }

        $name = (string) $this->parcelPointName;

        return $this->parcelPointCode . ($name !== '' && $name !== $this->parcelPointCode ? ' – ' . $name : '');
    }
    public function getOrderDate(): ?\DateTime { return $this->orderDate; }
    public function getOrderNumber(): string { return $this->orderId . '/' . $this->orderYear; }
    public function getCustomerName(): ?string { return $this->customerName; }
    public function getCustomerSurname(): ?string { return $this->customerSurname; }
    public function getDeposit(): float { return $this->deposit; }
    public function getDiscount(): float { return $this->discount; }
    public function getEndPrice(): float { return $this->endPrice; }
	public function getPrinted(): bool { return $this->printed; }

    public function setOrderId(int $orderId): void { $this->orderId = $orderId; }
    public function setClientId(?int $clientId): void { $this->clientId = $clientId; }
    public function setGuestId(?string $guestId): void { $this->guestId = $guestId; }
    public function setOrderYear(int $orderYear): void { $this->orderYear = $orderYear; }
    public function setDeliveryCost(float $deliveryCost): void { $this->deliveryCost = $deliveryCost; }
    public function setFullPrice(float $fullPrice): void { $this->fullPrice = $fullPrice; }
    public function setTotalPrice(float $totalPrice): void { $this->totalPrice = $totalPrice; }
    public function setCurrency(string $currency): void { $this->currency = $currency; }
    public function setOrderStatus(string $orderStatus): void { $this->orderStatus = $orderStatus; }
    public function setPaymentStatus(string $paymentStatus): void { $this->paymentStatus = $paymentStatus; }
    public function setPaymentMethod(string $paymentMethod): void { $this->paymentMethod = $paymentMethod; }
    public function setDeliveryMethod(string $deliveryMethod): void { $this->deliveryMethod = $deliveryMethod; }
    public function setParcelPoint(?string $code, ?string $name): void { $this->parcelPointCode = $code; $this->parcelPointName = $name; }
    public function setOrderDate(\DateTime $orderDate): void { $this->orderDate = $orderDate; }
    public function setDeposit(float $deposit): void { $this->deposit = $deposit; }
    public function setDiscount(float $discount): void { $this->discount = $discount; }
    public function setEndPrice(float $endPrice): void { $this->endPrice = $endPrice; }
	public function setPrinted(bool $printed): void { $this->printed = $printed; }

    public function toInsertArray(): array
    {
        return [
            $this->getOrderId(),
            $this->getClientId(),
            $this->getGuestId(),
            $this->getOrderYear(),
            $this->getDeliveryCost(),
            $this->getFullPrice(),
            $this->getTotalPrice(),
            $this->getCurrency(),
            $this->getOrderStatus(),
            $this->getPaymentStatus(),
            $this->getPaymentMethod(),
            $this->getDeliveryMethod(),
            $this->getParcelPointCode(),
            $this->getParcelPointName(),
            $this->getOrderDate()->format('Y-m-d H:i:s'),
            $this->getDeposit(),
            $this->getDiscount(),
            $this->getEndPrice(),
			$this->getPrinted()
        ];
    }
}