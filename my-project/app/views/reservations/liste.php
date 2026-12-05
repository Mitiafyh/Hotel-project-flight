<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des réservations</title>
</head>
<body>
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
                <table border="1" cellpadding="8" cellspacing="0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Chambre</th>
                            <th>Catégorie</th>
                            <th>Arrivée</th>
                            <th>Départ</th>
                            <th>Nuits</th>
                            <th>Montant estimé</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $reservation): ?>
                            <tr>
                                <td><?= (int) $reservation['id'] ?></td>
                                <td><?= htmlspecialchars((string) $reservation['client_prenom'] . ' ' . $reservation['client_nom']) ?></td>
                                <td>N° <?= htmlspecialchars((string) $reservation['chambre_numero']) ?></td>
                                <td><?= htmlspecialchars((string) $reservation['categorie_nom']) ?></td>
                                <td><?= htmlspecialchars(substr((string) $reservation['date_debut'], 0, 10)) ?></td>
                                <td><?= htmlspecialchars(substr((string) $reservation['date_fin'], 0, 10)) ?></td>
                                <td><?= (int) $reservation['nuits'] ?></td>
                                <td><?= number_format((float) $reservation['montant_total'], 2, ',', ' ') ?></td>
                                <td><?= htmlspecialchars((string) $reservation['statut']) ?></td>
                                <td>
                                    <?php if ($reservation['statut'] === 'en attente'): ?>
                                        <form action="/reservations/<?= (int) $reservation['id'] ?>/confirmer" method="POST" style="display:inline;">
                                            <button type="submit">Confirmer</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (in_array($reservation['statut'], ['en attente', 'confirmée'], true)): ?>
                                        <form action="/reservations/<?= (int) $reservation['id'] ?>/annuler" method="POST" style="display:inline;">
                                            <button type="submit" onclick="return confirm('Annuler cette réservation ?');">Annuler</button>
                                        </form>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>