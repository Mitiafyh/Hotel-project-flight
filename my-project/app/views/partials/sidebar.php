<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = $_SESSION['user'] ?? null;
$role = (string) ($user['role'] ?? '');
?>

<aside class="sidebar">
    <?php if ($user !== null): ?>
    <p>
        <strong><?= htmlspecialchars((string) ($user['prenom'] ?? '')) ?> <?= htmlspecialchars((string) ($user['nom'] ?? '')) ?></strong><br>
        <small>Rôle : <?= htmlspecialchars($role) ?></small>
    </p>
    <?php endif; ?>

    <nav>
        <ul>
            <?php if ($user === null): ?>
                <li><a href="/chambres">Chambres</a></li>
                <li><a href="/register">Créer un compte</a></li>
                <li><a href="/login">Se connecter</a></li>
            <?php elseif ($role === 'admin'): ?>
                <li><a href="/admin/dashboard">Tableau de bord</a></li>
                <li><a href="/users">Gestion des utilisateurs</a></li>
                <li><a href="/chambres">Gestion des chambres</a></li>
                <li><a href="/reservations">Toutes les réservations</a></li>
                <li><a href="/admin/journal">Journal d’audit</a></li>
            <?php elseif ($role === 'receptioniste'): ?>
                <li><a href="/chambres">Liste des chambres</a></li>
                <li><a href="/reservations">Réservations</a></li>
                <li><a href="/clients">Clients</a></li>
            <?php elseif ($role === 'client'): ?>
                <li><a href="/">Accueil / Chambres disponibles</a></li>
                <li><a href="/mes-reservations">Mes réservations</a></li>
                <li><a href="/profil">Mon profil</a></li>
            <?php elseif ($role === 'visiteur'): ?>
                <li><a href="/chambres">Chambres</a></li>
            <?php endif; ?>

            <?php if ($user !== null): ?>
                <li><form action="/logout" method="POST"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? '')) ?>"><button type="submit">Déconnexion</button></form></li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>
