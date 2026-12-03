<?php

namespace App\Entities;

use App\Core\BaseEntity;

class Storage extends BaseEntity
{
    private int $peonyId;
    private string $peonyName;
    private float $peonyPricePLN;
    private float $peonyPriceEUR;
    private string $peonyHeight;
    private string $peonyVariant;
    private int $quantity;
    private string $descriptionPL;
    private string $descriptionEN;
    private array $galleryImages;
    private array $color;
    private bool $visibility;

    public function getPeonyId(): int { return $this->peonyId; }
    public function getPeonyName(): string { return $this->peonyName; }
    public function getPeonyPricePLN(): float { return $this->peonyPricePLN; }
    public function getPeonyPriceEUR(): float { return $this->peonyPriceEUR; }
    public function getPeonyHeight(): string { return $this->peonyHeight; }
    public function getPeonyVariant(): string { return $this->peonyVariant; }
    public function getQuantity(): int { return $this->quantity; }
    public function getDescriptionPL(): string { return $this->descriptionPL; }
    public function getDescriptionEN(): string { return $this->descriptionEN; }
    public function getGalleryImages(): array { return $this->galleryImages; }
    public function getColor(): array { return $this->color; }
    public function isVisible(): bool { return $this->visibility; }

    public function setPeonyName(string $peonyName): void { $this->peonyName = $peonyName; }
    public function setPeonyPricePLN(float $peonyPricePLN): void { $this->peonyPricePLN = $peonyPricePLN; }
    public function setPeonyPriceEUR(float $peonyPriceEUR): void { $this->peonyPriceEUR = $peonyPriceEUR; }
    public function setPeonyHeight(string $peonyHeight): void { $this->peonyHeight = $peonyHeight; }
    public function setPeonyVariant(string $peonyVariant): void { $this->peonyVariant = $peonyVariant; }
    public function setQuantity(int $quantity): void { $this->quantity = $quantity; }
    public function setDescriptionPL(string $descriptionPL): void { $this->descriptionPL = $descriptionPL; }
    public function setDescriptionEN(string $descriptionEN): void { $this->descriptionEN = $descriptionEN; }
    public function setGalleryImages(array $galleryImages): void { $this->galleryImages = $galleryImages; }
    public function setColor(array $color): void { $this->color = $color; }
    public function setVisibility(bool $visibility): void { $this->visibility = $visibility; }

    public function toInsertArray(): array {
        return [
            $this->getPeonyName(),
            $this->getPeonyPricePLN(),
            $this->getPeonyPriceEUR(),
            $this->getPeonyHeight(),
            $this->getPeonyVariant(),
            $this->getQuantity(),
            $this->getDescriptionPL(),
            $this->getDescriptionEN(),
            json_encode($this->getGalleryImages(), JSON_THROW_ON_ERROR),
            json_encode($this->getColor(), JSON_THROW_ON_ERROR),
            $this->isVisible(),
        ];
    }

    public function toUpdateArray(): array {
        return [
            $this->getPeonyName(),
            $this->getPeonyPricePLN(),
            $this->getPeonyPriceEUR(),
            $this->getPeonyHeight(),
            $this->getPeonyVariant(),
            $this->getQuantity(),
            $this->getDescriptionPL(),
            $this->getDescriptionEN(),
            json_encode($this->getGalleryImages(), JSON_THROW_ON_ERROR),
            json_encode($this->getColor(), JSON_THROW_ON_ERROR),
            $this->isVisible(),
            $this->getPeonyId()
        ];
    }
}