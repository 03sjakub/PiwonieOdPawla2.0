<?php

namespace App\Repositories;

use App\Core\BaseRepository;
use Config\Database;
use App\Entities\Client;

class ClientRepository extends BaseRepository
{
    public function __construct(Database $database) {
        parent::__construct($database);
    }

    public function getConnection(): \mysqli {
        return $this->connection;
    }

    public function findById (int $id): ?Client {
        $row = $this->selectOne("SELECT * FROM clients WHERE id = ?", [$id]);

        if(!$row) return null;

        return new Client($row);
    }

    public function findPasswordById (int $userId): ?string {
        $row = $this->selectOne("SELECT password FROM clients WHERE id = ?", [$userId]);

        if(!$row) return null;

        return $row['password'];
    }

    public function findStatusById(string $id): int{
        $row = $this->selectOne("SELECT status FROM clients WHERE id = ?", [$id]);

        if(!$row) return 0;

        return $row['status'];
    }

    public function findByLogin(string $login): ?Client {
        $row = $this->selectOne("SELECT * FROM clients WHERE login = ?", [$login]);

        if(!$row) return null;

        return new Client($row);
    }


    public function findByEmail(string $email): ?int
    {
        $email = strtolower(trim($email));

        $row = $this->selectOne(
            "SELECT id FROM clients WHERE LOWER(TRIM(email)) = ?",
            [$email]
        );

        if (!$row) {
            return null;
        }

        return (int) $row['id'];
    }

