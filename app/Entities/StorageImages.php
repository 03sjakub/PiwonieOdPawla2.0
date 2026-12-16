<?php

namespace App\Entities;

use App\Core\BaseEntity;

class StorageImages extends BaseEntity
{
    private int $id = 0;
    private int $peonyId = 0;
    private string $filename = '';
    private int $position = 0;
    private int $isMain = 0;

    public function getId(): int {return $this->id;}
    public function getPeonyId(): int {return $this->peonyId;}
    public function getFilename(): string {return $this->filename;}
    public function getPosition(): int {return $this->position;}
    public function getIsMain(): int {return $this->isMain;}
    public function isMain(): bool {return $this->isMain === 1;}

    public function setId(int $id): void {$this->id = $id;}
    public function setPeonyId(int $peonyId): void {$this->peonyId = $peonyId;}
    public function setFilename(string $filename): void {$this->filename = $filename;}
    public function setPosition(int $position): void {$this->position = $position;}
    public function setIsMain(int $isMain): void {$this->isMain = $isMain;}

    public function toInsertArray(): array {
        return [
            $this->getPeonyId(),
            $this->getFilename(),
            $this->getPosition(),
            $this->getIsMain()
        ];
    }

    public function toUpdateArray(): array {
        return [
            $this->getPeonyId(),
            $this->getFilename(),
            $this->getPosition(),
            $this->getIsMain(),
            $this->getId()
        ];
    }
}