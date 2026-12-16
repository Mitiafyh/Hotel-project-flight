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
            WHERE c.id_user = ? AND c.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    private static function findStatusResIdByName(string $nom): int
    {
        $stmt = Flight::db()->prepare('SELECT id FROM status_res WHERE nom = ? LIMIT 1');
        $stmt->execute([$nom]);
        $id = (int) $stmt->fetchColumn();

        if ($id <= 0) {
            throw new \RuntimeException("Statut de réservation introuvable : " . $nom);
        }

        return $id;
    }

    public function addReservationLine(int $clientId, int $roomId, string $dateStart, string $dateEnd): string
    {
        $this->pdo->beginTransaction();
        try {
            $draftStmt = $this->pdo->prepare('
                SELECT groupe_id FROM reservation_ligne
                WHERE id_client = ? AND id_reservation IS NULL
                ORDER BY id DESC LIMIT 1
            ');
            $draftStmt->execute([$clientId]);
            $groupId = $draftStmt->fetchColumn();
            if ($groupId === false) {
                $groupId = bin2hex(random_bytes(16));
            }

            $roomStmt = $this->pdo->prepare('
                SELECT ch.prix FROM chambres ch
                JOIN categories cat ON cat.id = ch.id_categorie
                WHERE ch.id = ? AND ch.statut = "actif" AND cat.statut = "actif"
                LIMIT 1
            ');
            $roomStmt->execute([$roomId]);
            $unitPrice = $roomStmt->fetchColumn();
            if ($unitPrice === false) {
                throw new \RuntimeException('Chambre introuvable ou inactive.');
            }
            if (!$this->isChambreDisponible($roomId, $dateStart, $dateEnd)) {
                throw new \RuntimeException('La chambre n’est pas disponible à ces dates.');
            }

            $overlap = $this->pdo->prepare('
                SELECT COUNT(*) FROM reservation_ligne
                WHERE groupe_id = :group_id AND id_chambre = :room_id
                  AND id_reservation IS NULL
                  AND date_debut < :date_end AND date_fin > :date_start
            ');
            $overlap->execute([
                ':group_id' => $groupId,
                ':room_id' => $roomId,
                ':date_start' => $dateStart,
                ':date_end' => $dateEnd,
            ]);
            if ((int) $overlap->fetchColumn() > 0) {
                throw new \RuntimeException('Cette chambre figure déjà dans le panier sur une période qui chevauche ces dates.');
            }

            $insert = $this->pdo->prepare('
                INSERT INTO reservation_ligne (groupe_id, id_client, id_chambre, date_debut, date_fin, prix_unitaire)
                VALUES (:group_id, :client_id, :room_id, :date_start, :date_end, :unit_price)
            ');
            $insert->execute([
                ':group_id' => $groupId,
                ':client_id' => $clientId,
                ':room_id' => $roomId,
                ':date_start' => $dateStart,
                ':date_end' => $dateEnd,
                ':unit_price' => $unitPrice,
            ]);
            $this->pdo->commit();
            return (string) $groupId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function findDraftReservationGroup(int $clientId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT groupe_id FROM reservation_ligne
            WHERE id_client = ? AND id_reservation IS NULL
            ORDER BY id DESC LIMIT 1
        ');
        $stmt->execute([$clientId]);
        $groupId = $stmt->fetchColumn();
        return $groupId === false ? null : $this->findReservationGroup((string) $groupId, $clientId);
    }

    public function removeDraftReservationLine(int $clientId, string $groupId, int $lineId): bool
    {
        $stmt = $this->pdo->prepare('
            DELETE FROM reservation_ligne
            WHERE id = :line_id AND groupe_id = :group_id
              AND id_client = :client_id AND id_reservation IS NULL
        ');
        $stmt->execute([
            ':line_id' => $lineId,
            ':group_id' => $groupId,
            ':client_id' => $clientId,
        ]);
        return $stmt->rowCount() === 1;
    }

    public function confirmReservationGroup(int $clientId, string $groupId, ?int $actorUserId = null): bool
    {
        $this->pdo->beginTransaction();
        try {
            $stmtLines = $this->pdo->prepare('
                SELECT * FROM reservation_ligne
                WHERE groupe_id = :group_id AND id_client = :client_id AND id_reservation IS NULL
                ORDER BY id ASC
            ');
            $stmtLines->execute([':group_id' => $groupId, ':client_id' => $clientId]);
            $lines = $stmtLines->fetchAll(PDO::FETCH_ASSOC);
            if ($lines === []) {
                $this->pdo->rollBack();
                return false;
            }

            $pendingStatusId = $this->findStatusResIdByName('en attente');
            $insertReservation = $this->pdo->prepare('
                INSERT INTO reservations (id_client, id_chambre, date_debut, date_fin)
                VALUES (:client_id, :room_id, :date_start, :date_end)
            ');
            $insertStatus = $this->pdo->prepare('
                INSERT INTO status_reservations (id_reservation, id_status_res)
                VALUES (:reservation_id, :status_id)
            ');
            $linkReservation = $this->pdo->prepare('UPDATE reservation_ligne SET id_reservation = ? WHERE id = ?');

            foreach ($lines as $line) {
                if (!$this->isChambreDisponible(
                    (int) $line['id_chambre'],
                    (string) $line['date_debut'],
                    (string) $line['date_fin']
                )) {
                    throw new \RuntimeException('Une chambre n’est plus disponible aux dates demandées.');
                }
                $insertReservation->execute([
                    ':client_id' => $clientId,
                    ':room_id' => (int) $line['id_chambre'],
                    ':date_start' => $line['date_debut'],
                    ':date_end' => $line['date_fin'],
                ]);
                $reservationId = (int) $this->pdo->lastInsertId();
                $insertStatus->execute([
                    ':reservation_id' => $reservationId,
                    ':status_id' => $pendingStatusId,
                ]);
                $this->recordStatusHistory(
                    $reservationId,
                    null,
                    'en attente',
                    $actorUserId ?? $this->findUserIdByClientId($clientId)
                );
                $linkReservation->execute([$reservationId, (int) $line['id']]);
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

    public function findReservationGroup(string $groupId, ?int $clientId = null): ?array
    {
        $sql = '
            SELECT rl.*, ch.numero AS chambre_numero, cat.nom AS categorie_nom,
                   c.id AS client_id,
                   COALESCE(u.nom, \'Client supprimé\') AS client_nom,
                   COALESCE(u.prenom, \'\') AS client_prenom,
                   COALESCE(u.email, \'\') AS client_email,
                   r.id AS reservation_id, sres.nom AS statut
            FROM reservation_ligne rl
            JOIN chambres ch ON ch.id = rl.id_chambre
            JOIN categories cat ON cat.id = ch.id_categorie
            LEFT JOIN clients c ON c.id = rl.id_client
            LEFT JOIN users u ON u.id = c.id_user
            LEFT JOIN reservations r ON r.id = rl.id_reservation
            LEFT JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
            LEFT JOIN status_res sres ON sres.id = sr.id_status_res
            WHERE rl.groupe_id = :group_id
        ';
        $params = [':group_id' => $groupId];
        if ($clientId !== null) {
            $sql .= ' AND rl.id_client = :client_id';
            $params[':client_id'] = $clientId;
        }
        $sql .= ' ORDER BY rl.id ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $lines = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($lines === []) {
            return null;
        }

        $historyByReservation = $this->findStatusHistoryByReservationIds(array_column($lines, 'reservation_id'));

        $total = 0.0;
        foreach ($lines as &$line) {
            $line['historique_statuts'] = $line['reservation_id'] !== null
                ? ($historyByReservation[(int) $line['reservation_id']] ?? [])
                : [];
            $start = new DateTime(substr((string) $line['date_debut'], 0, 10));
            $end = new DateTime(substr((string) $line['date_fin'], 0, 10));
            $line['nuits'] = max(1, (int) $start->diff($end)->days);
            $line['sous_total'] = $line['nuits'] * (float) $line['prix_unitaire'];
            $total += $line['sous_total'];
        }
        unset($line);

        return [
            'groupe_id' => $groupId,
            'client_id' => $lines[0]['client_id'] === null ? null : (int) $lines[0]['client_id'],
            'client_nom' => (string) $lines[0]['client_nom'],
            'client_prenom' => (string) $lines[0]['client_prenom'],
            'client_email' => (string) $lines[0]['client_email'],
            'lignes' => $lines,
            'total' => $total,
        ];
    }

    public function cancelReservationGroupByStaff(string $groupId, ?int $actorUserId = null): bool
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('
                SELECT r.id, r.id_chambre, r.date_debut, r.date_fin, sr.id AS status_row_id, sres.nom AS statut
                FROM reservation_ligne rl
                JOIN reservations r ON r.id = rl.id_reservation
                JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
                JOIN status_res sres ON sres.id = sr.id_status_res
                WHERE rl.groupe_id = ? AND sres.nom IN ("en attente", "confirmée")
            ');
            $stmt->execute([$groupId]);
            $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($reservations === []) {
                $this->pdo->rollBack();
                return false;
            }

            $cancelledStatusId = $this->findStatusResIdByName('annulée');
            foreach ($reservations as $reservation) {
                $this->closeReservationStatus((int) $reservation['status_row_id']);
                $insert = $this->pdo->prepare('INSERT INTO status_reservations (id_reservation, id_status_res) VALUES (?, ?)');
                $insert->execute([(int) $reservation['id'], $cancelledStatusId]);
                $this->recordStatusHistory(
                    (int) $reservation['id'],
                    (string) $reservation['statut'],
                    'annulée',
                    $actorUserId
                );
                if ($reservation['statut'] === 'confirmée') {
                    $this->releaseRoomStatus(
                        (int) $reservation['id_chambre'],
                        (string) $reservation['date_debut'],
                        (string) $reservation['date_fin']
                    );
                }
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

    public static function isChambreDisponible(int $idChambre, string $dateDebut, string $dateFin, ?int $reservationId = null): bool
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
        $stmtStatus = Flight::db()->prepare($sqlStatus);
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
        $stmt = Flight::db()->prepare($sql);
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

    public static function findByClientId(int $idClient): array
    {
        $sql = '
            SELECT
                r.id,
                r.id_chambre,
                r.date_debut,
                r.date_fin,
                ch.numero AS chambre_numero,
                COALESCE(rl.prix_unitaire, ch.prix) AS chambre_prix,
                rl.groupe_id,
                cat.nom AS categorie_nom,
                sres.nom AS statut
            FROM reservations r
            INNER JOIN chambres ch ON ch.id = r.id_chambre
            INNER JOIN categories cat ON cat.id = ch.id_categorie
            LEFT JOIN reservation_ligne rl ON rl.id_reservation = r.id
                        INNER JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
                        INNER JOIN status_res sres ON sres.id = sr.id_status_res
                        WHERE r.id_client = ?
                            AND ch.deleted_at IS NULL
                            AND cat.deleted_at IS NULL
            ORDER BY r.date_debut DESC, r.id DESC
        ';
        $stmt = Flight::db()->prepare($sql);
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

    public static function findAll(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $stmt = '
            SELECT
                r.id,
                r.id_chambre,
                r.date_debut,
                r.date_fin,
                ch.numero AS chambre_numero,
                COALESCE(rl.prix_unitaire, ch.prix) AS chambre_prix,
                rl.groupe_id,
                cat.nom AS categorie_nom,
                c.id AS client_id,
                COALESCE(u.nom, \'Client supprimé\') AS client_nom,
                COALESCE(u.prenom, \'\') AS client_prenom,
                sres.nom AS statut
            FROM reservations r
            INNER JOIN chambres ch ON ch.id = r.id_chambre
            INNER JOIN categories cat ON cat.id = ch.id_categorie
            LEFT JOIN reservation_ligne rl ON rl.id_reservation = r.id
            LEFT JOIN clients c ON c.id = r.id_client
            LEFT JOIN users u ON u.id = c.id_user
                        INNER JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
                        INNER JOIN status_res sres ON sres.id = sr.id_status_res
                        WHERE ch.deleted_at IS NULL
                            AND cat.deleted_at IS NULL
        ';
        $params = [];

        if ($statut !== null && $statut !== '') {
            $stmt .= ' AND sres.nom = :statut';
            $params[':statut'] = $statut;
        }

        $stmt .= ' ORDER BY r.date_debut DESC, r.id DESC';

        if ($limite !== null) {
            $stmt .= ' LIMIT :limite OFFSET :decalage';
        }

        $stmt = Flight::db()->prepare($stmt);

        foreach ($params as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur, PDO::PARAM_STR);
        }

        if ($limite !== null) {
            $stmt->bindValue(':limite', max(1, $limite), PDO::PARAM_INT);
            $stmt->bindValue(':decalage', max(0, $decalage), PDO::PARAM_INT);
        }

        $stmt->execute();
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

    public function searchPage(string $search, string $status, string $sort, string $direction, int $limit, int $page, bool $lateConfirmationOnly = false): array
    {
        $columns = [
            'date' => 'r.date_debut',
            'chambre' => 'ch.numero',
            'client' => "COALESCE(u.nom, 'Client supprimé')",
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
            LEFT JOIN clients c ON c.id = r.id_client
            LEFT JOIN users u ON u.id = c.id_user
            LEFT JOIN reservation_ligne rl ON rl.id_reservation = r.id
            JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
            JOIN status_res sres ON sres.id = sr.id_status_res
        ';
        $conditions = [];
        $params = [];

        $conditions[] = 'ch.deleted_at IS NULL';
        $conditions[] = 'cat.deleted_at IS NULL';

        if ($search !== '') {
            $conditions[] = '(u.nom LIKE :nom OR u.prenom LIKE :prenom OR ch.numero LIKE :numero OR (r.id_client IS NULL AND :deleted_client LIKE :deleted_client_search))';
            $pattern = '%' . $search . '%';
            $params[':nom'] = $pattern;
            $params[':prenom'] = $pattern;
            $params[':numero'] = $pattern;
            $params[':deleted_client'] = 'Client supprimé';
            $params[':deleted_client_search'] = $pattern;
        }
        if ($status !== '') {
            $conditions[] = 'sres.nom = :status';
            $params[':status'] = $status;
        }
        if ($lateConfirmationOnly) {
            $conditions[] = 'sres.nom = :late_status';
            $conditions[] = 'date(r.date_debut) < date("now", "localtime")';
            $params[':late_status'] = 'en attente';
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $count = $this->pdo->prepare('SELECT COUNT(*)' . $from . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $limit));
        $page = min($page, $pages);
        $stmt = $this->pdo->prepare(
            'SELECT r.id, r.id_chambre, r.date_debut, r.date_fin, rl.groupe_id,
                    ch.numero AS chambre_numero, COALESCE(rl.prix_unitaire, ch.prix) AS chambre_prix,
                    cat.nom AS categorie_nom, c.id AS client_id,
                    COALESCE(u.nom, \'Client supprimé\') AS client_nom,
                    COALESCE(u.prenom, \'\') AS client_prenom, sres.nom AS statut'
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

    public static function create(array $data): int
    {
        return self::createMany([$data])[0];
    }

    public static function createMany(array $reservations, ?int $actorUserId = null): array
    {
        if ($reservations === []) {
            return [];
        }

        Flight::db()->beginTransaction();

        try {
            $stmt = Flight::db()->prepare('
                INSERT INTO reservations (id_client, id_chambre, date_debut, date_fin)
                VALUES (:id_client, :id_chambre, :date_debut, :date_fin)
            ');
            $idStatusAttente = self::findStatusResIdByName('en attente');
            $stmtStatus = Flight::db()->prepare('
                INSERT INTO status_reservations (id_reservation, id_status_res)
                VALUES (:id_reservation, :id_status_res)
            ');

            $reservationIds = [];
            foreach ($reservations as $data) {
                if (!self::isChambreDisponible(
                    (int) $data['id_chambre'],
                    (string) $data['date_debut'],
                    (string) $data['date_fin']
                )) {
                    throw new \RuntimeException('Une chambre est indisponible sur ces dates.');
                }

                $stmt->execute([
                    ':id_client' => (int) $data['id_client'],
                    ':id_chambre' => (int) $data['id_chambre'],
                    ':date_debut' => $data['date_debut'],
                    ':date_fin' => $data['date_fin'],
                ]);
                $reservationId = (int) Flight::db()->lastInsertId();
                $stmtStatus->execute([
                    ':id_reservation' => $reservationId,
                    ':id_status_res' => $idStatusAttente,
                ]);
                self::recordStatusHistory(
                    $reservationId,
                    null,
                    'en attente',
                    $actorUserId ?? self::findUserIdByClientId((int) $data['id_client'])
                );
                $reservationIds[] = $reservationId;
            }

            Flight::db()->commit();
            return $reservationIds;
        } catch (\Throwable $e) {
            if (Flight::db()->inTransaction()) {
                Flight::db()->rollBack();
            }
            throw $e;
        }
    }

    public function confirmByStaff(int $reservationId, ?int $actorUserId = null): bool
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
            $this->recordStatusHistory($reservationId, 'en attente', 'confirmée', $actorUserId);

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

    public  function cancelByClient(int $reservationId, int $idClient, ?int $actorUserId = null): bool
    {
        return Flight::db()->cancel($reservationId, $idClient, $actorUserId);
    }

    public function cancelByStaff(int $reservationId, ?int $actorUserId = null): bool
    {
        return $this->cancel($reservationId, null, $actorUserId);
    }

    public static function cancel(int $reservationId, ?int $idClient, ?int $actorUserId): bool
    {
        Flight::db()->beginTransaction();

        try {
            $clientFilter = $idClient === null ? '' : 'AND r.id_client = :id_client';
            $stmtCheck = Flight::db()->prepare("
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
                Flight::db()->rollBack();
                return false;
            }

            self::closeReservationStatus((int) $reservation['status_id']);

            $idStatusAnnulee = self::findStatusResIdByName('annulée');
            $stmtInsert = Flight::db()->prepare('
                INSERT INTO status_reservations (id_reservation, id_status_res)
                VALUES (:id_reservation, :id_status_res)
            ');
            $stmtInsert->execute([
                ':id_reservation' => $reservationId,
                ':id_status_res' => $idStatusAnnulee,
            ]);
            self::recordStatusHistory(
                $reservationId,
                (string) $reservation['statut'],
                'annulée',
                $actorUserId ?? ($idClient !== null ? self::findUserIdByClientId($idClient) : null)
            );

            if ($reservation['statut'] === 'confirmée') {
                Flight::db()->releaseRoomStatus(
                    (int) $reservation['id_chambre'],
                    (string) $reservation['date_debut'],
                    (string) $reservation['date_fin']
                );
            }

            Flight::db()->commit();
            return true;
        } catch (\Throwable $e) {
            if (Flight::db()->inTransaction()) {
                Flight::db()->rollBack();
            }
            throw $e;
        }
    }

    private static function closeReservationStatus(int $statusId): void
    {
        $stmt = Flight::db()->prepare("
            UPDATE status_reservations
            SET date_fin = CASE
                WHEN CURRENT_TIMESTAMP <= date_debut THEN datetime(date_debut, '+1 second')
                ELSE CURRENT_TIMESTAMP
            END
            WHERE id = ?
        ");
        $stmt->execute([$statusId]);
    }

    public function findStatusHistoryByReservationIds(array $reservationIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $reservationIds), static fn(int $id): bool => $id > 0)));
        if ($ids === []) return [];

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT h.reservation_id, h.old_status, h.new_status, h.changed_at,
                    CASE WHEN u.id IS NULL THEN 'Utilisateur non enregistré' ELSE trim(u.prenom || ' ' || u.nom) END AS actor_name
             FROM reservation_status_history h
             LEFT JOIN users u ON u.id = h.user_id
             WHERE h.reservation_id IN ($placeholders)
             ORDER BY h.changed_at ASC, h.id ASC"
        );
        $stmt->execute($ids);
        $history = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $history[(int) $row['reservation_id']][] = $row;
        }
        return $history;
    }

    private static function recordStatusHistory(int $reservationId, ?string $oldStatus, string $newStatus, ?int $userId): void
    {
        $stmt = Flight::db()->prepare(
            'INSERT INTO reservation_status_history (reservation_id, old_status, new_status, user_id, changed_at)
             VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)'
        );
        $stmt->execute([$reservationId, $oldStatus, $newStatus, $userId]);
    }

    private static function findUserIdByClientId(int $clientId): ?int
    {
        $stmt = Flight::db()->prepare('SELECT id_user FROM clients WHERE id = ? LIMIT 1');
        $stmt->execute([$clientId]);
        $userId = $stmt->fetchColumn();
        return $userId === false ? null : (int) $userId;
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
    public static function lister(): array
    {
        $pdo = Flight::db();
        return $pdo->query('SELECT * FROM reservations ORDER BY id')
            ->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function editReservation(int $reservationId, array $reservation): void
    {
        $stmt = Flight::db()->prepare(
            'UPDATE reservations
         SET id_client = :id_client,
             id_chambre = :id_chambre,
             date_debut = :date_debut,
             date_fin = :date_fin
         WHERE id = :id'
        );

        $stmt->execute([
            ':id_client' => (int) $reservation['id_client'],
            ':id_chambre' => (int) $reservation['id_chambre'],
            ':date_debut' => $reservation['date_debut'],
            ':date_fin' => $reservation['date_fin'],
            ':id' => $reservationId,
        ]);
    }
    public static function valider(array $data): array
    {
        $erreurs = [];

        if (empty($data['id_chambre']) || !is_numeric($data['id_chambre']) || (int) $data['id_chambre'] <= 0) {
            $erreurs['id_chambre'] = 'identifiant de chambre valide requis';
        }

        if (empty($data['id_client']) || !is_numeric($data['id_client']) || (int) $data['id_client'] <= 0) {
            $erreurs['id_client'] = 'identifiant de client valide requis';
        }

        $dateDebut = $data['date_debut'] ?? '';
        $dateFin   = $data['date_fin'] ?? '';

        $d1 = DateTime::createFromFormat('Y-m-d', (string) $dateDebut);
        if (!$d1 || $d1->format('Y-m-d') !== (string) $dateDebut) {
            $erreurs['date_debut'] = 'date attendue au format AAAA-MM-JJ';
        }

        $d2 = DateTime::createFromFormat('Y-m-d', (string) $dateFin);
        if (!$d2 || $d2->format('Y-m-d') !== (string) $dateFin) {
            $erreurs['date_fin'] = 'date attendue au format AAAA-MM-JJ';
        }

        if ($d1 && $d2 && $d2 <= $d1) {
            $erreurs['date_fin'] = 'doit être postérieure à date_debut';
        }

        return $erreurs;
    }
    public static function compter(?string $statut = null): int
    {
        $sql = '
            SELECT COUNT(*)
            FROM reservations r
            INNER JOIN chambres ch ON ch.id = r.id_chambre
            INNER JOIN categories cat ON cat.id = ch.id_categorie
            INNER JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
            INNER JOIN status_res sres ON sres.id = sr.id_status_res
            WHERE ch.deleted_at IS NULL
              AND cat.deleted_at IS NULL
        ';

        $params = [];

        if ($statut !== null && $statut !== '') {
            $sql .= ' AND sres.nom = :statut';
            $params[':statut'] = $statut;
        }

        $stmt = Flight::db()->prepare($sql);
        foreach ($params as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur, PDO::PARAM_STR);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }
}
