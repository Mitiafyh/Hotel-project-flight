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
            WHERE c.deleted_at IS NULL
            ORDER BY c.id DESC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function searchPage(string $search, string $sort, string $direction, int $limit, int $page): array
    {
        $columns = [
            'id' => 'c.id',
            'nom' => 'u.nom',
            'prenom' => 'u.prenom',
            'email' => 'u.email',
            'telephone' => 'c.telephone',
            'date' => 'c.date_creation',
        ];
        $order = $columns[$sort] ?? $columns['id'];
        $direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';
        $limit = min(100, max(1, $limit));
        $page = max(1, $page);
        $from = ' FROM clients c INNER JOIN users u ON u.id = c.id_user';
        $conditions = [];
        $params = [];

        $conditions[] = 'c.deleted_at IS NULL';

        if ($search !== '') {
            $conditions[] = '(u.nom LIKE :nom OR u.prenom LIKE :prenom OR u.email LIKE :email OR c.telephone LIKE :telephone)';
            $pattern = '%' . $search . '%';
            $params[':nom'] = $pattern;
            $params[':prenom'] = $pattern;
            $params[':email'] = $pattern;
            $params[':telephone'] = $pattern;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $count = $this->pdo->prepare('SELECT COUNT(*)' . $from . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $limit));
        $page = min($page, $pages);
        $stmt = $this->pdo->prepare(
            'SELECT c.id, c.id_user, c.telephone, c.date_creation, u.nom, u.prenom, u.email'
            . $from . $where
            . " ORDER BY $order $direction, c.id DESC LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $limit, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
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
            WHERE c.id = ? AND c.deleted_at IS NULL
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

        $stmt = $this->pdo->prepare('UPDATE clients SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        return $stmt->execute([':id' => $id]);
    }

    public function findByIdWithDeleted(int $id): ?array
    {
        $sql = '
            SELECT
                c.id,
                c.id_user,
                c.telephone,
                c.date_creation,
                c.deleted_at,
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

    public function forceDelete(int $id): bool
    {
        $existing = $this->findByIdWithDeleted($id);
        if ($existing === null) {
            return false;
        }

        $this->pdo->beginTransaction();

        try {
            $this->pdo->prepare('DELETE FROM reservation_ligne WHERE id_client = :id AND id_reservation IS NULL')
                ->execute([':id' => $id]);
            $stmtClient = $this->pdo->prepare('DELETE FROM clients WHERE id = :id');
            $stmtClient->execute([':id' => $id]);

            if ($stmtClient->rowCount() <= 0) {
                $this->pdo->rollBack();
                return false;
            }

            $stmtUser = $this->pdo->prepare('DELETE FROM users WHERE id = :id_user');
            $ok = $stmtUser->execute([':id_user' => (int) $existing['id_user']]);
            if (!$ok) {
                $this->pdo->rollBack();
                return false;
            }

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
