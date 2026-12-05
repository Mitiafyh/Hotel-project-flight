<?php

namespace app\models;

use Flight;
use PDO;

class UserModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Flight::db();
    }

    public function findAllRoles(): array
    {
        $stmt = $this->pdo->query('SELECT id, role FROM roles ORDER BY id ASC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findRoleByName(string $roleName): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, role FROM roles WHERE role = ? LIMIT 1');
        $stmt->execute([trim($roleName)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    public function findAll(): array
    {
        $sql = '
            SELECT
                u.id,
                u.nom,
                u.prenom,
                u.email,
                u.id_role,
                r.role,
                c.telephone
            FROM users u
            INNER JOIN roles r ON r.id = u.id_role
            LEFT JOIN clients c ON c.id_user = u.id
            ORDER BY u.id DESC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        $sql = '
            SELECT
                u.id,
                u.nom,
                u.prenom,
                u.email,
                u.id_role,
                r.role,
                c.telephone
            FROM users u
            INNER JOIN roles r ON r.id = u.id_role
            LEFT JOIN clients c ON c.id_user = u.id
            WHERE u.id = ?
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    public function findByEmail(string $email): ?array
    {
        $sql = '
            SELECT
                u.id,
                u.nom,
                u.prenom,
                u.email,
                u.password,
                u.id_role,
                r.role
            FROM users u
            INNER JOIN roles r ON r.id = u.id_role
            WHERE u.email = ?
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([trim(strtolower($email))]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    public function authenticate(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);

        if ($user === null || empty($user['password'])) {
            return null;
        }

        if (!password_verify($password, (string) $user['password'])) {
            return null;
        }

        unset($user['password']);
        return $user;
    }

    public function hasRole(?array $sessionUser, string $roleName): bool
    {
        return is_array($sessionUser) && (string) ($sessionUser['role'] ?? '') === $roleName;
    }

    public function create(array $data): int
    {
        $this->pdo->beginTransaction();

        try {
            $sql = '
                INSERT INTO users (nom, prenom, email, password, id_role)
                VALUES (:nom, :prenom, :email, :password, :id_role)
            ';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':nom'      => trim((string) $data['nom']),
                ':prenom'   => trim((string) $data['prenom']),
                ':email'    => trim(strtolower((string) $data['email'])),
                ':password' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
                ':id_role'  => (int) $data['id_role'],
            ]);

            $userId = (int) $this->pdo->lastInsertId();

            if (!empty($data['role']) && (string) $data['role'] === 'client') {
                $stmtClient = $this->pdo->prepare('
                    INSERT INTO clients (id_user, telephone)
                    VALUES (:id_user, :telephone)
                ');
                $stmtClient->execute([
                    ':id_user'   => $userId,
                    ':telephone' => trim((string) ($data['telephone'] ?? '')),
                ]);
            }

            $this->pdo->commit();
            return $userId;
        } catch (\PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): bool
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return false;
        }

        $this->pdo->beginTransaction();

        try {
            if (!empty($data['password'])) {
                $sql = '
                    UPDATE users
                    SET nom = :nom, prenom = :prenom, email = :email, password = :password, id_role = :id_role
                    WHERE id = :id
                ';
                $params = [
                    ':id'       => $id,
                    ':nom'      => trim((string) $data['nom']),
                    ':prenom'   => trim((string) $data['prenom']),
                    ':email'    => trim(strtolower((string) $data['email'])),
                    ':password' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
                    ':id_role'  => (int) $data['id_role'],
                ];
            } else {
                $sql = '
                    UPDATE users
                    SET nom = :nom, prenom = :prenom, email = :email, id_role = :id_role
                    WHERE id = :id
                ';
                $params = [
                    ':id'      => $id,
                    ':nom'     => trim((string) $data['nom']),
                    ':prenom'  => trim((string) $data['prenom']),
                    ':email'   => trim(strtolower((string) $data['email'])),
                    ':id_role' => (int) $data['id_role'],
                ];
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            if (!empty($data['role']) && (string) $data['role'] === 'client') {
                $telephone = trim((string) ($data['telephone'] ?? $existing['telephone'] ?? ''));
                $stmtCheck = $this->pdo->prepare('SELECT id FROM clients WHERE id_user = ?');
                $stmtCheck->execute([$id]);

                if ($stmtCheck->fetch()) {
                    $stmtClient = $this->pdo->prepare('UPDATE clients SET telephone = ? WHERE id_user = ?');
                    $stmtClient->execute([$telephone, $id]);
                } else {
                    $stmtClient = $this->pdo->prepare('INSERT INTO clients (id_user, telephone) VALUES (?, ?)');
                    $stmtClient->execute([$id, $telephone]);
                }
            }

            $this->pdo->commit();
            return true;
        } catch (\PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);

        return $stmt->rowCount() > 0;
    }
}