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
        try {
            $stmt = $this->connection->prepare($sql);

            if (!$stmt) {
                $this->fail('prepare', $this->connection->error, $sql);
            }

            if (!empty($params)) {
                $bindTypes = $types ?? $this->detectTypes($params);
                $stmt->bind_param($bindTypes, ...$params);
            }

            if (!$stmt->execute()) {
                $this->fail('execute', $stmt->error, $sql);
            }
        } catch (\mysqli_sql_exception $e) {
            $this->fail('query', $e->getMessage(), $sql);
        }

        return $stmt;
    }

    private function fail(string $stage, string $error, string $sql): never
    {
        $reference = bin2hex(random_bytes(4));
        $compactSql = trim((string) preg_replace('/\s+/', ' ', $sql));

        $safeError = str_replace(["\r", "\n"], ' ', $error);

        error_log("Database {$stage} failed [{$reference}]: {$safeError} | SQL: {$compactSql}");

        throw new Exception("Błąd bazy danych (kod {$reference}).");
    }

    private function detectTypes(array $params): string
    {
        $types = '';

        foreach ($params as $param) {
            if (is_int($param) || is_bool($param)) {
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