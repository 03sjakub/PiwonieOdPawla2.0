<?php

namespace App\Entities;

use App\Core\BaseEntity;

class Storage extends BaseEntity
{
    public const JOINED_FIELDS = ['mainImage'];

    private int $peonyId = 0;
    private string $peonyName = '';
    private float $peonyPricePLN = 0.0;
    private float $peonyPriceEUR = 0.0;
    private string $peonyHeight = '';
    private string $peonyVariant = '';
    private int $quantity = 0;
    private string $slug = '';
    private string $descriptionPL = '';
    private string $descriptionEN = '';
    private string $color = '';
    private bool $visibility = false;
    private ?string $mainImage = null;

    public function getPeonyId(): int { return $this->peonyId; }
    public function getPeonyName(): string { return $this->peonyName; }
    public function getPeonyPricePLN(): float { return $this->peonyPricePLN; }
    public function getPeonyPriceEUR(): float { return $this->peonyPriceEUR; }
    public function getPrice(string $currency): float { return $currency === 'EUR' ? $this->peonyPriceEUR : $this->peonyPricePLN; }
    public function getPeonyHeight(): string { return $this->peonyHeight; }
    public function getPeonyVariant(): string { return $this->peonyVariant; }
    public function getQuantity(): int { return $this->quantity; }
    public function getDescriptionPL(): string { return $this->descriptionPL; }
    public function getDescriptionEN(): string { return $this->descriptionEN; }
    public function getDescription(string $lang): string { return $lang === 'pl' ? $this->descriptionPL : $this->descriptionEN; }
    public function getSlug(): string { return $this->slug; }
    public function getColor(): string { return $this->color; }
    public function isVisible(): bool { return $this->visibility; }
    public function getMainImage(): ?string { return $this->mainImage; }
    public function setPeonyId(int $peonyId): void { $this->peonyId = $peonyId; }
    public function setPeonyName(string $peonyName): void { $this->peonyName = $peonyName; }
    public function setPeonyPricePLN(float $peonyPricePLN): void { $this->peonyPricePLN = $peonyPricePLN; }
    public function setPeonyPriceEUR(float $peonyPriceEUR): void { $this->peonyPriceEUR = $peonyPriceEUR; }
    public function setPeonyHeight(string $peonyHeight): void { $this->peonyHeight = $peonyHeight; }
    public function setPeonyVariant(string $peonyVariant): void { $this->peonyVariant = $peonyVariant; }
    public function setQuantity(int $quantity): void { $this->quantity = $quantity; }
    public function setDescriptionPL(string $descriptionPL): void { $this->descriptionPL = $descriptionPL; }
    public function setDescriptionEN(string $descriptionEN): void { $this->descriptionEN = $descriptionEN; }
    public function setSlug(string $slug): void { $this->slug = $slug; }
    public function setColor(string $color): void { $this->color = $color; }
    public function setVisibility(bool $visibility): void { $this->visibility = $visibility; }

    public function toInsertArray(): array {
        return [
            $this->peonyName,
            $this->peonyPricePLN,
            $this->peonyPriceEUR,
            $this->peonyHeight,
            $this->peonyVariant,
            $this->quantity,
            $this->slug,
            $this->descriptionPL,
            $this->descriptionEN,
            $this->color,
            (int) $this->visibility,
        ];
    }

    public function toUpdateArray(): array {
        return [
            $this->peonyName,
            $this->peonyPricePLN,
            $this->peonyPriceEUR,
            $this->peonyHeight,
            $this->peonyVariant,
            $this->quantity,
            $this->descriptionPL,
            $this->descriptionEN,
            $this->color,
            $this->peonyId,
        ];
    }
}