<?php

namespace App\Entities;

use App\Core\BaseEntity;

class DiggingEntry extends BaseEntity
{
    private int $id = 0;
    private int $peonyId = 0;
    private int $diggingYear = 0;
    private string $size = '';
    private int $quantity = 0;
    private string $purpose = '';
    private ?\DateTime $createdAt = null;
    private ?\DateTime $updatedAt = null;

    public function getId(): int { return $this->id; }
    public function getPeonyId(): int { return $this->peonyId; }
    public function getDiggingYear(): int { return $this->diggingYear; }
    public function getSize(): string { return $this->size; }
    public function getQuantity(): int { return $this->quantity; }
    public function getPurpose(): string { return $this->purpose; }
    public function getCreatedAt(): ?\DateTime { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTime { return $this->updatedAt; }

    public function setId(int $id): void { $this->id = $id; }
    public function setPeonyId(int $peonyId): void { $this->peonyId = $peonyId; }
    public function setDiggingYear(int $diggingYear): void { $this->diggingYear = $diggingYear; }
    public function setSize(string $size): void { $this->size = $size; }
    public function setQuantity(int $quantity): void { $this->quantity = $quantity; }
    public function setPurpose(string $purpose): void { $this->purpose = $purpose; }

    public function toInsertArray(): array
    {
        return [
            $this->getPeonyId(),
            $this->getDiggingYear(),
            $this->getSize(),
            $this->getQuantity(),
            $this->getPurpose(),
        ];
    }

    public function toUpdateArray(): array
    {
        return [
            $this->getDiggingYear(),
            $this->getSize(),
            $this->getQuantity(),
            $this->getPurpose(),
            $this->getId(),
        ];
    }
}