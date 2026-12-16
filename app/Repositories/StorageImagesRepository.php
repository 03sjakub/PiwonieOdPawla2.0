<?php

namespace App\Repositories;

use App\Core\BaseRepository;
use Config\Database;
use App\Entities\StorageImages;

class StorageImagesRepository extends BaseRepository
{
    public function __construct(Database $database) {
        parent::__construct($database);
    }

    public function insertImage(int $peonyId, string $filename, int $position = 0, int $isMain = 0): void {
        $this->insertQuery(
            "INSERT INTO storageimages (peonyId, filename, position, isMain)
            VALUES (?, ?, ?, ?)", [$peonyId, $filename, $position, $isMain]);
    }

    public function getImagesByPeonyId(int $peonyId): array {
        return array_map(
            fn (array $row) => new StorageImages($row),
            $this->select("SELECT * FROM storageimages WHERE peonyId = ? ORDER BY position ASC", [$peonyId])
        );
    }

    public function getImageById(int $id, int $peonyId): ?StorageImages {
        $row = $this->selectOne("SELECT * FROM storageimages WHERE id = ? AND peonyId = ?", [$id, $peonyId]);

        return $row ? new StorageImages($row) : null;
    }

    public function getFirstImage(int $peonyId): ?StorageImages {
        $row = $this->selectOne("SELECT * FROM storageimages WHERE peonyId = ? AND position = 0", [$peonyId]);

        return $row ? new StorageImages($row) : null;
    }

    public function setMain(int $imageId, int $peonyId): void {
        $this->updateQuery("UPDATE storageimages SET isMain = 1 WHERE id = ? AND peonyId = ?", [$imageId, $peonyId]);
    }

    public function unSetMain(int $peonyId): void {
        $this->updateQuery("UPDATE storageimages
                                SET isMain = 0
                                WHERE peonyId = ? AND isMain = 1", [$peonyId]);
    }

    public function deleteOneImage(int $imageId, int $peonyId): void {
        $this->deleteQuery("DELETE FROM storageimages WHERE id = ? AND peonyId = ?", [$imageId, $peonyId]);
    }

    public function reorderPositions(int $productId): void
    {
        $images = $this->select(
            "SELECT id FROM storageimages 
                 WHERE peonyId = ? 
                 ORDER BY position ASC",
            [$productId]
        );

        $position = 0;

        foreach ($images as $img) {
            $this->updateQuery(
                "UPDATE storageimages SET position = ? WHERE id = ?",
                [$position, $img['id']]
            );

            $position++;
        }
    }

    public function getMaxPosition(int $productId): int {
        return $this->selectOne(
            "SELECT MAX(position) as maxPos FROM storageimages WHERE peonyId = ?",
            [$productId]
        )['maxPos'] ?? -1;
    }
}