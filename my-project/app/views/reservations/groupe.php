<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réservation groupée</title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>
    <div class="layout">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>
        <main class="content">
            <p><a href="<?= $isStaff ? '/reservations' : '/mes-reservations' ?>">Retour</a></p>
            <h1>Réservation groupée</h1>

            <?php if (($_GET['message'] ?? '') === 'annulee'): ?>
                <p>Les réservations de ce groupe ont été annulées.</p>
            <?php elseif (($_GET['error'] ?? '') === 'annulation'): ?>
                <p role="alert">Aucune réservation de ce groupe ne peut plus être annulée.</p>
            <?php endif; ?>

            <section class="reservation-summary">
                <p><strong>Client :</strong> <?= htmlspecialchars((string) $group['client_prenom'] . ' ' . $group['client_nom']) ?> · <?= htmlspecialchars((string) $group['client_email']) ?></p>
                <p><strong>Référence :</strong> <?= htmlspecialchars((string) $group['groupe_id']) ?></p>
            </section>

            <ul class="booking-list">
                <?php foreach ($group['lignes'] as $line): ?>
                    <li class="booking-item">
                        <div class="booking-main">
                            <h2>Chambre n° <?= htmlspecialchars((string) $line['chambre_numero']) ?></h2>
                            <p><?= htmlspecialchars((string) $line['categorie_nom']) ?> · Réservation #<?= (int) ($line['reservation_id'] ?? 0) ?></p>
                        </div>
                        <dl class="booking-details">
                            <div><dt>Arrivée</dt><dd><?= htmlspecialchars(substr((string) $line['date_debut'], 0, 10)) ?></dd></div>
                            <div><dt>Départ</dt><dd><?= htmlspecialchars(substr((string) $line['date_fin'], 0, 10)) ?></dd></div>
                            <div><dt>Nuits</dt><dd><?= (int) $line['nuits'] ?></dd></div>
                            <div><dt>Prix / nuit</dt><dd><?= number_format((float) $line['prix_unitaire'], 2, ',', ' ') ?></dd></div>
                            <div><dt>Sous-total</dt><dd><?= number_format((float) $line['sous_total'], 2, ',', ' ') ?></dd></div>
                        </dl>
                        <span class="status-pill" data-status="<?= htmlspecialchars((string) ($line['statut'] ?? 'en préparation')) ?>"><?= htmlspecialchars((string) ($line['statut'] ?? 'en préparation')) ?></span>
                        <?php if (!empty($line['historique_statuts'])): ?>
                            <details class="status-history">
                                <summary>Historique des statuts</summary>
                                <ol class="history-list">
                                    <?php foreach ($line['historique_statuts'] as $entry): ?>
                                        <li class="history-event">
                                            <?= htmlspecialchars((string) ($entry['old_status'] ?? 'Création')) ?>
                                            → <?= htmlspecialchars((string) $entry['new_status']) ?>
                                            · <?= htmlspecialchars((string) $entry['actor_name']) ?>
                                            · <?= htmlspecialchars((string) $entry['changed_at']) ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            </details>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <p><strong>Total :</strong> <?= number_format((float) $group['total'], 2, ',', ' ') ?></p>

            <?php if (!$isStaff && empty($group['lignes'][0]['reservation_id'])): ?>
                <p><a href="/panier-reservation">Modifier et confirmer cette réservation</a></p>
            <?php endif; ?>

            <?php if ($isStaff): ?>
                <?php $hasActiveReservation = false; ?>
                <?php foreach ($group['lignes'] as $line) { if (in_array((string) ($line['statut'] ?? ''), ['en attente', 'confirmée'], true)) $hasActiveReservation = true; } ?>
                <?php if ($hasActiveReservation): ?>
                    <form action="/reservations/groupe/<?= rawurlencode((string) $group['groupe_id']) ?>/annuler" method="POST" onsubmit="return confirm('Annuler toutes les réservations de ce groupe ?');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $csrfToken) ?>">
                        <button class="button-danger" type="submit">Annuler toutes les chambres</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
