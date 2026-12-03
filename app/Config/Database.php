<?php

namespace Config;
use mysqli;
use Exception;

class Database
{
    private mysqli $connection;

    public function __construct(string $host, string $user, string $pass, string $database, int $port = 3306) {
        $this->connection = new mysqli($host, $user, $pass, $database, $port);

        if ($this->connection->connect_error) {
            throw new Exception("Błąd połączenia z DB: " . $this->connection->connect_error);
        }

        if (!$this->connection->set_charset("utf8mb4")) {
            throw new Exception("Błąd ustawienia kodowania: " . $this->connection->error);
        }
    }

    public function getConnection(): mysqli {
        return $this->connection;
    }
}