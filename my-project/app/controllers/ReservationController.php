<?php

namespace app\controllers;

use app\models\ReservationModel;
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
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user'])) {
            Flight::redirect('/login');
            return false;
        }

        $role = (string) ($_SESSION['user']['role'] ?? '');
        if (!in_array($role, ['admin', 'receptioniste'], true)) {
            Flight::halt(403, 'Accès réservé au personnel.');
            return false;
        }

        return true;
    }
}