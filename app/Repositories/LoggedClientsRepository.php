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

    public function findByUserId(int $userId): ?LoggedClients {
        $row = $this->selectOne("SELECT * FROM loggedclients WHERE userId = ?", [$userId]);

        if(!$row) return null;

        return new LoggedClients($row);
    }

    public function findBySessionId(string $sessionId): ?LoggedClients {
        $row = $this->selectOne("SELECT * FROM loggedclients WHERE sessionId = ?", [$sessionId]);

        if(!$row) return null;

        return new LoggedClients($row);
    }

    public function insertSession(LoggedClients $client): bool {
        $sql = "INSERT INTO loggedclients (sessionId, userId, lastUpdate) VALUES (?, ?, ?)";

        return $this->insertQuery($sql, $client->toInsertArray());
    }

    public function updateSession(LoggedClients $client): bool {
        $sql = "UPDATE loggedclients SET lastUpdate = ? WHERE sessionId = ?";

        return $this->updateQuery($sql, $client->toUpdateArray());
    }

    public function deleteSessionByUserId(int $userId): bool {
        $sql = "DELETE FROM loggedclients WHERE userId = ?";
        return $this->deleteQuery($sql, [$userId]);
    }

    public function deleteBySessionId(string $sessionId): bool {
        $sql = "DELETE FROM loggedclients WHERE sessionId = ?";
        return $this->deleteQuery($sql, [$sessionId]);
    }

}