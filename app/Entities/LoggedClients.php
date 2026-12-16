<?php

namespace App\Entities;

use App\Core\BaseEntity;
use DateTime;
class LoggedClients extends BaseEntity
{
    private string $sessionId = '';
    private int $userId = 0;
    private \DateTime $lastUpdate;

    public function getSessionId(): string { return $this->sessionId; }
    public function getUserId(): int { return $this->userId; }
    public function getLastUpdate(): \DateTime { return $this->lastUpdate; }
    public function setSessionId(string $sessionId): void { $this->sessionId = $sessionId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setLastUpdate(\DateTime $lastUpdate): void { $this->lastUpdate = $lastUpdate; }

    public function toInsertArray(): array {
       return [
           $this->getSessionId(),
           $this->getUserId(),
           $this->getLastUpdate()->format("Y-m-d H:i:s")
       ];
    }

    public function toUpdateArray(): array {
            return [
                $this->getSessionId(),
                $this->getUserId(),
                $this->getLastUpdate()->format("Y-m-d H:i:s")
            ];
    }
}