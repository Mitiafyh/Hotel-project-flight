<?php

namespace app\models;

use Flight;
use PDO;

class DashboardModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Flight::db();
    }

    public function countRegisteredUsers(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM users');

        return (int) $stmt->fetchColumn();
    }

    public function countRoomsByStatus(string $statusName): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            SELECT COUNT(DISTINCT cs.id_chambre)
            FROM chambres_status cs
            INNER JOIN status s ON s.id = cs.id_status
            WHERE s.nom = :status
              AND cs.date_debut <= :now
              AND (cs.date_fin IS NULL OR cs.date_fin >= :now)
        ');
        $stmt->execute([
            ':status' => $statusName,
            ':now' => $now,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function reservationCountsByMonth(string $startDate, string $endDateExclusive): array
    {
        $stmt = $this->pdo->prepare('
            SELECT substr(r.date_debut, 1, 7) AS month_key, COUNT(*) AS reservation_count
            FROM reservations r
            WHERE r.date_debut >= :start_date
              AND r.date_debut < :end_date
            GROUP BY substr(r.date_debut, 1, 7)
            ORDER BY month_key ASC
        ');
        $stmt->execute([
            ':start_date' => $startDate,
            ':end_date' => $endDateExclusive,
        ]);

        $counts = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $counts[(string) $row['month_key']] = (int) $row['reservation_count'];
        }

        return $counts;
    }
}
