<?php

namespace App\Core;

use Config\Database;
use mysqli;
use mysqli_stmt;
use Exception;

class BaseRepository
{
    protected mysqli $connection;

    public function __construct(Database $database) {
        $this->connection = $database->getConnection();
    }

    public function getConnection(): mysqli
    {
        return $this->connection;
    }

    private function prepareAndExecute(string $sql, array $params = [], ?string $types = null): mysqli_stmt
    {
        $stmt = $this->connection->prepare($sql);

        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->connection->error . " | SQL: " . $sql);
        }

        if (!empty($params)) {
            $bindTypes = $types ?? $this->detectTypes($params);
            $stmt->bind_param($bindTypes, ...$params);
        }

        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error . " | SQL: " . $sql);
        }

        return $stmt;
    }

    private function detectTypes(array $params): string
    {
        $types = '';

        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } elseif (is_null($param)) {
                $types .= 's';
            } else {
                $types .= 's';
            }
        }

        return $types;
    }

    protected function select(string $sql, array $params = [], ?string $types = null): array
    {
        $stmt = $this->prepareAndExecute($sql, $params, $types);
        $result = $stmt->get_result();

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    protected function selectOne(string $sql, array $params = [], ?string $types = null): ?array
    {
        $stmt = $this->prepareAndExecute($sql, $params, $types);
        $result = $stmt->get_result();

        return $result->fetch_assoc() ?: null;
    }

    protected function insertQuery(string $sql, array $params = [], ?string $types = null): int {
        $stmt = $this->prepareAndExecute($sql, $params, $types);
        return $this->connection->insert_id;
    }

    protected function updateQuery(string $sql, array $params = [], ?string $types = null): int {
        $stmt = $this->prepareAndExecute($sql, $params, $types);
        return $stmt->affected_rows;
    }
    protected function deleteQuery(string $sql, array $params = [], ?string $types = null): int {
        $stmt = $this->prepareAndExecute($sql, $params, $types);
        return $stmt->affected_rows;
    }
}