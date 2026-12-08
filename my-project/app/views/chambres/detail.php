<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chambre n° <?= htmlspecialchars((string) ($chambre['numero'] ?? '')) ?></title>
    <link rel="stylesheet" href="/style.css?v=3">
</head>

<body>
    <?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $role = (string) ($_SESSION['user']['role'] ?? '');
    $isStaff = in_array($role, ['admin', 'receptioniste'], true);
    $isAdmin = ($role === 'admin');
    $isClient = ($role === 'client');
    $isVisitor = empty($_SESSION['user']);
    $idChambre = (int) ($chambre['id'] ?? 0);
    $reservationUrl = $isClient
        ? '/reserver/' . $idChambre
        : '/login?redirect=' . rawurlencode('/reserver/' . $idChambre);
    ?>

    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <h1>Chambre n° <?= htmlspecialchars((string) ($chambre['numero'] ?? '')) ?></h1>

    <p>
        <a href="/chambres">Retour à la liste</a>
        <?php if (!$isStaff && ($isClient || $isVisitor)): ?>
            | <a href="<?= htmlspecialchars($reservationUrl) ?>">Réserver</a>
        <?php endif; ?>
        <?php if ($isStaff): ?>
            | <a href="/chambres/<?= $idChambre ?>/edit">Modifier</a>
        <?php endif; ?>
    </p>

    <?php if (!empty($chambre['photo'])): ?>
        <p>
            <img src="<?= htmlspecialchars((string) $chambre['photo']) ?>" alt="Photo chambre" style="max-width: 350px;">
        </p>
    <?php endif; ?>

    <ul>
        <li>Catégorie : <?= htmlspecialchars((string) ($chambre['categorie'] ?? $chambre['nom'] ?? '')) ?></li>
        <li>Capacité : <?= (int) ($chambre['capacite'] ?? 0) ?> pers.</li>
        <li>Cuisine : <?= !empty($chambre['cuisine']) ? 'Oui' : 'Non' ?></li>
        <li>Prix : <?= number_format((float) ($chambre['prix'] ?? 0), 2, ',', ' ') ?></li>
        <li>
            Disponibilité :
            <?php if (!empty($availability['disponible'])): ?>
                Disponible actuellement
            <?php else: ?>
                Indisponible actuellement.
                <?php if (!empty($availability['prochaine_disponibilite'])): ?>
                    Prochaine disponibilité : <?= htmlspecialchars((new DateTime((string) $availability['prochaine_disponibilite']))->format('d/m/Y')) ?>.
                <?php else: ?>
                    Aucune prochaine disponibilité connue.
                <?php endif; ?>
            <?php endif; ?>
        </li>
    </ul>

    <?php if (!empty($chambre['description'])): ?>
        <p><?= nl2br(htmlspecialchars((string) $chambre['description'])) ?></p>
    <?php endif; ?>

    <?php if ($isStaff): ?>
        <form action="/chambres/<?= $idChambre ?>/delete" method="POST" data-confirm="Supprimer cette chambre ?" onsubmit="return confirm('Voulez-vous vraiment supprimer cette chambre ?');">
            <button type="submit">Supprimer</button>
        </form>
        <?php if ($isAdmin): ?>
            <form action="/chambres/<?= $idChambre ?>/force-delete" method="POST" data-confirm="Suppression definitive : continuer ?" onsubmit="return confirm('Suppression definitive: cette action est irreversible. Continuer ?');">
                <button type="submit" class="button-danger">Suppression definitive</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    <?php include __DIR__ . '/../partials/notifications.php'; ?>
</body>

</html>