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

        Flight::render('reservations/liste', [
            'reservations' => $this->reservationModel->findAll(),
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