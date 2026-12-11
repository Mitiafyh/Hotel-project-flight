<?php

namespace app\controllers;

use app\models\ChambreModel;
use app\models\ReservationModel;
use app\utils\Authorization;
use DateTime;
use Flight;

class ClientEspaceController
{
    private ChambreModel $chambreModel;
    private ReservationModel $reservationModel;

    public function __construct()
    {
        $this->chambreModel = new ChambreModel();
        $this->reservationModel = new ReservationModel();
    }

    // Catalogue des chambres (/)
    public function catalogue(): void
    {
        $client = $this->requireClient();
        if ($client === null) {
            return;
        }

        $chambres = $this->reservationModel->addAvailabilityToRooms($this->chambreModel->findAll());
        Flight::render('chambres/liste', [
            'client'   => $client,
            'chambres' => $chambres,
        ]);
    }

    // Formulaire de réservation (/reserver/@id)
    public function createReservation(int $idChambre): void
    {
        $client = $this->requireClient('/reserver/' . $idChambre);
        if ($client === null) {
            return;
        }

        $chambre = $this->chambreModel->findById($idChambre);
        if ($chambre === null) {
            Flight::notFound();
            return;
        }

        Flight::render('client_espace/reserver', [
            'client'  => $client,
            'chambre' => $chambre,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function addReservationToCart(): void
    {
        $client = $this->requireClient();
        if ($client === null) {
            return;
        }

        $data = Flight::request()->data->getData();
        if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
            Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
            return;
        }

        $idChambre = (int) ($data['id_chambre'] ?? 0);
        $dateDebut = trim((string) ($data['date_debut'] ?? ''));
        $dateFin   = trim((string) ($data['date_fin'] ?? ''));

        $chambre = $this->chambreModel->findById($idChambre);
        if ($chambre === null) {
            Flight::notFound();
            return;
        }

        $today = date('Y-m-d');
        $d1 = DateTime::createFromFormat('Y-m-d', $dateDebut);
        $d2 = DateTime::createFromFormat('Y-m-d', $dateFin);

        if (!$d1 || !$d2 || $d1->format('Y-m-d') !== $dateDebut || $d2->format('Y-m-d') !== $dateFin || $dateDebut < $today || $dateFin <= $dateDebut) {
            Flight::render('client_espace/reserver', [
                'client'  => $client,
                'chambre' => $chambre,
                'old'     => $data,
                'error'   => 'Dates invalides (arrivée à partir d’aujourd’hui, départ strictement après l’arrivée).',
                'csrfToken' => $this->csrfToken(),
            ]);
            return;
        }

        // Format TIMESTAMP SQLite standard (YYYY-MM-DD HH:MM:SS)
        $tsDebut = $dateDebut . ' 14:00:00';
        $tsFin   = $dateFin . ' 12:00:00';

        if (!$this->reservationModel->isChambreDisponible($idChambre, $tsDebut, $tsFin)) {
            $nextAvailable = $this->reservationModel->findNextAvailableDate($idChambre, $tsDebut, $tsFin);
            Flight::render('client_espace/reserver', [
                'client'  => $client,
                'chambre' => $chambre,
                'old'     => $data,
                'error'   => $nextAvailable === null
                    ? 'La chambre n’est pas disponible à ces dates et aucune prochaine disponibilité n’est connue.'
                    : 'La chambre n’est pas disponible à ces dates. Prochaine disponibilité pour un séjour de même durée à partir du ' . (new DateTime($nextAvailable))->format('d/m/Y') . '.',
                'csrfToken' => $this->csrfToken(),
            ]);
            return;
        }

        try {
            $this->reservationModel->addReservationLine((int) $client['id'], $idChambre, $tsDebut, $tsFin);
            Flight::redirect('/panier-reservation?message=ajoutee');
        } catch (\Throwable $e) {
            Flight::render('client_espace/reserver', [
                'client' => $client,
                'chambre' => $chambre,
                'old' => $data,
                'error' => $e->getMessage(),
                'csrfToken' => $this->csrfToken(),
            ]);
        }
    }

    public function showReservationCart(): void
    {
        $client = $this->requireClient();
        if ($client === null) {
            return;
        }

        Flight::render('client_espace/panier_reservation', [
            'client' => $client,
            'group' => $this->reservationModel->findDraftReservationGroup((int) $client['id']),
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function removeReservationFromCart(string $groupId, int $lineId): void
    {
        $client = $this->requireClient();
        if ($client === null) {
            return;
        }

        $data = Flight::request()->data->getData();
        if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
            Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
            return;
        }

        $removed = $this->reservationModel->removeDraftReservationLine((int) $client['id'], $groupId, $lineId);
        Flight::redirect('/panier-reservation' . ($removed ? '' : '?error=modification'));
    }

    public function confirmReservationCart(string $groupId): void
    {
        $client = $this->requireClient();
        if ($client === null) {
            return;
        }

        $data = Flight::request()->data->getData();
        if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
            Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
            return;
        }

        try {
            if ($this->reservationModel->confirmReservationGroup((int) $client['id'], $groupId, (int) $client['id_user'])) {
                Flight::redirect('/mes-reservations?message=confirmee');
                return;
            }
            Flight::redirect('/panier-reservation?error=vide');
        } catch (\RuntimeException $e) {
            if (str_contains($e->getMessage(), 'n’est plus disponible')) {
                Flight::redirect('/panier-reservation?error=indisponible');
                return;
            }
            error_log('Échec de confirmation de réservation : ' . $e->getMessage());
            Flight::redirect('/panier-reservation?error=confirmation');
        } catch (\Throwable $e) {
            error_log('Échec de confirmation de réservation : ' . $e->getMessage());
            Flight::redirect('/panier-reservation?error=confirmation');
        }
    }

    // Historique des réservations (/mes-reservations)
    public function mesReservations(): void
    {
        $client = $this->requireClient();
        if ($client === null) {
            return;
        }

        $reservations = $this->reservationModel->findByClientId((int) $client['id']);
        Flight::render('client_espace/mes_reservations', [
            'client'       => $client,
            'reservations' => $reservations,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    // Annulation d'une réservation (POST /mes-reservations/@id/annuler)
    public function annulerReservation(int $id): void
    {
        $client = $this->requireClient();
        if ($client === null) {
            return;
        }

        $data = Flight::request()->data->getData();
        if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
            Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
            return;
        }

        $cancelled = $this->reservationModel->cancelByClient($id, (int) $client['id'], (int) $client['id_user']);
        Flight::redirect('/mes-reservations' . ($cancelled ? '?message=annulee' : '?error=annulation'));
    }

    private function requireClient(?string $loginRedirect = null): ?array
    {
        $user = Authorization::currentUser();
        if ($user === null) {
            $loginUrl = '/login';
            if ($loginRedirect !== null && preg_match('#^/reserver/[0-9]+$#D', $loginRedirect) === 1) {
                $loginUrl .= '?redirect=' . rawurlencode($loginRedirect);
            }
            Flight::redirect($loginUrl);
            return null;
        }

        if ((string) ($user['role'] ?? '') !== 'client') {
            Flight::halt(403, 'Accès réservé aux clients.');
            return null;
        }

        $client = $this->reservationModel->findClientByUserId((int) $user['id']);
        if ($client === null) {
            Flight::halt(403, 'Fiche client introuvable.');
            return null;
        }

        return $client;
    }

    private function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    private function isValidCsrfToken(string $token): bool
    {
        return !empty($_SESSION['csrf_token']) && hash_equals((string) $_SESSION['csrf_token'], $token);
    }
}
