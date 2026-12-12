<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$sidebarUser = $_SESSION['user'] ?? null;
$sidebarRole = (string) ($sidebarUser['role'] ?? '');
?>

<aside class="sidebar">
    <?php if ($sidebarUser !== null): ?>
    <p>
        <strong><?= htmlspecialchars((string) ($sidebarUser['prenom'] ?? '')) ?> <?= htmlspecialchars((string) ($sidebarUser['nom'] ?? '')) ?></strong><br>

    </p>
    <?php endif; ?>

    <nav>
        <ul>
            <?php if ($sidebarUser === null): ?>
                <li><a href="/chambres">Chambres</a></li>
                <li><a href="/register">Créer un compte</a></li>
                <li><a href="/login">Se connecter</a></li>
            <?php elseif ($sidebarRole === 'admin'): ?>
                <li><a href="/admin/dashboard">Tableau de bord</a></li>
                <li><a href="/users">Gestion des utilisateurs</a></li>
                <li><a href="/chambres">Gestion des chambres</a></li>
                <li><a href="/reservations">Toutes les réservations</a></li>
                <li><a href="/admin/journal">Journal d’audit</a></li>
                <li><a href="/corbeille">Corbeille</a></li>
            <?php elseif ($sidebarRole === 'receptioniste'): ?>
                <li><a href="/chambres">Liste des chambres</a></li>
                <li><a href="/reservations">Réservations</a></li>
                <li><a href="/clients">Clients</a></li>
                <li><a href="/corbeille">Corbeille</a></li>
            <?php elseif ($sidebarRole === 'client'): ?>
                <li><a href="/">Accueil / Chambres disponibles</a></li>
                <li><a href="/mes-reservations">Mes réservations</a></li>
                <li><a href="/profil">Mon profil</a></li>
            <?php elseif ($sidebarRole === 'visiteur'): ?>
                <li><a href="/chambres">Chambres</a></li>
            <?php endif; ?>

            <?php if ($sidebarUser !== null): ?>
                <li><form action="/logout" method="POST"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? '')) ?>"><button type="submit">Déconnexion</button></form></li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>
