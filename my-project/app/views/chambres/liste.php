<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des chambres</title>
    <link rel="stylesheet" href="/style.css?v=3">
</head>
<body>
    <?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $role = (string) ($_SESSION['user']['role'] ?? '');
    $isStaff = in_array($role, ['admin', 'receptioniste'], true);
    $isClient = ($role === 'client');
    $isVisitor = empty($_SESSION['user']);
    ?>

    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <h1>Liste des chambres</h1>

    <?php if ($isStaff): ?>
        <p>
            <a href="/chambres/create">+ Nouvelle chambre</a>
        </p>
    <?php endif; ?>

    <?php if (empty($chambres)): ?>
        <p>Aucune chambre enregistrée pour le moment.</p>
    <?php else: ?>
        <div class="record-grid">
            <?php foreach ($chambres as $ch): ?>
                <?php $id = (int) ($ch['id'] ?? 0); ?>
                <article class="record-card">
                    <?php if (!empty($ch['photo'])): ?>
                        <img class="record-photo" src="<?= htmlspecialchars((string) $ch['photo']) ?>" alt="Chambre <?= htmlspecialchars((string) ($ch['numero'] ?? '')) ?>">
                    <?php else: ?>
                        <div class="record-photo-placeholder">Aucune photo</div>
                    <?php endif; ?>

                    <div class="record-card-header">
                        <div>
                            <h2>Chambre n° <?= htmlspecialchars((string) ($ch['numero'] ?? '')) ?></h2>
                            <p><?= htmlspecialchars((string) ($ch['categorie'] ?? $ch['nom'] ?? '—')) ?></p>
                        </div>
                    </div>

                    <dl class="record-details">
                        <div>
                            <dt>Prix par nuit</dt>
                            <dd><?= number_format((float) ($ch['prix'] ?? 0), 2, ',', ' ') ?></dd>
                        </div>
                        <div>
                            <dt>Disponibilité</dt>
                            <dd class="<?= !empty($ch['disponible_maintenant']) ? 'availability-available' : 'availability-unavailable' ?>">
                                <?php if (!empty($ch['disponible_maintenant'])): ?>
                                    Disponible actuellement
                                <?php else: ?>
                                    Indisponible actuellement
                                    <?php if (!empty($ch['prochaine_disponibilite'])): ?>
                                        <br>Prochaine date : <?= htmlspecialchars((new DateTime((string) $ch['prochaine_disponibilite']))->format('d/m/Y')) ?>
                                    <?php else: ?>
                                        <br>Date inconnue
                                    <?php endif; ?>
                                <?php endif; ?>
                            </dd>
                        </div>
                    </dl>

                    <div class="record-actions">
                        <a class="button-link" href="/chambres/<?= $id ?>">Détails</a>
                        <?php if (!$isStaff && ($isClient || $isVisitor)): ?>
                            <?php $reservationUrl = $isClient ? '/reserver/' . $id : '/login?redirect=' . rawurlencode('/reserver/' . $id); ?>
                            <a class="button-link button-secondary" href="<?= htmlspecialchars($reservationUrl) ?>">Réserver</a>
                        <?php endif; ?>
                        <?php if ($isStaff): ?>
                            <a class="button-link button-secondary" href="/chambres/<?= $id ?>/edit">Modifier</a>
                            <form action="/chambres/<?= $id ?>/delete" method="POST" onsubmit="return confirm('Supprimer cette chambre ?');">
                                <button class="button-danger" type="submit">Supprimer</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php include __DIR__ . '/../partials/notifications.php'; ?>
</body>
</html>