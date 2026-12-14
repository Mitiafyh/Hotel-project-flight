<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réserver la chambre <?= htmlspecialchars((string) $chambre['numero']) ?></title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>
    <div class="layout">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <main class="content">
            <h1>Réserver la chambre n° <?= htmlspecialchars((string) $chambre['numero']) ?></h1>

            <p><a href="/">Retour aux chambres</a></p>
            <p><a href="/panier-reservation">Voir le panier de réservation</a></p>

            <p>
                <strong>Capacité :</strong> <?= (int) $chambre['capacite'] ?> pers. |
                <strong>Cuisine :</strong> <?= !empty($chambre['cuisine']) ? 'Oui' : 'Non' ?> |
                <strong>Prix / nuit :</strong> <?= number_format((float) $chambre['prix'], 2, ',', ' ') ?>
            </p>

            <?php if (!empty($error)): ?>
                <p style="color: red;"><?= htmlspecialchars((string) $error) ?></p>
            <?php endif; ?>

            <form action="/panier-reservation/ajouter" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? '')) ?>">
                <input type="hidden" name="id_chambre" value="<?= (int) $chambre['id'] ?>">

                <label for="date_debut">Date d'arrivée :</label>
                <input type="date" name="date_debut" id="date_debut" min="<?= date('Y-m-d') ?>"
                       value="<?= htmlspecialchars((string) ($old['date_debut'] ?? '')) ?>" required><br>

                <label for="date_fin">Date de départ :</label>
                <input type="date" name="date_fin" id="date_fin" min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                       value="<?= htmlspecialchars((string) ($old['date_fin'] ?? '')) ?>" required><br>

                <button type="submit">Ajouter à la commande</button>
            </form>
        </main>
    </div>
</body>
</html>