<?php
use app\utils\Translator;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$sidebarUser = $_SESSION['user'] ?? null;
$sidebarRole = (string) ($sidebarUser['role'] ?? '');
?>

<aside class="sidebar">
    <?php if ($sidebarUser !== null): ?>
    <p>
        <strong><?= htmlspecialchars((string) ($sidebarUser['prenom'] ?? ''), ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars((string) ($sidebarUser['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong><br>
    </p>
    <?php endif; ?>

    <nav>
        <ul>
            <?php if ($sidebarUser === null): ?>
                <li><a href="/chambres"><?= htmlspecialchars(Translator::trans('nav.rooms'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/register"><?= htmlspecialchars(Translator::trans('nav.register'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/login"><?= htmlspecialchars(Translator::trans('nav.login'), ENT_QUOTES, 'UTF-8') ?></a></li>
            <?php elseif ($sidebarRole === 'admin'): ?>
                <li><a href="/admin/dashboard"><?= htmlspecialchars(Translator::trans('nav.dashboard'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/users"><?= htmlspecialchars(Translator::trans('nav.users'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/chambres"><?= htmlspecialchars(Translator::trans('nav.rooms'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/reservations"><?= htmlspecialchars(Translator::trans('nav.reservations'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/admin/journal"><?= htmlspecialchars(Translator::trans('nav.audit'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/corbeille"><?= htmlspecialchars(Translator::trans('nav.trash'), ENT_QUOTES, 'UTF-8') ?></a></li>
            <?php elseif ($sidebarRole === 'receptioniste'): ?>
                <li><a href="/chambres"><?= htmlspecialchars(Translator::trans('nav.rooms'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/reservations"><?= htmlspecialchars(Translator::trans('nav.reservations'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/clients"><?= htmlspecialchars(Translator::trans('nav.clients'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/corbeille"><?= htmlspecialchars(Translator::trans('nav.trash'), ENT_QUOTES, 'UTF-8') ?></a></li>
            <?php elseif ($sidebarRole === 'client'): ?>
                <li><a href="/"><?= htmlspecialchars(Translator::trans('nav.home'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/mes-reservations"><?= htmlspecialchars(Translator::trans('nav.my_reservations'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/profil"><?= htmlspecialchars(Translator::trans('nav.profile'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/preferences"><?= htmlspecialchars(Translator::trans('pref.title'), ENT_QUOTES, 'UTF-8') ?></a></li>
            <?php elseif ($sidebarRole === 'visiteur'): ?>
                <li><a href="/chambres"><?= htmlspecialchars(Translator::trans('nav.rooms'), ENT_QUOTES, 'UTF-8') ?></a></li>
            <?php endif; ?>

            <?php if (in_array($sidebarRole, ['admin', 'receptioniste'], true)): ?>
                <li><a href="/preferences"><?= htmlspecialchars(Translator::trans('pref.title'), ENT_QUOTES, 'UTF-8') ?></a></li>
            <?php endif; ?>

        </ul>
    </nav>

    <div class="sidebar-bottom">
        <?php if ($sidebarUser !== null): ?>
            <form class="sidebar-logout-form" action="/logout" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <button class="sidebar-logout-button" type="submit"><span aria-hidden="true">↪</span> <?= htmlspecialchars(Translator::trans('nav.logout'), ENT_QUOTES, 'UTF-8') ?></button>
            </form>
        <?php endif; ?>
        <?php include __DIR__ . '/language_switcher.php'; ?>
    </div>
</aside>
