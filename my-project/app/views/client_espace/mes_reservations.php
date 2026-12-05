<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes réservations</title>
</head>
<body>
    <div class="layout">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <main class="content">
            <h1>Mes réservations</h1>

            <?php if (($_GET['message'] ?? '') === 'annulee'): ?>
                <p>La réservation a été annulée.</p>
            <?php elseif (($_GET['error'] ?? '') === 'annulation'): ?>
                <p role="alert">Cette réservation ne peut plus être annulée.</p>
            <?php endif; ?>

            <p><a href="/">+ Réserver une chambre</a></p>

            <table border="1" cellpadding="8" cellspacing="0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Chambre</th>
                        <th>Catégorie</th>
                        <th>Arrivée</th>
                        <th>Départ</th>
                        <th>Nuits</th>
                        <th>Montant estimé</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (($reservations ?? []) as $r): ?>
                        <tr>
                            <td><?= (int) $r['id'] ?></td>
                            <td>N° <?= htmlspecialchars((string) $r['chambre_numero']) ?></td>
                            <td><?= htmlspecialchars((string) $r['categorie_nom']) ?></td>
                            <td><?= htmlspecialchars(substr((string) $r['date_debut'], 0, 10)) ?></td>
                            <td><?= htmlspecialchars(substr((string) $r['date_fin'], 0, 10)) ?></td>
                            <td><?= (int) $r['nuits'] ?></td>
                            <td><?= number_format((float) $r['montant_total'], 2, ',', ' ') ?></td>
                            <td><?= htmlspecialchars((string) $r['statut']) ?></td>
                            <td>
                                <?php if (in_array((string) ($r['statut'] ?? ''), ['en attente', 'confirmée'], true)): ?>
                                    <form action="/mes-reservations/<?= (int) $r['id'] ?>/annuler" method="POST" style="display:inline;">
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
        </main>
    </div>
</body>
</html>