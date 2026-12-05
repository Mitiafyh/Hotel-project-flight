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
            ORDER BY ch.numero ASC
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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
            WHERE ch.id = ?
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
        $sql = 'SELECT id, nom FROM categories ORDER BY nom ASC';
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
        $sql = 'DELETE FROM chambres WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}
