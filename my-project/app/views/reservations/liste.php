<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des réservations</title>
    <link rel="stylesheet" href="/style.css?v=3">
</head>
<body>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>
    <div class="layout">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <main class="content">
            <h1>Gestion des réservations</h1>

            <?php if (($_GET['message'] ?? '') === 'confirmee'): ?>
                <p>La réservation a été confirmée.</p>
            <?php elseif (($_GET['message'] ?? '') === 'annulee'): ?>
                <p>La réservation a été annulée.</p>
            <?php elseif (($_GET['error'] ?? '') === 'indisponible'): ?>
                <p role="alert">Confirmation impossible : la chambre est déjà réservée ou indisponible sur ce créneau.</p>
            <?php elseif (($_GET['error'] ?? '') === 'annulation'): ?>
                <p role="alert">Cette réservation ne peut plus être annulée.</p>
            <?php endif; ?>

            <?php if (empty($reservations)): ?>
                <p>Aucune réservation enregistrée.</p>
            <?php else: ?>
                <ul class="booking-list">
                    <?php foreach ($reservations as $reservation): ?>
                        <li class="booking-item">
                            <div class="booking-main">
                                <h2>Chambre n° <?= htmlspecialchars((string) $reservation['chambre_numero']) ?></h2>
                                <p><?= htmlspecialchars((string) $reservation['client_prenom'] . ' ' . $reservation['client_nom']) ?> · <?= htmlspecialchars((string) $reservation['categorie_nom']) ?></p>
                                <p>Réservation #<?= (int) $reservation['id'] ?></p>
                            </div>
                            <dl class="booking-details">
                                <div><dt>Arrivée</dt><dd><?= htmlspecialchars(substr((string) $reservation['date_debut'], 0, 10)) ?></dd></div>
                                <div><dt>Départ</dt><dd><?= htmlspecialchars(substr((string) $reservation['date_fin'], 0, 10)) ?></dd></div>
                                <div><dt>Nuits</dt><dd><?= (int) $reservation['nuits'] ?></dd></div>
                                <div><dt>Montant estimé</dt><dd><?= number_format((float) $reservation['montant_total'], 2, ',', ' ') ?></dd></div>
                            </dl>
                            <span class="status-pill" data-status="<?= htmlspecialchars((string) $reservation['statut']) ?>"><?= htmlspecialchars((string) $reservation['statut']) ?></span>
                            <?php if (in_array($reservation['statut'], ['en attente', 'confirmée'], true)): ?>
                                <div class="booking-actions">
                                    <?php if ($reservation['statut'] === 'en attente'): ?>
                                        <form action="/reservations/<?= (int) $reservation['id'] ?>/confirmer" method="POST">
                                            <button type="submit">Confirmer</button>
                                        </form>
                                    <?php endif; ?>
                                    <form action="/reservations/<?= (int) $reservation['id'] ?>/annuler" method="POST" onsubmit="return confirm('Annuler cette réservation ?');">
                                        <button class="button-danger" type="submit">Annuler</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>