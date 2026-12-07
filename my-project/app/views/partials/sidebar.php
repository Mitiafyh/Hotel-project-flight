<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = $_SESSION['user'] ?? null;
$role = (string) ($user['role'] ?? '');
?>

<?php if ($user !== null): ?>
<aside class="sidebar">
    <p>
        <strong><?= htmlspecialchars((string) ($user['prenom'] ?? '')) ?> <?= htmlspecialchars((string) ($user['nom'] ?? '')) ?></strong><br>
        <small>Rôle : <?= htmlspecialchars($role) ?></small>
    </p>

    <nav>
        <ul>
            <?php if ($role === 'admin'): ?>
                <li><a href="/users">Gestion des utilisateurs</a></li>
                <li><a href="/chambres">Gestion des chambres</a></li>
                <li><a href="/reservations">Toutes les réservations</a></li>
            <?php elseif ($role === 'receptioniste'): ?>
                <li><a href="/chambres">Liste des chambres</a></li>
                <li><a href="/reservations">Réservations</a></li>
                <li><a href="/clients">Clients</a></li>
            <?php elseif ($role === 'client'): ?>
                <li><a href="/">Accueil / Chambres disponibles</a></li>
                <li><a href="/mes-reservations">Mes réservations</a></li>
                <li><a href="/profil">Mon profil</a></li>
            <?php endif; ?>

            <li><form action="/logout" method="POST"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? '')) ?>"><button type="submit">Déconnexion</button></form></li>
        </ul>
    </nav>
</aside>
<?php endif; ?>
