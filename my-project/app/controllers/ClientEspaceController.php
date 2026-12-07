<?php

namespace app\controllers;

use app\models\ChambreModel;
use app\models\ReservationModel;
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
        ]);
    }

    // Traitement de la réservation (POST /reservations)
    public function storeReservation(): void
    {
        $client = $this->requireClient();
        if ($client === null) {
            return;
        }

        $data = Flight::request()->data->getData();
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

        if (!$d1 || !$d2 || $dateDebut < $today || $dateFin <= $dateDebut) {
            Flight::render('client_espace/reserver', [
                'client'  => $client,
                'chambre' => $chambre,
                'old'     => $data,
                'error'   => 'Dates invalides (arrivée à partir d’aujourd’hui, départ strictement après l’arrivée).',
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
            ]);
            return;
        }

        try {
            $this->reservationModel->create([
                'id_client'  => (int) $client['id'],
                'id_chambre' => $idChambre,
                'date_debut' => $tsDebut,
                'date_fin'   => $tsFin,
            ]);

            Flight::redirect('/mes-reservations');
        } catch (\Throwable $e) {
            Flight::render('client_espace/reserver', [
                'client'  => $client,
                'chambre' => $chambre,
                'old'     => $data,
                'error'   => 'Erreur lors de l’enregistrement de la réservation.',
            ]);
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
        ]);
    }

    // Annulation d'une réservation (POST /mes-reservations/@id/annuler)
    public function annulerReservation(int $id): void
    {
        $client = $this->requireClient();
        if ($client === null) {
            return;
        }

        $cancelled = $this->reservationModel->cancelByClient($id, (int) $client['id']);
        Flight::redirect('/mes-reservations' . ($cancelled ? '?message=annulee' : '?error=annulation'));
    }

    private function requireClient(?string $loginRedirect = null): ?array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user'])) {
            $loginUrl = '/login';
            if ($loginRedirect !== null && preg_match('#^/reserver/[0-9]+$#D', $loginRedirect) === 1) {
                $loginUrl .= '?redirect=' . rawurlencode($loginRedirect);
            }
            Flight::redirect($loginUrl);
            return null;
        }

        if ((string) ($_SESSION['user']['role'] ?? '') !== 'client') {
            Flight::halt(403, 'Accès réservé aux clients.');
            return null;
        }

        $client = $this->reservationModel->findClientByUserId((int) $_SESSION['user']['id']);
        if ($client === null) {
            Flight::halt(403, 'Fiche client introuvable.');
            return null;
        }

        return $client;
    }
}
