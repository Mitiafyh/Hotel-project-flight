<?php

namespace app\controllers;

use app\models\ReservationModel;
use app\utils\Authorization;
use Flight;

class ReservationController
{
    private ReservationModel $reservationModel;

    public function __construct()
    {
        $this->reservationModel = new ReservationModel();
    }

    public function index(): void
    {
        if (!$this->requireStaff()) {
            return;
        }

        $query = Flight::request()->query;
        $q = trim((string) ($query->q ?? ''));
        $status = (string) ($query->status ?? '');
        if (!in_array($status, ['', 'en attente', 'confirmée', 'annulée'], true)) $status = '';
        $lateConfirmationOnly = (string) ($query->late_confirmation ?? '') === '1';
        if ($lateConfirmationOnly) $status = 'en attente';
        $sort = (string) ($query->sort ?? 'date');
        $dir = strtoupper((string) ($query->dir ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $perPage = (int) ($query->per_page ?? 10);
        if (!in_array($perPage, [10, 25, 50], true)) $perPage = 10;
        $result = $this->reservationModel->searchPage($q, $status, $sort, $dir, $perPage, max(1, (int) ($query->page ?? 1)), $lateConfirmationOnly);
        Flight::render('reservations/liste', [
            'reservations' => $result['rows'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'perPage' => $perPage,
            'q' => $q,
            'status' => $status,
            'lateConfirmationOnly' => $lateConfirmationOnly,
            'sort' => $sort,
            'dir' => $dir,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function confirmer(int $id): void
    {
        if (!$this->requireStaff()) {
            return;
        }
        if (!$this->validCsrfToken()) {
            Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
            return;
        }

        $user = Authorization::currentUser();
        $confirmed = $this->reservationModel->confirmByStaff($id, $user === null ? null : (int) $user['id']);
        Flight::redirect('/reservations?' . ($confirmed ? 'message=confirmee' : 'error=indisponible'));
    }

    public function annuler(int $id): void
    {
        if (!$this->requireStaff()) {
            return;
        }
        if (!$this->validCsrfToken()) {
            Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
            return;
        }

        $user = Authorization::currentUser();
        $cancelled = $this->reservationModel->cancelByStaff($id, $user === null ? null : (int) $user['id']);
        Flight::redirect('/reservations?' . ($cancelled ? 'message=annulee' : 'error=annulation'));
    }

    public function showGroup(string $groupId): void
    {
        $user = Authorization::currentUser();
        if ($user === null) {
            Flight::redirect('/login');
            return;
        }

        $role = (string) ($user['role'] ?? '');
        $isStaff = in_array($role, ['admin', 'receptioniste'], true);
        $clientId = null;
        if ($role === 'client') {
            $client = $this->reservationModel->findClientByUserId((int) $user['id']);
            if ($client === null) {
                Flight::halt(403, 'Fiche client introuvable.');
                return;
            }
            $clientId = (int) $client['id'];
        } elseif (!$isStaff) {
            Flight::halt(403, 'Accès interdit.');
            return;
        }

        $group = $this->reservationModel->findReservationGroup($groupId, $clientId);
        if ($group === null) {
            Flight::notFound();
            return;
        }

        Flight::render('reservations/groupe', [
            'group' => $group,
            'isStaff' => $isStaff,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function cancelGroup(string $groupId): void
    {
        if (!$this->requireStaff()) {
            return;
        }
        if (!$this->validCsrfToken()) {
            Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
            return;
        }

        $user = Authorization::currentUser();
        $cancelled = $this->reservationModel->cancelReservationGroupByStaff($groupId, $user === null ? null : (int) $user['id']);
        Flight::redirect('/reservations/groupe/' . rawurlencode($groupId) . ($cancelled ? '?message=annulee' : '?error=annulation'));
    }

    private function requireStaff(): bool
    {
        $user = Authorization::currentUser();
        if ($user === null) {
            Flight::redirect('/login');
            return false;
        }

        $role = (string) ($user['role'] ?? '');
        if (!in_array($role, ['admin', 'receptioniste'], true)) {
            Flight::halt(403, 'Accès réservé au personnel.');
            return false;
        }

        return true;
    }

    private function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    private function validCsrfToken(): bool
    {
        $data = Flight::request()->data->getData();
        return !empty($_SESSION['csrf_token'])
            && hash_equals((string) $_SESSION['csrf_token'], (string) ($data['csrf_token'] ?? ''));
    }
}
