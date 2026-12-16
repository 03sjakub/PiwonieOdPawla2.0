<?php

namespace App\Entities;

use App\Core\BaseEntity;

class Client extends BaseEntity
{
    private int $id = 0;
    private ?string $googleId = null;
    private string $name = '';
    private string $surname = '';
    private ?string $login = null;
    private ?string $password = null;
    private string $email = '';
    private string $country = '';
    private string $city = '';
    private ?string $street = null;
    private string $houseNumber = '';
    private ?string $apartmentNumber = null;
    private string $zipCode = '';
    private string $countryCode = '';
    private string $phoneNumber = '';
    private int $status = 1;
    private ?\DateTime $date = null;
    private ?string $resetToken = null;
    private ?\DateTime $tokenExpires  = null;
    private ?string $pendingEmail = null;
    private ?string $emailToken = null;
    private ?\DateTime $emailTokenExpires = null;
    private ?string $emailCancelToken = null;

    public function __construct(array $data = [])
    {
        parent::__construct($data);

        $this->status = $this->status ?? 1;
        $this->date = $this->date ?? new \DateTime();
        $this->resetToken = $this->resetToken ?? null;
        $this->tokenExpires = $this->tokenExpires ?? null;
    }


    public function getId(): int { return $this->id; }
    public function getGoogleId(): ?string { return $this->googleId; }
    public function getName(): string { return $this->name; }
    public function getSurname(): string { return $this->surname; }
    public function getLogin(): ?string { return $this->login; }
    public function getPassword(): ?string { return $this->password; }
    public function getEmail(): string { return $this->email; }
    public function getCountry(): string { return $this->country; }
    public function getCity(): string { return $this->city; }
    public function getStreet(): ?string { return $this->street; }
    public function getHouseNumber(): string { return $this->houseNumber; }
    public function getApartmentNumber(): ?string { return $this->apartmentNumber; }
    public function getZipCode(): string { return $this->zipCode; }
    public function getCountryCode(): string { return $this->countryCode; }
    public function getPhoneNumber(): string { return $this->phoneNumber; }
    public function getStatus(): int { return $this->status; }
    public function getDate(): \DateTime { return $this->date ?? new \DateTime(); }
    public function getResetToken(): ?string { return $this->resetToken; }
    public function getTokenExpires(): ?\DateTime { return $this->tokenExpires; }
    public function getPendingEmail(): ?string { return $this->pendingEmail; }
    public function getEmailToken(): ?string { return $this->emailToken; }
    public function getEmailTokenExpires(): ?\DateTime { return $this->emailTokenExpires; }
    public function getEmailCancelToken(): ?string { return $this->emailCancelToken; }
    public function setId(int $id): void { $this->id = $id; }
    public function setGoogleId(?string $googleId): void { $this->googleId = $googleId; }
    public function setName(string $name): void { $this->name = $name; }
    public function setSurname(string $surname): void { $this->surname = $surname; }
    public function setLogin(?string $login): void { $this->login = $login; }
    public function setPassword(?string $password): void { $this->password = $password;}
    public function setEmail(string $email): void { $this->email = $email; }
    public function setCountry(string $country): void { $this->country = $country; }
    public function setCity(string $city): void { $this->city = $city; }
    public function setStreet(?string $street): void { $this->street = $street; }
    public function setHouseNumber(string $houseNumber): void { $this->houseNumber = $houseNumber; }
    public function setApartmentNumber(?string $apartmentNumber): void { $this->apartmentNumber = $apartmentNumber; }
    public function setZipCode(string $zipCode): void { $this->zipCode = $zipCode; }
    public function setCountryCode(string $countryCode): void { $this->countryCode = $countryCode; }
    public function setPhoneNumber(string $phoneNumber): void { $this->phoneNumber = $phoneNumber; }
    public function setStatus(int $status): void { $this->status = $status; }
    public function setDate(\DateTime $date): void { $this->date = $date; }
    public function clearResetToken(): void {
        $this->resetToken = null;
        $this->tokenExpires = null;
    }

    public function toInsertArray(): array
    {
        return [
            $this->getGoogleId(),
            $this->getName(),
            $this->getSurname(),
            $this->getLogin(),
            $this->getPassword(),
            $this->getEmail(),
            $this->getCountry(),
            $this->getCity(),
            $this->getStreet(),
            $this->getHouseNumber(),
            $this->getApartmentNumber(),
            $this->getZipCode(),
            $this->getCountryCode(),
            $this->getPhoneNumber(),
            $this->getDate()->format('Y-m-d H:i:s')
        ];
    }

    public function toUpdateArray(): array
    {
        return [
            $this->getGoogleId(),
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
            $this->getId()
        ];
    }

    public function toPasswordResetArray(): array
    {
        return [
            $this->getPassword(),
            $this->getResetToken(),
            $this->getTokenExpires()?->format('Y-m-d H:i:s'),
            $this->getId()
        ];
    }
}