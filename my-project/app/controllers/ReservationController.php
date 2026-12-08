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
        $sort = (string) ($query->sort ?? 'date');
        $dir = strtoupper((string) ($query->dir ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $perPage = (int) ($query->per_page ?? 10);
        if (!in_array($perPage, [10, 25, 50], true)) $perPage = 10;
        $result = $this->reservationModel->searchPage($q, $status, $sort, $dir, $perPage, max(1, (int) ($query->page ?? 1)));
        Flight::render('reservations/liste', [
            'reservations' => $result['rows'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'perPage' => $perPage,
            'q' => $q,
            'status' => $status,
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    public function confirmer(int $id): void
    {
        if (!$this->requireStaff()) {
            return;
        }

        $confirmed = $this->reservationModel->confirmByStaff($id);
        Flight::redirect('/reservations?' . ($confirmed ? 'message=confirmee' : 'error=indisponible'));
    }

    public function annuler(int $id): void
    {
        if (!$this->requireStaff()) {
            return;
        }

        $cancelled = $this->reservationModel->cancelByStaff($id);
        Flight::redirect('/reservations?' . ($cancelled ? 'message=annulee' : 'error=annulation'));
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
}
