<?php

namespace App\Repositories;

use App\Core\BaseRepository;
use Config\Database;
use App\Entities\LoggedClients;

class LoggedClientsRepository extends BaseRepository
{
    public function __construct(Database $database) {
        parent::__construct($database);
    }

    public function findStatusForSession(string $sessionId, int $userId, \DateTime $activeSince): ?int {
        $row = $this->selectOne(
            "SELECT c.status FROM loggedclients l JOIN clients c ON c.id = l.userId WHERE l.sessionId = ? AND l.userId = ? AND l.lastUpdate >= ?",
            [$sessionId, $userId, $activeSince->format('Y-m-d H:i:s')]
        );
        return $row ? (int) $row['status'] : null;
    }

    public function touchSession(string $sessionId, \DateTime $now, \DateTime $olderThan): bool {
        $sql = "UPDATE loggedclients SET lastUpdate = ? WHERE sessionId = ? AND lastUpdate < ?";
        return (bool) $this->updateQuery($sql, [$now->format('Y-m-d H:i:s'), $sessionId, $olderThan->format('Y-m-d H:i:s')]);
    }

    public function insertSession(LoggedClients $client): bool {
        $sql = "INSERT INTO loggedclients (sessionId, userId, lastUpdate) VALUES (?, ?, ?)";

        return $this->insertQuery($sql, $client->toInsertArray());
    }

    public function deleteSessionByUserId(int $userId): bool {
        $sql = "DELETE FROM loggedclients WHERE userId = ?";
        return $this->deleteQuery($sql, [$userId]);
    }

    public function deleteBySessionId(string $sessionId): bool {
        $sql = "DELETE FROM loggedclients WHERE sessionId = ?";
        return $this->deleteQuery($sql, [$sessionId]);
    }

    public function deleteOtherSessions(int $userId, string $currentSessionId): bool {
        $sql = "DELETE FROM loggedclients WHERE userId = ? AND sessionId <> ?";
        return $this->deleteQuery($sql, [$userId, $currentSessionId]);
    }

    public function deleteOlderThan(\DateTime $date): bool {
        $sql = "DELETE FROM loggedclients WHERE lastUpdate < ?";
        return $this->deleteQuery($sql, [$date->format('Y-m-d H:i:s')]);
    }

}