    public function accountDataFindById(int $id): ?Client {
        $row = $this->selectOne(
            "SELECT id, googleId, name, surname, login, email, country, city, street, 
                houseNumber, apartmentNumber, zipCode, countryCode, phoneNumber, status
                FROM clients WHERE id = ?", [$id]);

        if(!$row) return null;

        return new Client($row);
    }

    public function insert(Client $client): int {
        $sql = "INSERT INTO clients
                (googleId, name, surname, login, password, email, country, city, street, houseNumber,
                apartmentNumber, zipCode, countryCode, phoneNumber, date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        return $this->insertQuery($sql, $client->toInsertArray());
    }

    public function updateById(Client $client): bool {
        $sql = "UPDATE clients SET
                googleId = ?, name=?, surname=?, email=?, country=?, city=?, street=?, houseNumber=?,
                apartmentNumber=?, zipCode=?, countryCode=?, phoneNumber=?
            WHERE id=?";

        return $this->updateQuery($sql, $client->toUpdateArray());
    }

    public function deleteById(int $id): bool {
        $sql = "DELETE FROM clients WHERE id = ?";
        return $this->deleteQuery($sql, [$id]);
    }

    public function getAllUsers(): array {
        $sql = "SELECT id, name, surname, login, email, country, city, street, houseNumber, apartmentNumber, zipCode, countryCode, phoneNumber FROM clients";

        return array_map(fn (array $row) => new Client($row), $this->select($sql));
    }

    public function saveResetToken(int $clientId, string $token, int $validMinutes): bool {
        $sql = "UPDATE clients SET resetToken = ?, tokenExpires = NOW() + INTERVAL ? MINUTE WHERE id = ?";

        return (bool) $this->updateQuery($sql, [hash('sha256', $token), $validMinutes, $clientId]);
    }

    public function findByResetToken(string $token): ?Client {
        $row = $this->selectOne("SELECT * FROM clients WHERE resetToken = ? AND tokenExpires > NOW()", [hash('sha256', $token)]);

        if(!$row) return null;

        return new Client($row);
    }

    public function withUnchangedPassword(int $userId, ?string $expectedHash, callable $action): bool {
        $this->connection->begin_transaction();

        try {
            $row = $this->selectOne("SELECT password FROM clients WHERE id = ? FOR UPDATE", [$userId]);

            if ($expectedHash === null || !$row || $row['password'] !== $expectedHash) {
                $this->connection->rollback();

                return false;
            }

            $action();
            $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollback();
            throw $e;
        }

        return true;
    }

    public function updatePasswordFromTokenById(Client $client, string $token): bool {
        $sql = "UPDATE clients SET password = ?, resetToken = ?, tokenExpires = ?, pendingEmail = NULL, emailToken = NULL, emailTokenExpires = NULL, emailCancelToken = NULL WHERE id = ? AND resetToken = ? AND tokenExpires > NOW()";

        return $this->updateQuery($sql, [...$client->toPasswordResetArray(), hash('sha256', $token)]) > 0;
    }

    public function savePendingEmail(int $userId, string $email, string $token, string $cancelToken, int $validMinutes): bool {
        $sql = "UPDATE clients SET pendingEmail = ?, emailToken = ?, emailCancelToken = ?, emailTokenExpires = NOW() + INTERVAL ? MINUTE WHERE id = ?";
        return (bool) $this->updateQuery($sql, [$email, hash('sha256', $token), hash('sha256', $cancelToken), $validMinutes, $userId]);
    }

    public function findByEmailCancelToken(string $cancelToken): ?Client {
        $row = $this->selectOne(
            "SELECT id, email, pendingEmail FROM clients WHERE emailCancelToken = ? AND emailTokenExpires > NOW() AND pendingEmail IS NOT NULL",
            [hash('sha256', $cancelToken)]
        );

        return $row ? new Client($row) : null;
    }

    public function cancelPendingEmail(int $userId, string $cancelToken, string $resetToken, int $resetMinutes): bool {
        $sql = "UPDATE clients SET pendingEmail = NULL, emailToken = NULL, emailTokenExpires = NULL, emailCancelToken = NULL,
                password = NULL, resetToken = ?, tokenExpires = NOW() + INTERVAL ? MINUTE
                WHERE id = ? AND emailCancelToken = ? AND pendingEmail IS NOT NULL";
        return (bool) $this->updateQuery($sql, [hash('sha256', $resetToken), $resetMinutes, $userId, hash('sha256', $cancelToken)]);
    }

    public function findByEmailToken(string $token): ?Client {
        $row = $this->selectOne(
            "SELECT id, email, pendingEmail FROM clients WHERE emailToken = ? AND emailTokenExpires > NOW() AND pendingEmail IS NOT NULL",
            [hash('sha256', $token)]
        );

        return $row ? new Client($row) : null;
    }

    public function confirmPendingEmail(int $userId, string $token): bool {
        $sql = "UPDATE clients SET email = pendingEmail, pendingEmail = NULL, emailToken = NULL, emailTokenExpires = NULL, emailCancelToken = NULL,
                resetToken = NULL, tokenExpires = NULL WHERE id = ? AND emailToken = ? AND emailTokenExpires > NOW() AND pendingEmail IS NOT NULL";
        return (bool) $this->updateQuery($sql, [$userId, hash('sha256', $token)]);
    }

    public function clearPendingEmail(int $userId): bool {
        return (bool) $this->updateQuery("UPDATE clients SET pendingEmail = NULL, emailToken = NULL, emailTokenExpires = NULL, emailCancelToken = NULL WHERE id = ?", [$userId]);
    }

    public function updatePasswordById(string $password, int $userId): bool {
        $sql = "UPDATE clients SET password = ?, resetToken = NULL, tokenExpires = NULL, pendingEmail = NULL, emailToken = NULL, emailTokenExpires = NULL, emailCancelToken = NULL WHERE id = ?";

        return $this->updateQuery($sql, [$password, $userId]);
    }

    public function findByGoogleId(string $googleId): ?Client {
        $row = $this->selectOne("SELECT * FROM clients WHERE googleId = ?", [$googleId]);

        if(!$row) return null;

        return new Client($row);
    }

    public function linkGoogleAccount(int $id, string $googleId): bool {
        $sql = "UPDATE clients SET googleId = ?, password = NULL, resetToken = NULL, tokenExpires = NULL, pendingEmail = NULL, emailToken = NULL, emailTokenExpires = NULL, emailCancelToken = NULL WHERE id = ?";

        return $this->updateQuery($sql, [$googleId, $id]);
    }
}