<?php

namespace app\models;

use PDO;
use Exception;
use Flight;

class ChambreModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Flight::db();
    }
    public function findAll(): array
    {
        $sql = '
            SELECT
                ch.id,
                ch.numero,
                ch.id_categorie,
                ch.capacite,
                ch.cuisine,
                ch.description,
                ch.prix,
                ch.photo,
                c.nom AS categorie
            FROM chambres AS ch
            JOIN categories AS c ON ch.id_categorie = c.id
            WHERE ch.deleted_at IS NULL AND c.deleted_at IS NULL
            ORDER BY ch.numero ASC
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function searchPage(string $search, string $category, string $availability, string $sort, string $direction, int $limit, int $page): array
    {
        $columns = [
            'numero' => 'ch.numero',
            'prix' => 'ch.prix',
            'capacite' => 'ch.capacite',
            'categorie' => 'c.nom',
        ];
        $order = $columns[$sort] ?? $columns['numero'];
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $limit = min(100, max(1, $limit));
        $page = max(1, $page);
        $from = ' FROM chambres ch JOIN categories c ON ch.id_categorie = c.id';
        $conditions = [];
        $params = [];

        $conditions[] = 'ch.deleted_at IS NULL';
        $conditions[] = 'c.deleted_at IS NULL';

        if ($search !== '') {
            $conditions[] = '(ch.numero LIKE :numero OR c.nom LIKE :categorie)';
            $params[':numero'] = '%' . $search . '%';
            $params[':categorie'] = '%' . $search . '%';
        }
        if ($category !== '') {
            $conditions[] = 'c.nom = :category';
            $params[':category'] = $category;
        }
        if ($availability === 'available') {
            $conditions[] = 'NOT EXISTS (
                SELECT 1 FROM chambres_status cs
                 JOIN status s ON s.id = cs.id_status
                WHERE cs.id_chambre = ch.id
                  AND s.nom IN ("occupée", "non disponible", "en maintenance")
                  AND cs.date_debut <= :availability_now
                  AND (cs.date_fin IS NULL OR cs.date_fin >= :availability_now)
            )';
            $params[':availability_now'] = date('Y-m-d H:i:s');
        } elseif ($availability !== '') {
            $conditions[] = 'EXISTS (
                SELECT 1 FROM chambres_status cs
                 JOIN status s ON s.id = cs.id_status
                WHERE cs.id_chambre = ch.id
                  AND s.nom = :availability
                  AND cs.date_debut <= :availability_now
                  AND (cs.date_fin IS NULL OR cs.date_fin >= :availability_now)
            )';
            $params[':availability'] = $availability;
            $params[':availability_now'] = date('Y-m-d H:i:s');
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $count = $this->pdo->prepare('SELECT COUNT(*)' . $from . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $limit));
        $page = min($page, $pages);
        $stmt = $this->pdo->prepare(
            'SELECT ch.id, ch.numero, ch.id_categorie, ch.capacite, ch.cuisine, ch.description, ch.prix, ch.photo, c.nom AS categorie'
            . $from . $where
            . " ORDER BY $order $direction, ch.id ASC LIMIT :limit OFFSET :offset"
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
                ch.id,
                ch.numero,
                ch.id_categorie,
                ch.capacite,
                ch.cuisine,
                ch.description,
                ch.prix,
                ch.photo,
                c.nom AS categorie
            FROM chambres AS ch
            JOIN categories AS c ON ch.id_categorie = c.id
            WHERE ch.id = ? AND ch.deleted_at IS NULL AND c.deleted_at IS NULL
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }
    public function create(array $data): int
    {
        $sql = '
            INSERT INTO chambres (numero, id_categorie, capacite, cuisine, description, prix, photo)
            VALUES (:numero, :id_categorie, :capacite, :cuisine, :description, :prix, :photo)
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':numero' => $data['numero'],
            ':id_categorie' => $data['id_categorie'],
            ':capacite' => $data['capacite'],
            ':cuisine' => $data['cuisine'],
            ':description' => $data['description'],
            ':prix' => $data['prix'],
            ':photo' => $data['photo'] ?? null,
        ]);

        return (int)$this->pdo->lastInsertId();
    }
    public function findAllCategories(): array
    {
        $sql = 'SELECT id, nom FROM categories WHERE deleted_at IS NULL ORDER BY nom ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function update(int $id, array $data): bool
    {
        $sql = '
            UPDATE chambres
            SET numero = :numero,
                id_categorie = :id_categorie,
                capacite = :capacite,
                cuisine = :cuisine,
                description = :description,
                prix = :prix,
                photo = :photo
            WHERE id = :id
        ';

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':numero' => $data['numero'],
            ':id_categorie' => $data['id_categorie'],
            ':capacite' => $data['capacite'],
            ':cuisine' => $data['cuisine'],
            ':description' => $data['description'],
            ':prix' => $data['prix'],
            ':photo' => $data['photo'] ?? null,
            ':id' => $id,
        ]);
    }
    public function delete(int $id): bool
    {
        $sql = 'UPDATE chambres SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    public function findByIdWithDeleted(int $id): ?array
    {
        $sql = '
            SELECT
                ch.id,
                ch.numero,
                ch.id_categorie,
                ch.capacite,
                ch.cuisine,
                ch.description,
                ch.prix,
                ch.photo,
                ch.deleted_at,
                c.nom AS categorie,
                c.deleted_at AS categorie_deleted_at
            FROM chambres AS ch
            JOIN categories AS c ON ch.id_categorie = c.id
            WHERE ch.id = ?
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    public function forceDelete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM chambres WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }
}
