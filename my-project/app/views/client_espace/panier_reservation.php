<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panier de réservation</title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>
    <div class="layout">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <main class="content">
            <h1>Panier de réservation</h1>

            <?php if (($_GET['message'] ?? '') === 'ajoutee'): ?>
                <p>La ligne est enregistrée dans votre réservation en préparation.</p>
            <?php endif; ?>

            <?php if (($_GET['error'] ?? '') === 'vide'): ?>
                <p role="alert">Cette réservation est vide ou ne peut plus être modifiée.</p>
            <?php elseif (($_GET['error'] ?? '') === 'indisponible'): ?>
                <p role="alert">Une chambre n’est plus disponible. Aucune ligne n’a été confirmée; votre réservation en préparation est conservée.</p>
            <?php elseif (($_GET['error'] ?? '') === 'modification'): ?>
                <p role="alert">Cette ligne ne peut pas être modifiée.</p>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <p role="alert"><?= htmlspecialchars((string) $error) ?></p>
            <?php endif; ?>

            <p><a href="/">Ajouter une autre chambre</a></p>

            <?php $lines = $group['lignes'] ?? []; ?>
            <?php if (empty($lines)): ?>
                <p>Aucune ligne en préparation. Ajoutez une chambre pour commencer.</p>
            <?php else: ?>
                <ul class="booking-list">
                    <?php foreach ($lines as $line): ?>
                        <li class="booking-item">
                            <div class="booking-main">
                                <h2>Chambre n° <?= htmlspecialchars((string) $line['chambre_numero']) ?></h2>
                                <p><?= htmlspecialchars((string) $line['categorie_nom']) ?> · <?= number_format((float) $line['prix_unitaire'], 2, ',', ' ') ?> par nuit</p>
                            </div>
                            <dl class="booking-details">
                                <div><dt>Arrivée</dt><dd><?= htmlspecialchars(substr((string) $line['date_debut'], 0, 10)) ?></dd></div>
                                <div><dt>Départ</dt><dd><?= htmlspecialchars(substr((string) $line['date_fin'], 0, 10)) ?></dd></div>
                                <div><dt>Nuits</dt><dd><?= (int) $line['nuits'] ?></dd></div>
                                <div><dt>Sous-total</dt><dd><?= number_format((float) $line['sous_total'], 2, ',', ' ') ?></dd></div>
                            </dl>
                            <form action="/panier-reservation/<?= htmlspecialchars((string) $group['groupe_id']) ?>/lignes/<?= (int) $line['id'] ?>/supprimer" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? '')) ?>">
                                <button class="button-danger" type="submit">Retirer</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <p><strong>Total estimé :</strong> <?= number_format((float) $group['total'], 2, ',', ' ') ?></p>
                <form action="/panier-reservation/<?= htmlspecialchars((string) $group['groupe_id']) ?>/confirmer" method="POST" onsubmit="return confirm('Confirmer toutes les lignes de cette réservation ?');">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? '')) ?>">
                    <button type="submit">Confirmer la réservation</button>
                </form>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>