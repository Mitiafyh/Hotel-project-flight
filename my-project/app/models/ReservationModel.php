<?php

namespace app\models;

use DateTime;
use Flight;
use PDO;

class ReservationModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Flight::db();
    }

    public function findClientByUserId(int $userId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT c.id, c.id_user, c.telephone, u.nom, u.prenom, u.email
            FROM clients c
            INNER JOIN users u ON u.id = c.id_user
            WHERE c.id_user = ? AND c.statut = "actif"
            LIMIT 1
        ');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    private function findStatusResIdByName(string $nom): int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM status_res WHERE nom = ? LIMIT 1');
        $stmt->execute([$nom]);
        $id = (int) $stmt->fetchColumn();

        if ($id <= 0) {
            throw new \RuntimeException("Statut de réservation introuvable : " . $nom);
        }

        return $id;
    }

    public function isChambreDisponible(int $idChambre, string $dateDebut, string $dateFin, ?int $reservationId = null): bool
    {
        $sqlStatus = "
            SELECT COUNT(*)
            FROM chambres_status cs
            INNER JOIN status s ON s.id = cs.id_status
            WHERE cs.id_chambre = :id_chambre
              AND cs.date_debut < :date_fin
              AND COALESCE(cs.date_fin, '9999-12-31 23:59:59') > :date_debut
              AND s.nom IN ('en maintenance', 'non disponible', 'occupée')
        ";
        $stmtStatus = $this->pdo->prepare($sqlStatus);
        $stmtStatus->execute([
            ':id_chambre' => $idChambre,
            ':date_debut' => $dateDebut,
            ':date_fin' => $dateFin,
        ]);
        if ((int) $stmtStatus->fetchColumn() > 0) {
            return false;
        }

        $sql = "
            SELECT COUNT(*)
            FROM reservations r
            INNER JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
            INNER JOIN status_res sres ON sres.id = sr.id_status_res
            WHERE r.id_chambre = :id_chambre
                            AND sres.nom IN ('en attente', 'confirmée')
                            AND (:reservation_id IS NULL OR r.id != :reservation_id)
              AND r.date_debut < :date_fin
              AND r.date_fin > :date_debut
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_chambre' => $idChambre,
            ':date_debut' => $dateDebut,
            ':date_fin'   => $dateFin,
            ':reservation_id' => $reservationId,
        ]);

        return (int) $stmt->fetchColumn() === 0;
    }

    public function addAvailabilityToRooms(array $chambres): array
    {
        foreach ($chambres as &$chambre) {
            $availability = $this->getRoomAvailability((int) $chambre['id']);
            $chambre['disponible_maintenant'] = $availability['disponible'];
            $chambre['prochaine_disponibilite'] = $availability['prochaine_disponibilite'];
        }
        unset($chambre);

        return $chambres;
    }

    public function getRoomAvailability(int $idChambre): array
    {
        $now = new DateTime();
        $nowText = $now->format('Y-m-d H:i:s');
        $nextSecond = (clone $now)->modify('+1 second')->format('Y-m-d H:i:s');
        $available = $this->isChambreDisponible($idChambre, $nowText, $nextSecond);

        return [
            'disponible' => $available,
            'prochaine_disponibilite' => $available
                ? null
                : $this->findNextAvailableDate($idChambre, $nowText, $nextSecond),
        ];
    }

    public function findNextAvailableDate(int $idChambre, string $dateDebut, string $dateFin): ?string
    {
        $start = new DateTime($dateDebut);
        $end = new DateTime($dateFin);
        $durationSeconds = $end->getTimestamp() - $start->getTimestamp();
        if ($durationSeconds <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare("
            SELECT r.date_debut, r.date_fin, 0 AS indefinite
            FROM reservations r
            INNER JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
            INNER JOIN status_res sres ON sres.id = sr.id_status_res
            WHERE r.id_chambre = :reservation_room
              AND sres.nom IN ('en attente', 'confirmée')
            UNION ALL
            SELECT cs.date_debut, cs.date_fin, CASE WHEN cs.date_fin IS NULL THEN 1 ELSE 0 END AS indefinite
            FROM chambres_status cs
            INNER JOIN status s ON s.id = cs.id_status
            WHERE cs.id_chambre = :status_room
              AND s.nom IN ('en maintenance', 'non disponible', 'occupée')
        ");
        $stmt->execute([
            ':reservation_room' => $idChambre,
            ':status_room' => $idChambre,
        ]);
        $periods = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $candidate = clone $start;

        for ($attempt = 0; $attempt <= count($periods); $attempt++) {
            $candidateEnd = (clone $candidate)->modify('+' . $durationSeconds . ' seconds');
            $latestConflictEnd = null;

            foreach ($periods as $period) {
                $periodStart = new DateTime((string) $period['date_debut']);
                $periodEnd = $period['date_fin'] !== null
                    ? new DateTime((string) $period['date_fin'])
                    : null;

                if ($periodStart >= $candidateEnd || ($periodEnd !== null && $periodEnd <= $candidate)) {
                    continue;
                }

                if ($periodEnd === null || (int) $period['indefinite'] === 1) {
                    return null;
                }

                if ($latestConflictEnd === null || $periodEnd > $latestConflictEnd) {
                    $latestConflictEnd = $periodEnd;
                }
            }

            if ($latestConflictEnd === null) {
                return $candidate->format('Y-m-d H:i:s');
            }

            $candidate = $latestConflictEnd;
        }

        return null;
    }

    public function findByClientId(int $idClient): array
    {
        $sql = '
            SELECT
                r.id,
                r.id_chambre,
                r.date_debut,
                r.date_fin,
                ch.numero AS chambre_numero,
                ch.prix AS chambre_prix,
                cat.nom AS categorie_nom,
                sres.nom AS statut
            FROM reservations r
            INNER JOIN chambres ch ON ch.id = r.id_chambre
            INNER JOIN categories cat ON cat.id = ch.id_categorie
                        INNER JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
                        INNER JOIN status_res sres ON sres.id = sr.id_status_res
                        WHERE r.id_client = ?
                            AND ch.statut = "actif"
                            AND cat.statut = "actif"
            ORDER BY r.date_debut DESC, r.id DESC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$idClient]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $d1 = new DateTime((string) $row['date_debut']);
            $d2 = new DateTime((string) $row['date_fin']);
            $nuits = max(1, (int) $d1->diff($d2)->days);
            $row['nuits'] = $nuits;
            $row['montant_total'] = $nuits * (float) $row['chambre_prix'];
        }
        unset($row);

        return $rows;
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query('
            SELECT
                r.id,
                r.id_chambre,
                r.date_debut,
                r.date_fin,
                ch.numero AS chambre_numero,
                ch.prix AS chambre_prix,
                cat.nom AS categorie_nom,
                c.id AS client_id,
                u.nom AS client_nom,
                u.prenom AS client_prenom,
                sres.nom AS statut
            FROM reservations r
            INNER JOIN chambres ch ON ch.id = r.id_chambre
            INNER JOIN categories cat ON cat.id = ch.id_categorie
            INNER JOIN clients c ON c.id = r.id_client
            INNER JOIN users u ON u.id = c.id_user
                        INNER JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
                        INNER JOIN status_res sres ON sres.id = sr.id_status_res
                        WHERE ch.statut = "actif"
                            AND cat.statut = "actif"
                            AND c.statut = "actif"
            ORDER BY r.date_debut DESC, r.id DESC
        ');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $d1 = new DateTime((string) $row['date_debut']);
            $d2 = new DateTime((string) $row['date_fin']);
            $row['nuits'] = max(1, (int) $d1->diff($d2)->days);
            $row['montant_total'] = $row['nuits'] * (float) $row['chambre_prix'];
        }
        unset($row);

        return $rows;
    }

    public function searchPage(string $search, string $status, string $sort, string $direction, int $limit, int $page): array
    {
        $columns = [
            'date' => 'r.date_debut',
            'chambre' => 'ch.numero',
            'client' => 'u.nom',
            'statut' => 'sres.nom',
            'montant' => '(julianday(r.date_fin) - julianday(r.date_debut)) * ch.prix',
        ];
        $order = $columns[$sort] ?? $columns['date'];
        $direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';
        $limit = min(100, max(1, $limit));
        $page = max(1, $page);
        $from = '
            FROM reservations r
            JOIN chambres ch ON ch.id = r.id_chambre
            JOIN categories cat ON cat.id = ch.id_categorie
            JOIN clients c ON c.id = r.id_client
            JOIN users u ON u.id = c.id_user
            JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
            JOIN status_res sres ON sres.id = sr.id_status_res
        ';
        $conditions = [];
        $params = [];

        $conditions[] = 'ch.statut = :chambre_actif';
        $params[':chambre_actif'] = 'actif';
        $conditions[] = 'cat.statut = :categorie_actif';
        $params[':categorie_actif'] = 'actif';
        $conditions[] = 'c.statut = :client_actif';
        $params[':client_actif'] = 'actif';

        if ($search !== '') {
            $conditions[] = '(u.nom LIKE :nom OR u.prenom LIKE :prenom OR ch.numero LIKE :numero)';
            $pattern = '%' . $search . '%';
            $params[':nom'] = $pattern;
            $params[':prenom'] = $pattern;
            $params[':numero'] = $pattern;
        }
        if ($status !== '') {
            $conditions[] = 'sres.nom = :status';
            $params[':status'] = $status;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $count = $this->pdo->prepare('SELECT COUNT(*)' . $from . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $limit));
        $page = min($page, $pages);
        $stmt = $this->pdo->prepare(
            'SELECT r.id, r.id_chambre, r.date_debut, r.date_fin,
                    ch.numero AS chambre_numero, ch.prix AS chambre_prix,
                    cat.nom AS categorie_nom, c.id AS client_id,
                    u.nom AS client_nom, u.prenom AS client_prenom, sres.nom AS statut'
            . $from . $where
            . " ORDER BY $order $direction, r.id DESC LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $start = new DateTime((string) $row['date_debut']);
            $end = new DateTime((string) $row['date_fin']);
            $row['nuits'] = max(1, (int) $start->diff($end)->days);
            $row['montant_total'] = $row['nuits'] * (float) $row['chambre_prix'];
        }
        unset($row);

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public function create(array $data): int
    {
        $this->pdo->beginTransaction();

        try {
            if (!$this->isChambreDisponible(
                (int) $data['id_chambre'],
                (string) $data['date_debut'],
                (string) $data['date_fin']
            )) {
                throw new \RuntimeException('Cette chambre est indisponible sur ces dates.');
            }

            $stmt = $this->pdo->prepare('
                INSERT INTO reservations (id_client, id_chambre, date_debut, date_fin)
                VALUES (:id_client, :id_chambre, :date_debut, :date_fin)
            ');
            $stmt->execute([
                ':id_client'  => (int) $data['id_client'],
                ':id_chambre' => (int) $data['id_chambre'],
                ':date_debut' => $data['date_debut'],
                ':date_fin'   => $data['date_fin'],
            ]);

            $reservationId = (int) $this->pdo->lastInsertId();
            $idStatusAttente = $this->findStatusResIdByName('en attente');

            $stmtStatus = $this->pdo->prepare('
                INSERT INTO status_reservations (id_reservation, id_status_res)
                VALUES (:id_reservation, :id_status_res)
            ');
            $stmtStatus->execute([
                ':id_reservation' => $reservationId,
                ':id_status_res'  => $idStatusAttente,
            ]);

            $this->pdo->commit();
            return $reservationId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function confirmByStaff(int $reservationId): bool
    {
        $this->pdo->beginTransaction();

        try {
            $stmtReservation = $this->pdo->prepare("
                SELECT r.id_chambre, r.date_debut, r.date_fin, sr.id AS status_id
                FROM reservations r
                INNER JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
                INNER JOIN status_res sres ON sres.id = sr.id_status_res
                WHERE r.id = :id_reservation
                  AND sres.nom = 'en attente'
                LIMIT 1
            ");
            $stmtReservation->execute([':id_reservation' => $reservationId]);
            $reservation = $stmtReservation->fetch(PDO::FETCH_ASSOC);

            if ($reservation === false || !$this->isChambreDisponible(
                (int) $reservation['id_chambre'],
                (string) $reservation['date_debut'],
                (string) $reservation['date_fin'],
                $reservationId
            )) {
                $this->pdo->rollBack();
                return false;
            }

            $this->closeReservationStatus((int) $reservation['status_id']);

            $idStatusConfirmee = $this->findStatusResIdByName('confirmée');
            $stmtStatus = $this->pdo->prepare('
                INSERT INTO status_reservations (id_reservation, id_status_res)
                VALUES (:id_reservation, :id_status_res)
            ');
            $stmtStatus->execute([
                ':id_reservation' => $reservationId,
                ':id_status_res' => $idStatusConfirmee,
            ]);

            $idStatusNonDisponible = $this->findOrCreateRoomStatusId('non disponible');
            $stmtRoomStatus = $this->pdo->prepare('
                INSERT INTO chambres_status (id_chambre, id_status, date_debut, date_fin)
                VALUES (:id_chambre, :id_status, :date_debut, :date_fin)
            ');
            $stmtRoomStatus->execute([
                ':id_chambre' => (int) $reservation['id_chambre'],
                ':id_status' => $idStatusNonDisponible,
                ':date_debut' => $reservation['date_debut'],
                ':date_fin' => $reservation['date_fin'],
            ]);

            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function cancelByClient(int $reservationId, int $idClient): bool
    {
        return $this->cancel($reservationId, $idClient);
    }

    public function cancelByStaff(int $reservationId): bool
    {
        return $this->cancel($reservationId, null);
    }

    private function cancel(int $reservationId, ?int $idClient): bool
    {
        $this->pdo->beginTransaction();

        try {
            $clientFilter = $idClient === null ? '' : 'AND r.id_client = :id_client';
            $stmtCheck = $this->pdo->prepare("
                SELECT r.id_chambre, r.date_debut, r.date_fin, sr.id AS status_id, sres.nom AS statut
                FROM reservations r
                INNER JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
                INNER JOIN status_res sres ON sres.id = sr.id_status_res
                WHERE r.id = :id_reservation
                  AND sres.nom IN ('en attente', 'confirmée')
                  $clientFilter
                LIMIT 1
            ");
            $params = [':id_reservation' => $reservationId];
            if ($idClient !== null) {
                $params[':id_client'] = $idClient;
            }
            $stmtCheck->execute($params);
            $reservation = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if ($reservation === false) {
                $this->pdo->rollBack();
                return false;
            }

            $this->closeReservationStatus((int) $reservation['status_id']);

            $idStatusAnnulee = $this->findStatusResIdByName('annulée');
            $stmtInsert = $this->pdo->prepare('
                INSERT INTO status_reservations (id_reservation, id_status_res)
                VALUES (:id_reservation, :id_status_res)
            ');
            $stmtInsert->execute([
                ':id_reservation' => $reservationId,
                ':id_status_res' => $idStatusAnnulee,
            ]);

            if ($reservation['statut'] === 'confirmée') {
                $this->releaseRoomStatus(
                    (int) $reservation['id_chambre'],
                    (string) $reservation['date_debut'],
                    (string) $reservation['date_fin']
                );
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

    private function closeReservationStatus(int $statusId): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE status_reservations
            SET date_fin = CASE
                WHEN CURRENT_TIMESTAMP <= date_debut THEN datetime(date_debut, '+1 second')
                ELSE CURRENT_TIMESTAMP
            END
            WHERE id = ?
        ");
        $stmt->execute([$statusId]);
    }

    private function findOrCreateRoomStatusId(string $nom): int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM status WHERE nom = ? LIMIT 1');
        $stmt->execute([$nom]);
        $id = (int) $stmt->fetchColumn();

        if ($id > 0) {
            return $id;
        }

        $stmt = $this->pdo->prepare('INSERT INTO status (nom) VALUES (?)');
        $stmt->execute([$nom]);

        return (int) $this->pdo->lastInsertId();
    }

    private function releaseRoomStatus(int $idChambre, string $dateDebut, string $dateFin): void
    {
        $stmtStatus = $this->pdo->prepare("SELECT id FROM status WHERE nom = 'non disponible' LIMIT 1");
        $stmtStatus->execute();
        $idStatus = (int) $stmtStatus->fetchColumn();
        if ($idStatus <= 0) {
            return;
        }

        $stmt = $this->pdo->prepare('
            SELECT id FROM chambres_status
            WHERE id_chambre = :id_chambre
              AND id_status = :id_status
              AND date_debut = :date_debut
              AND date_fin = :date_fin
            LIMIT 1
        ');
        $stmt->execute([
            ':id_chambre' => $idChambre,
            ':id_status' => $idStatus,
            ':date_debut' => $dateDebut,
            ':date_fin' => $dateFin,
        ]);
        $roomStatusId = (int) $stmt->fetchColumn();
        if ($roomStatusId <= 0) {
            return;
        }

        $now = new DateTime();
        $start = new DateTime($dateDebut);
        $end = new DateTime($dateFin);

        if ($now <= $start) {
            $stmt = $this->pdo->prepare('DELETE FROM chambres_status WHERE id = ?');
            $stmt->execute([$roomStatusId]);
        } elseif ($now < $end) {
            $stmt = $this->pdo->prepare('UPDATE chambres_status SET date_fin = ? WHERE id = ?');
            $stmt->execute([$now->format('Y-m-d H:i:s'), $roomStatusId]);
        }
    }
}
