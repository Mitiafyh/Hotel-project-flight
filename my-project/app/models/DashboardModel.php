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
             JOIN status s ON s.id = cs.id_status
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

    /**
     * Nombre de chambres réservables à cet instant.
     * Une chambre en maintenance, non disponible ou occupée n'entre pas dans le stock.
     */
    public function lowStockAlert(int $threshold): array
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            SELECT
                COUNT(*) AS available_rooms,
                CASE WHEN COUNT(*) <= :threshold THEN 1 ELSE 0 END AS is_low_stock
            FROM chambres ch
            WHERE ch.deleted_at IS NULL
              AND NOT EXISTS (
                  SELECT 1
                  FROM chambres_status cs
                   JOIN status s ON s.id = cs.id_status
                  WHERE cs.id_chambre = ch.id
                    AND s.nom IN ("occupée", "non disponible", "en maintenance")
                    AND cs.date_debut <= :now
                    AND (cs.date_fin IS NULL OR cs.date_fin >= :now)
              )
        ');
        $stmt->execute([
            ':now' => $now,
            ':threshold' => $threshold,
        ]);

        $alert = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'available_rooms' => (int) ($alert['available_rooms'] ?? 0),
            'is_low_stock' => (bool) ($alert['is_low_stock'] ?? false),
        ];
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

    public function countTodayReservations(): int
    {
        $stmt = $this->pdo->query('
            SELECT COUNT(*)
            FROM reservations r
             JOIN chambres ch ON ch.id = r.id_chambre
             JOIN categories cat ON cat.id = ch.id_categorie
            WHERE date(r.date_debut) = date("now", "localtime")
              AND ch.deleted_at IS NULL
              AND cat.deleted_at IS NULL
        ');

        return (int) $stmt->fetchColumn();
    }

    public function totalReservationsRevenue(): float
    {
        $stmt = $this->pdo->query('
            SELECT COALESCE(SUM(
                CASE
                    WHEN (julianday(r.date_fin) - julianday(r.date_debut)) < 1 THEN 1
                    ELSE (julianday(r.date_fin) - julianday(r.date_debut))
                END * ch.prix
            ), 0)
            FROM reservations r
             JOIN chambres ch ON ch.id = r.id_chambre
             JOIN categories cat ON cat.id = ch.id_categorie
            WHERE ch.deleted_at IS NULL
              AND cat.deleted_at IS NULL
        ');

        return (float) $stmt->fetchColumn();
    }

    public function totalReservationsRevenueByPeriod(string $period): float
    {
        $whereDate = '';
        if ($period === 'day') {
            $whereDate = ' AND date(r.date_debut) = date("now", "localtime")';
        } elseif ($period === 'week') {
            $whereDate = ' AND date(r.date_debut) >= date("now", "localtime", "weekday 1", "-7 days") AND date(r.date_debut) < date("now", "localtime", "weekday 1")';
        } elseif ($period === 'month') {
            $whereDate = ' AND strftime("%Y-%m", r.date_debut) = strftime("%Y-%m", "now", "localtime")';
        }

        $stmt = $this->pdo->query('
            SELECT COALESCE(SUM(
                CASE
                    WHEN (julianday(r.date_fin) - julianday(r.date_debut)) < 1 THEN 1
                    ELSE (julianday(r.date_fin) - julianday(r.date_debut))
                END * ch.prix
            ), 0)
            FROM reservations r
             JOIN chambres ch ON ch.id = r.id_chambre
             JOIN categories cat ON cat.id = ch.id_categorie
            WHERE ch.deleted_at IS NULL
              AND cat.deleted_at IS NULL'
            . $whereDate
        );

        return (float) $stmt->fetchColumn();
    }

    public function countPendingReservations(): int
    {
        $stmt = $this->pdo->query('
            SELECT COUNT(*)
            FROM reservations r
             JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
             JOIN status_res sres ON sres.id = sr.id_status_res
             JOIN chambres ch ON ch.id = r.id_chambre
             JOIN categories cat ON cat.id = ch.id_categorie
            WHERE sres.nom = "en attente"
              AND ch.deleted_at IS NULL
              AND cat.deleted_at IS NULL
        ');

        return (int) $stmt->fetchColumn();
    }

    /** Réservations toujours en attente après leur date d'arrivée. */
    public function countLateConfirmationReservations(): int
    {
        $stmt = $this->pdo->query('
            SELECT COUNT(*)
            FROM reservations r
            JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
            JOIN status_res sres ON sres.id = sr.id_status_res
            JOIN chambres ch ON ch.id = r.id_chambre
            JOIN categories cat ON cat.id = ch.id_categorie
            WHERE sres.nom = "en attente"
              AND date(r.date_debut) < date("now", "localtime")
              AND ch.deleted_at IS NULL
              AND cat.deleted_at IS NULL
        ');

        return (int) $stmt->fetchColumn();
    }
}
