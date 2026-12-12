<?php

namespace app\models;

use Flight;
use PDO;

class TrashModel
{
    private PDO $pdo;

    private const TYPES = ['chambres', 'clients', 'users'];

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Flight::db();
    }

    public function findAll(string $type = 'all'): array
    {
        $types = $type === 'all' ? self::TYPES : [$type];
        if (array_diff($types, self::TYPES) !== []) return [];

        $items = [];
        foreach ($types as $itemType) {
            $items = array_merge($items, $this->findByType($itemType));
        }
        usort($items, static fn (array $a, array $b): int => strcmp((string) $b['deleted_at'], (string) $a['deleted_at']));
        return $items;
    }

    public function findDeleted(string $type, int $id): ?array
    {
        if (!in_array($type, self::TYPES, true)) return null;
        foreach ($this->findByType($type, $id) as $item) {
            if ((int) $item['id'] === $id) return $item;
        }
        return null;
    }

    public function restore(string $type, int $id): bool
    {
        if ($this->findDeleted($type, $id) === null) return false;
        $table = $this->tableFor($type);
        $stmt = $this->pdo->prepare("UPDATE {$table} SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL");
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    public function forceDelete(string $type, int $id): bool
    {
        $item = $this->findDeleted($type, $id);
        if ($item === null) return false;

        if ($type === 'clients') {
            $this->pdo->beginTransaction();
            try {
                $this->pdo->prepare('DELETE FROM reservation_ligne WHERE id_client = ? AND id_reservation IS NULL')
                    ->execute([$id]);
                $deleteClient = $this->pdo->prepare('DELETE FROM clients WHERE id = ? AND deleted_at IS NOT NULL');
                $deleteClient->execute([$id]);
                if ($deleteClient->rowCount() !== 1) {
                    $this->pdo->rollBack();
                    return false;
                }
                $this->pdo->prepare('DELETE FROM users WHERE id = ?')->execute([(int) $item['id_user']]);
                $this->pdo->commit();
                return true;
            } catch (\Throwable $e) {
                if ($this->pdo->inTransaction()) $this->pdo->rollBack();
                throw $e;
            }
        }

        if ($type === 'users') {
            $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = ? AND deleted_at IS NOT NULL');
            $stmt->execute([$id]);
            return $stmt->rowCount() === 1;
        }

        $table = $this->tableFor($type);
        $stmt = $this->pdo->prepare("DELETE FROM {$table} WHERE id = ? AND deleted_at IS NOT NULL");
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    private function findByType(string $type, ?int $id = null): array
    {
        $filter = $id === null ? '' : ' AND ' . ($type === 'chambres' ? 'ch' : ($type === 'clients' ? 'cl' : 'u')) . '.id = :id';
        if ($type === 'chambres') {
            $sql = "SELECT 'chambres' AS entity_type, ch.id, ch.photo, ch.numero,
                           'Chambre ' || ch.numero || ' (' || COALESCE(cat.nom, 'catégorie supprimée') || ')' AS label,
                           ch.deleted_at
                    FROM chambres ch LEFT JOIN categories cat ON cat.id = ch.id_categorie
                    WHERE ch.deleted_at IS NOT NULL{$filter}
                    ORDER BY ch.deleted_at DESC";
        } elseif ($type === 'clients') {
            $sql = "SELECT 'clients' AS entity_type, cl.id, cl.id_user,
                           COALESCE(u.prenom || ' ' || u.nom, 'Client #' || cl.id) || ' (' || COALESCE(u.email, cl.telephone) || ')' AS label,
                           cl.deleted_at
                    FROM clients cl LEFT JOIN users u ON u.id = cl.id_user
                    WHERE cl.deleted_at IS NOT NULL{$filter}
                    ORDER BY cl.deleted_at DESC";
        } elseif ($type === 'users') {
            $sql = "SELECT 'users' AS entity_type, u.id, NULL AS photo, NULL AS numero,
                           u.prenom || ' ' || u.nom || ' (' || u.email || ')' AS label,
                           u.deleted_at
                    FROM users u
                    WHERE u.deleted_at IS NOT NULL
                      AND NOT EXISTS (SELECT 1 FROM clients cl WHERE cl.id_user = u.id)
                      {$filter}
                    ORDER BY u.deleted_at DESC";
        } else {
            return [];
        }

        $stmt = $this->pdo->prepare($sql);
        if ($id !== null) $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function tableFor(string $type): string
    {
        $tables = ['chambres' => 'chambres', 'clients' => 'clients', 'users' => 'users'];
        if (!isset($tables[$type])) {
            throw new \InvalidArgumentException('Type de corbeille invalide.');
        }
        return $tables[$type];
    }
}
