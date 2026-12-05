<?php

namespace app\models;

use Flight;
use PDO;

class ClientModel
{
    private PDO $pdo;
    private UserModel $userModel;

    public function __construct(?PDO $pdo = null, ?UserModel $userModel = null)
    {
        $this->pdo = $pdo ?? Flight::db();
        $this->userModel = $userModel ?? new UserModel($this->pdo);
    }

    public function findAll(): array
    {
        $sql = '
            SELECT
                c.id,
                c.id_user,
                c.telephone,
                c.date_creation,
                u.nom,
                u.prenom,
                u.email
            FROM clients c
            INNER JOIN users u ON u.id = c.id_user
            ORDER BY c.id DESC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        $sql = '
            SELECT
                c.id,
                c.id_user,
                c.telephone,
                c.date_creation,
                u.nom,
                u.prenom,
                u.email
            FROM clients c
            INNER JOIN users u ON u.id = c.id_user
            WHERE c.id = ?
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    public function create(array $data): int
    {
        $roleClient = $this->userModel->findRoleByName('client');
        if ($roleClient === null) {
            throw new \RuntimeException("Rôle 'client' introuvable.");
        }

        // Création sécurisée via UserModel avec rôle 'client' forcé
        $userId = $this->userModel->create([
            'nom'       => $data['nom'],
            'prenom'    => $data['prenom'],
            'email'     => $data['email'],
            'password'  => $data['password'],
            'id_role'   => (int) $roleClient['id'],
            'role'      => 'client',
            'telephone' => $data['telephone'],
        ]);

        $stmt = $this->pdo->prepare('SELECT id FROM clients WHERE id_user = ? LIMIT 1');
        $stmt->execute([$userId]);

        return (int) $stmt->fetchColumn();
    }

    public function update(int $id, array $data): bool
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return false;
        }

        $roleClient = $this->userModel->findRoleByName('client');
        if ($roleClient === null) {
            throw new \RuntimeException("Rôle 'client' introuvable.");
        }

        return $this->userModel->update((int) $existing['id_user'], [
            'nom'       => $data['nom'],
            'prenom'    => $data['prenom'],
            'email'     => $data['email'],
            'password'  => $data['password'] ?? '',
            'id_role'   => (int) $roleClient['id'],
            'role'      => 'client',
            'telephone' => $data['telephone'],
        ]);
    }

    public function delete(int $id): bool
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return false;
        }

        $this->pdo->beginTransaction();

        try {
            // Échoue si le client a des réservations (ON DELETE RESTRICT)
            $stmtClient = $this->pdo->prepare('DELETE FROM clients WHERE id = ?');
            $stmtClient->execute([$id]);

            $stmtUser = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmtUser->execute([(int) $existing['id_user']]);

            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}