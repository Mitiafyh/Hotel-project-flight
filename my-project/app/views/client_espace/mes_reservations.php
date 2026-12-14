<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes réservations</title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>

    <div class="layout">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <main class="content">
            <h1>Mes réservations</h1>

            <?php if (($_GET['message'] ?? '') === 'annulee'): ?>
                <p>La réservation a été annulée.</p>
            <?php elseif (($_GET['message'] ?? '') === 'confirmee'): ?>
                <p>Votre réservation a été confirmée; ses chambres sont maintenant enregistrées et en attente de validation par l’établissement.</p>
            <?php elseif (($_GET['error'] ?? '') === 'annulation'): ?>
                <p role="alert">Cette réservation ne peut plus être annulée.</p>
            <?php endif; ?>

            <p><a href="/">+ Réserver une chambre</a></p>
            <p><a href="/panier-reservation">Voir le panier de réservation</a></p>

            <?php if (empty($reservations)): ?>
                <p>Aucune réservation enregistrée.</p>
            <?php else: ?>
                <ul class="booking-list">
                    <?php foreach ($reservations as $r): ?>
                        <li class="booking-item">
                            <div class="booking-main">
                                <h2>Chambre n° <?= htmlspecialchars((string) $r['chambre_numero']) ?></h2>
                                <p><?= htmlspecialchars((string) $r['categorie_nom']) ?> · Réservation #<?= (int) $r['id'] ?></p>
                                <?php if (!empty($r['groupe_id'])): ?>
                                    <p><a href="/reservations/groupe/<?= rawurlencode((string) $r['groupe_id']) ?>">Voir toutes les chambres de cette réservation</a></p>
                                <?php endif; ?>
                            </div>
                            <dl class="booking-details">
                            <div><dt>Arrivée</dt><dd><?= htmlspecialchars(substr((string) $r['date_debut'], 0, 10)) ?></dd></div>
                            <div><dt>Départ</dt><dd><?= htmlspecialchars(substr((string) $r['date_fin'], 0, 10)) ?></dd></div>
                            <div><dt>Nuits</dt><dd><?= (int) $r['nuits'] ?></dd></div>
                            <div><dt>Montant estimé</dt><dd><?= number_format((float) $r['montant_total'], 2, ',', ' ') ?></dd></div>
                        </dl>
                        <span class="status-pill" data-status="<?= htmlspecialchars((string) $r['statut']) ?>"><?= htmlspecialchars((string) $r['statut']) ?></span>
                        <?php if (in_array((string) ($r['statut'] ?? ''), ['en attente', 'confirmée'], true)): ?>
                            <div class="booking-actions">
                                <form action="/mes-reservations/<?= (int) $r['id'] ?>/annuler" method="POST" data-confirm="Annuler cette réservation ?" onsubmit="return confirm('Voulez-vous vraiment annuler cette réservation ?');">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $csrfToken) ?>">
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
