<?php

namespace app\controllers;

use app\models\AuditLogModel;
use app\models\DashboardModel;
use app\utils\Authorization;
use DateTime;
use DateTimeImmutable;
use Flight;

class AdminDashboardController
{
    private const DEFAULT_LOW_STOCK_THRESHOLD = 3;

    private DashboardModel $modele;
    private AuditLogModel $auditLogModel;

    public function __construct()
    {
        $this->modele = new DashboardModel();
        $this->auditLogModel = new AuditLogModel();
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
        $lowStockThresholdInput = Flight::request()->query->low_stock_threshold ?? self::DEFAULT_LOW_STOCK_THRESHOLD;
        $allowedRevenuePeriods = ['all', 'day', 'week', 'month'];
        $revenuePeriod = in_array($revenuePeriodInput, $allowedRevenuePeriods, true) ? $revenuePeriodInput : 'all';
        $lowStockThreshold = filter_var($lowStockThresholdInput, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 10000],
        ]);
        $lowStockThreshold = $lowStockThreshold === false
            ? self::DEFAULT_LOW_STOCK_THRESHOLD
            : $lowStockThreshold;
        $lowStockAlert = $this->modele->lowStockAlert($lowStockThreshold);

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
            'availableRooms' => $lowStockAlert['available_rooms'],
            'lowStockThreshold' => $lowStockThreshold,
            'isLowStock' => $lowStockAlert['is_low_stock'],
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
    public function auditLogs(): void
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

        $query = Flight::request()->query;
        $action = trim((string) ($query->action ?? ''));
        $auditUser = trim((string) ($query->user ?? ''));
        $date = trim((string) ($query->date ?? ''));
        $perPage = 20;

        $page = max(1, (int) ($query->page ?? 1));
        $result = $this->auditLogModel->searchPage($action, $auditUser, $date, $perPage, $page);

        if ($result['page'] > $result['pages']) {
            $result = $this->auditLogModel->searchPage($action, $auditUser, $date, $perPage, $result['pages']);
        }

        Flight::render('admin/journal', [
            'auditLogs' => $result['logs'],
            'paginationTotal' => $result['total'],
            'paginationPage' => $result['page'],
            'paginationPages' => $result['pages'],
            'filterAction' => $action,
            'filterUser' => $auditUser,
            'filterDate' => $date,
        ]);
    }
}
