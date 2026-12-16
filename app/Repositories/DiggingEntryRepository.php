<?php

namespace App\Repositories;

use App\Core\BaseRepository;
use App\Entities\DiggingEntry;
use Config\Database;

class DiggingEntryRepository extends BaseRepository
{
    public function __construct(Database $database)
    {
        parent::__construct($database);
    }

    public function findById(int $id): ?DiggingEntry
    {
        $row = $this->selectOne("SELECT * FROM diggingentries WHERE id = ?", [$id]);

        return $row ? new DiggingEntry($row) : null;
    }

    public function findForReport(?int $year, ?string $size, ?string $purpose): array
    {
        $where = [];
        $params = [];

        if ($year !== null) {
            $where[] = 'diggingYear = ?';
            $params[] = $year;
        }

        if ($size !== null) {
            $where[] = 'size = ?';
            $params[] = $size;
        }

        if ($purpose !== null) {
            $where[] = 'purpose = ?';
            $params[] = $purpose;
        }

        $sql = "SELECT * FROM diggingentries"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . " ORDER BY peonyId ASC, diggingYear DESC, size ASC, id ASC";

        return array_map(fn (array $row) => new DiggingEntry($row), $this->select($sql, $params));
    }

    public function getYears(): array
    {
        return array_map(
            fn (array $row) => (int) $row['diggingYear'],
            $this->select("SELECT DISTINCT diggingYear FROM diggingentries ORDER BY diggingYear DESC")
        );
    }

    public function insertEntry(DiggingEntry $entry): int
    {
        return $this->insertQuery(
            "INSERT INTO diggingentries (peonyId, diggingYear, size, quantity, purpose) VALUES (?, ?, ?, ?, ?)",
            $entry->toInsertArray(),
            'iisis'
        );
    }

    public function updateEntry(DiggingEntry $entry): void
    {
        $this->updateQuery(
            "UPDATE diggingentries SET diggingYear = ?, size = ?, quantity = ?, purpose = ? WHERE id = ?",
            $entry->toUpdateArray(),
            'isisi'
        );
    }

    public function deleteEntry(int $id): int
    {
        return $this->deleteQuery("DELETE FROM diggingentries WHERE id = ?", [$id]);
    }
}