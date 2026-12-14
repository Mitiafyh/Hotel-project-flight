<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\app\utils\Translator::currentLang(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \app\utils\Translator::trans('dashboard.title') ?></title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>

    <main class="dashboard">
        <h1><?= \app\utils\Translator::trans('dashboard.title') ?></h1>

        <section class="dashboard-alerts" aria-label="Aperçu administrateur">
            <article class="metric-card">
                <span class="metric-label"><?= \app\utils\Translator::trans('dashboard.users') ?></span>
                <strong class="metric-value"><?= (int) $registeredUsers ?></strong>
                <a href="/users">Voir les utilisateurs</a>
            </article>

            <article class="metric-card">
                <span class="metric-label"><?= \app\utils\Translator::trans('dashboard.today') ?></span>
                <strong class="metric-value"><?= (int) $todayReservations ?></strong>
                <a href="/reservations">Voir les réservations</a>
            </article>

            <article class="metric-card">
                <span class="metric-label"><?= \app\utils\Translator::trans('dashboard.revenue') ?> <?= htmlspecialchars((string) $revenuePeriodLabel) ?></span>
                <strong class="metric-value"><?= number_format((float) $totalRevenue, 2, ',', ' ') ?> Ar</strong>
                <a href="/reservations">Voir les réservations</a>
            </article>

            <article class="metric-card metric-warning">
                <span class="metric-label"><?= \app\utils\Translator::trans('dashboard.pending') ?></span>
                <strong class="metric-value"><?= (int) $pendingReservations ?></strong>
                <a href="/reservations?status=en%20attente">Traiter les réservations en attente</a>
            </article>

            <article class="metric-card <?= (int) $lateConfirmationReservations > 0 ? 'metric-warning' : '' ?>">
                <span class="metric-label"><?= \app\utils\Translator::trans('dashboard.late_confirmations') ?></span>
                <strong class="metric-value"><?= (int) $lateConfirmationReservations ?></strong>
                <p class="metric-alert <?= (int) $lateConfirmationReservations > 0 ? 'metric-alert-warning' : '' ?>" role="status">
                    <span class="metric-alert-icon" aria-hidden="true"><?= (int) $lateConfirmationReservations > 0 ? '⚠' : '✓' ?></span>
                    <span><?= \app\utils\Translator::trans((int) $lateConfirmationReservations > 0
                        ? 'dashboard.late_confirmation_alert'
                        : 'dashboard.no_late_confirmations') ?></span>
                </p>
                <a href="/reservations?late_confirmation=1"><?= \app\utils\Translator::trans('dashboard.view_late_confirmations') ?></a>
            </article>

            <article class="metric-card metric-warning">
                <span class="metric-label"><?= \app\utils\Translator::trans('dashboard.maintenance') ?></span>
                <strong class="metric-value"><?= (int) $maintenanceRooms ?></strong>
                <a href="/chambres?availability=en%20maintenance">Voir les chambres en maintenance</a>
            </article>

            <article class="metric-card metric-danger">
                <span class="metric-label"><?= \app\utils\Translator::trans('dashboard.unavailable') ?></span>
                <strong class="metric-value"><?= (int) $unavailableRooms ?></strong>
                <a href="/chambres?availability=non%20disponible">Voir les chambres non disponibles</a>
            </article>

            <article class="metric-card <?= $isLowStock ? 'metric-warning' : '' ?>">
                <span class="metric-label">Stock de chambres disponibles</span>
                <strong class="metric-value"><?= (int) $availableRooms ?></strong>
                <?php if ($isLowStock): ?>
                    <p class="metric-alert metric-alert-warning" role="alert">
                        <span class="metric-alert-icon" aria-hidden="true">⚠</span>
                        <span><strong>Stock bas</strong> : il reste <?= (int) $availableRooms ?> chambre(s), pour un seuil de <?= (int) $lowStockThreshold ?>.</span>
                    </p>
                <?php else: ?>
                    <p class="metric-alert">
                        <span class="metric-alert-icon" aria-hidden="true">✓</span>
                        <span>Stock suffisant — seuil d’alerte : <?= (int) $lowStockThreshold ?>.</span>
                    </p>
                <?php endif; ?>
                <a href="/chambres?availability=available">Voir les chambres disponibles</a>
            </article>
        </section>

        <section class="chart-panel">
            <div class="chart-heading">
                <div>
                    <h2><?= \app\utils\Translator::trans('dashboard.monthly') ?></h2>
                    <p><?= \app\utils\Translator::trans('dashboard.period_help') ?></p>
                </div>

                <form class="period-form" action="/admin/dashboard" method="GET">
                    <label for="start"><?= \app\utils\Translator::trans('dashboard.from') ?></label>
                    <input id="start" type="month" name="start" value="<?= htmlspecialchars((string) $startMonth) ?>">
                    <label for="end"><?= \app\utils\Translator::trans('dashboard.to') ?></label>
                    <input id="end" type="month" name="end" value="<?= htmlspecialchars((string) $endMonth) ?>">
                    <label for="revenue_period">CA</label>
                    <select id="revenue_period" name="revenue_period">
                        <option value="all" <?= $revenuePeriod === 'all' ? 'selected' : '' ?>>Tout</option>
                        <option value="day" <?= $revenuePeriod === 'day' ? 'selected' : '' ?>>Jour</option>
                        <option value="week" <?= $revenuePeriod === 'week' ? 'selected' : '' ?>>Semaine</option>
                        <option value="month" <?= $revenuePeriod === 'month' ? 'selected' : '' ?>>Mois</option>
                    </select>
                    <button type="submit"><?= \app\utils\Translator::trans('dashboard.show') ?></button>
                    <label for="low_stock_threshold">Seuil stock</label>
                    <input id="low_stock_threshold" type="number" name="low_stock_threshold" min="0" max="10000" value="<?= (int) $lowStockThreshold ?>">
                    <button type="submit">Afficher</button>

                </form>
            </div>

            <?php
                $maxCount = 0;
                foreach ($monthlyReservations as $month) {
                    $maxCount = max($maxCount, (int) $month['count']);
                }
                $maxCount = max(1, $maxCount);
            ?>

            <div class="bar-chart" role="img" aria-label="Diagramme des réservations mensuelles">
                <?php foreach ($monthlyReservations as $month): ?>
                    <?php $height = (int) round(((int) $month['count'] / $maxCount) * 100); ?>
                    <div class="chart-column">
                        <span class="chart-count"><?= (int) $month['count'] ?></span>
                        <div class="chart-track">
                            <div class="chart-bar" style="height: <?= $height ?>%;" title="<?= htmlspecialchars((string) $month['count']) ?> réservation(s)"></div>
                        </div>
                        <span class="chart-label"><?= htmlspecialchars((string) $month['label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</body>
</html>
