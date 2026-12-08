<?php

namespace app\controllers;

use app\models\DashboardModel;
use app\utils\Authorization;
use DateTime;
use DateTimeImmutable;
use Flight;

class AdminDashboardController
{
    private DashboardModel $modele;

    public function __construct()
    {
        $this->modele = new DashboardModel();
    }

    public function index(): void
    {
        $user = Authorization::currentUser();
        if ($user === null) {
            Flight::redirect('/login');
            return;
        }

        if ((string) ($user['role'] ?? '') !== 'admin') {
            Flight::halt(403, 'Accès réservé à l’administrateur.');
            return;
        }

        $startInput = trim((string) (Flight::request()->query->start ?? ''));
        $endInput = trim((string) (Flight::request()->query->end ?? ''));
        $revenuePeriodInput = trim((string) (Flight::request()->query->revenue_period ?? 'all'));
        $allowedRevenuePeriods = ['all', 'day', 'week', 'month'];
        $revenuePeriod = in_array($revenuePeriodInput, $allowedRevenuePeriods, true) ? $revenuePeriodInput : 'all';

        $today = new DateTimeImmutable('today');
        $defaultStart = $today->modify('-11 months')->modify('first day of this month');
        $defaultEnd = $today->modify('last day of this month');

        $start = $this->parseMonth($startInput) ?? $defaultStart;
        $end = $this->parseMonth($endInput) ?? $defaultEnd;

        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }

        $startMonth = $start->modify('first day of this month');
        $endMonth = $end->modify('first day of this month');

        $counts = $this->modele->reservationCountsByMonth(
            $startMonth->format('Y-m-01'),
            $endMonth->modify('first day of next month')->format('Y-m-01')
        );

        $monthly = [];
        $cursor = $startMonth;
        while ($cursor <= $endMonth) {
            $key = $cursor->format('Y-m');
            $monthly[] = [
                'key' => $key,
                'label' => $this->monthLabel($key),
                'count' => (int) ($counts[$key] ?? 0),
            ];
            $cursor = $cursor->modify('first day of next month');
        }

        Flight::render('admin/dashboard', [
            'registeredUsers' => $this->modele->countRegisteredUsers(),
            'maintenanceRooms' => $this->modele->countRoomsByStatus('en maintenance'),
            'unavailableRooms' => $this->modele->countRoomsByStatus('non disponible'),
            'todayReservations' => $this->modele->countTodayReservations(),
            'totalRevenue' => $this->modele->totalReservationsRevenueByPeriod($revenuePeriod),
            'pendingReservations' => $this->modele->countPendingReservations(),
            'monthlyReservations' => $monthly,
            'startMonth' => $startMonth->format('Y-m'),
            'endMonth' => $endMonth->format('Y-m'),
            'revenuePeriod' => $revenuePeriod,
            'revenuePeriodLabel' => $this->revenuePeriodLabel($revenuePeriod),
        ]);
    }

    private function parseMonth(string $value): ?DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', $value . '-01');
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }

        return $date;
    }

    private function monthLabel(string $monthKey): string
    {
        $date = DateTime::createFromFormat('Y-m-d', $monthKey . '-01');
        if ($date === false) {
            return $monthKey;
        }

        $months = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
        ];

        return $months[(int) $date->format('n')] . ' ' . $date->format('Y');
    }

    private function revenuePeriodLabel(string $period): string
    {
        if ($period === 'day') {
            return 'du jour';
        }
        if ($period === 'week') {
            return 'de la semaine';
        }
        if ($period === 'month') {
            return 'du mois';
        }

        return 'total';
    }
}
