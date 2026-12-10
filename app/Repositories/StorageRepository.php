<?php

namespace App\Repositories;

use App\Core\BaseRepository;
use Config\Database;
use App\Entities\Storage;


class StorageRepository extends BaseRepository
{
    public function __construct(Database $database)
    {
        parent::__construct($database);
    }

    public function slugExists(string $slug, ?int $exceptPeonyId = null): bool {
        $row = $this->selectOne(
            "SELECT peonyId FROM storage WHERE slug = ? AND peonyId <> ? LIMIT 1",
            [$slug, $exceptPeonyId ?? 0]
        );

        return $row !== null;
    }

    public function getProductById(int $peonyId): ?array {
        return $this->selectOne("SELECT * FROM storage WHERE peonyId = ?", [$peonyId]);
    }

    public function getAllPeonies(): array {
        $sql = "SELECT * FROM storage ORDER BY peonyName ASC";

        return $this->select($sql);
    }

    public function insertProduct(array $data): int {
        return $this->insertQuery(
            "INSERT INTO storage
                    (peonyName, peonyPricePLN, peonyPriceEUR, peonyHeight, peonyVariant,
                    quantity, slug, descriptionPL, descriptionEN, color, visibility)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['name'],
                $data['pricePLN'],
                $data['priceEUR'],
                $data['height'],
                $data['peonyVariant'],
                $data['quantity'],
                $data['slug'],
                $data['descriptionPL'],
                $data['descriptionEN'],
                $data['color'],
                $data['visibility']
            ]
        );
    }

    public function updateProduct(int $id, array $data): void {
        $this->updateQuery(
            "UPDATE storage SET
            peonyName = ?,
            peonyPricePLN = ?,
            peonyPriceEUR = ?,
            peonyHeight = ?,
            peonyVariant = ?,
            quantity = ?,
            descriptionPL = ?,
            descriptionEN = ?,
            color = ?
        WHERE peonyId = ?",
            [
                $data['name'],
                $data['pricePLN'],
                $data['priceEUR'],
                $data['height'],
                $data['peonyVariant'],
                $data['quantity'],
                $data['descriptionPL'],
                $data['descriptionEN'],
                $data['color'],
                $id
            ]
        );
    }
    public function deleteProdcutById(int $id): void {
        $this->deleteQuery("DELETE FROM storage WHERE peonyId = ?", [$id]);
    }

    public function search(array $filters, int $userStatus, string $currency): array {
        $query = "
            SELECT 
                s.*,
                si.filename
            FROM storage s
            LEFT JOIN storageimages si 
                ON si.peonyId = s.peonyId AND si.isMain = 1
            WHERE 1
        ";

        if ($userStatus < 2) {
            $query .= " AND s.visibility = 1";
        }

        $params = [];

        if (!empty($filters['name'])) {
            $query .= " AND s.peonyName LIKE ?";
            $params[] = '%' . $filters['name'] . '%';
        }

        if (!empty($filters['color'])) {
            $query .= " AND s.color = ?";
            $params[] = $filters['color'];
        }

        if (isset($filters['min_cena']) && isset($filters['max_cena'])) {

            if ($currency === 'PLN') {
                $query .= " AND s.peonyPricePLN BETWEEN ? AND ?";
            } else {
                $query .= " AND s.peonyPriceEUR BETWEEN ? AND ?";
            }

            $params[] = $filters['min_cena'];
            $params[] = $filters['max_cena'];
        }

        $query .= " ORDER BY s.peonyName ASC";

        return $this->select($query, $params);
    }

    public function getCartProduct(int $peonyId, bool $includeHidden = false): ?array {
        return $this->selectOne("
            SELECT
                s.peonyId,
                s.peonyName,
                s.peonyPricePLN,
                s.peonyPriceEUR,
                s.quantity,
                s.slug,
                si.filename
            FROM storage s
            LEFT JOIN storageimages si
                ON si.peonyId = s.peonyId AND si.isMain = 1
            WHERE s.peonyId = ?" . ($includeHidden ? '' : ' AND s.visibility = 1') . "
            LIMIT 1
        ", [$peonyId]);
    }

    public function peonyStockById(int $id): ?int {
        $row = $this->selectOne("SELECT quantity FROM storage WHERE peonyId = ?", [$id]);

        if (!$row) return null;

        return $row['quantity'];
    }

    public function decreasePeonyQuantityById(int $peonyId, int $quantity): bool {
        $sql = "
        UPDATE storage 
        SET quantity = quantity - ?
        WHERE peonyId = ? AND quantity >= ?
    ";

        $affectedRows = $this->updateQuery($sql, [
            $quantity,
            $peonyId,
            $quantity
        ]);

        return $affectedRows > 0;
    }

    public function increasePeonyQuantityById(int $peonyId, int $quantity): bool {
        $sql = "UPDATE storage SET quantity = quantity + ? WHERE peonyId = ?";

        return $this->updateQuery($sql, [$quantity, $peonyId]);
    }

    public function updateVisibility(int $peonyId, int $visibility): void {
        $sql = "UPDATE storage SET visibility = ? WHERE peonyId = ?";
        $this->updateQuery($sql, [$visibility, $peonyId]);
    }

    public function updateProductPriceAndQuantity(int $productId, int $quantity, ?float $priceEUR, ?float $pricePLN): bool {
        $query = "UPDATE storage SET quantity = ?";
        $types = "i";
        $values = [$quantity];

        if ($priceEUR !== null) {
            $query .= ", peonyPriceEUR = ?";
            $types .= "d";
            $values[] = $priceEUR;
        }

        if ($pricePLN !== null) {
            $query .= ", peonyPricePLN = ?";
            $types .= "d";
            $values[] = $pricePLN;
        }

        $query .= " WHERE peonyId = ?";
        $types .= "i";
        $values[] = $productId;

        return $this->updateQuery($query, $values, $types);
    }

    public function getById(int $peonyId): ?array {
        return $this->selectOne("SELECT * FROM storage WHERE peonyId = ?", [$peonyId]);
    }

    public function getProductBySlug(string $slug, bool $includeHidden = false): ?array {
        $sql = "SELECT * FROM storage WHERE slug = ?" . ($includeHidden ? '' : ' AND visibility = 1');
        return $this->selectOne($sql, [$slug]);
    }

}