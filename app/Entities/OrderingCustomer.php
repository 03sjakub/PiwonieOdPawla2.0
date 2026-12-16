<?php

namespace App\Entities;

use App\Core\BaseEntity;
use Entities\DateTime;

class OrderingCustomer extends BaseEntity {
    private int $id = 0;
    private ?int $clientId = null;
    private int $orderId = 0;
    private string $name = '';
    private string $surname = '';
    private string $email = '';
    private string $country = '';
    private string $city = '';
    private ?string $street = null;
    private string $houseNumber = '';
    private ?string $apartmentNumber = null;
    private string $zipCode = '';
    private string $countryCode = '';
    private string $phoneNumber = '';
    private ?\DateTime $date = null;
    private ?string $guestId = null;

    public function getId(): int { return $this->id; }
    public function getClientId(): ?int { return $this->clientId; }
    public function getOrderId(): int { return $this->orderId; }
    public function getName(): string { return $this->name; }
    public function getSurname(): string { return $this->surname; }
    public function getEmail(): string { return $this->email; }
    public function getCountry(): string { return $this->country; }
    public function getCity(): string { return $this->city; }
    public function getStreet(): ?string { return $this->street; }
    public function getHouseNumber(): string { return $this->houseNumber; }
    public function getApartmentNumber(): ?string { return $this->apartmentNumber; }
    public function getZipCode(): string { return $this->zipCode; }
    public function getCountryCode(): string { return $this->countryCode; }
    public function getPhoneNumber(): string { return $this->phoneNumber; }
    public function getGuestId(): ?string { return $this->guestId; }
    public function getDate(): \DateTime { return $this->date ?? new \DateTime(); }

    public function setClientId(?int $clientId): void { $this->clientId = $clientId; }
    public function setOrderId(int $orderId): void { $this->orderId = $orderId; }
    public function setName(string $name): void { $this->name = $name; }
    public function setSurname(string $surname): void { $this->surname = $surname; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function setCountry(string $country): void { $this->country = $country; }
    public function setCity(string $city): void { $this->city = $city; }
    public function setStreet(?string $street): void { $this->street = $street; }
    public function setHouseNumber(string $houseNumber): void { $this->houseNumber = $houseNumber; }
    public function setApartmentNumber(?string $apartmentNumber): void { $this->apartmentNumber = $apartmentNumber; }
    public function setZipCode(string $zipCode): void { $this->zipCode = $zipCode; }
    public function setCountryCode(string $countryCode): void { $this->countryCode = $countryCode; }
    public function setPhoneNumber(string $phoneNumber): void { $this->phoneNumber = $phoneNumber; }
    public function setGuestId(?string $guestId): void { $this->guestId = $guestId; }
    public function setDate(\DateTime $date): void { $this->date = $date; }


    public function toInsertArray(): array {
        return [
            $this->getClientId(),
            $this->getOrderId(),
            $this->getName(),
            $this->getSurname(),
            $this->getEmail(),
            $this->getCountry(),
            $this->getCity(),
            $this->getStreet(),
            $this->getHouseNumber(),
            $this->getApartmentNumber(),
            $this->getZipCode(),
            $this->getCountryCode(),
            $this->getPhoneNumber(),
            $this->getDate()->format('Y-m-d H:i:s'),
            $this->getGuestId()
        ];
    }

    public function toUpdateArray(): array {
        return [
            $this->getClientId(),
            $this->getOrderId(),
            $this->getName(),
            $this->getSurname(),
            $this->getEmail(),
            $this->getCountry(),
            $this->getCity(),
            $this->getStreet(),
            $this->getHouseNumber(),
            $this->getApartmentNumber(),
            $this->getZipCode(),
            $this->getCountryCode(),
            $this->getPhoneNumber(),
            $this->getDate()->format('Y-m-d H:i:s'),
            $this->getGuestId(),
            $this->getId()
        ];
    }
}