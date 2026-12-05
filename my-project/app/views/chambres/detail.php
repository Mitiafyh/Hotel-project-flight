<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>

<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <h1>Chambre n° <?= htmlspecialchars((string) ($chambre['numero'] ?? '')) ?></h1>

    <p>
        <a href="/chambres">Retour à la liste</a> |
        <a href="/chambres/<?= (int) $chambre['id'] ?>/edit">Modifier</a>
    </p>

    <?php if (!empty($chambre['photo'])): ?>
        <p>
            <img src="<?= htmlspecialchars((string) $chambre['photo']) ?>" alt="Photo chambre" style="max-width: 350px;">
        </p>
    <?php endif; ?>

    <ul>
        <li>Catégorie : <?= htmlspecialchars((string) ($chambre['categorie'] ?? '')) ?></li>
        <li>Capacité : <?= (int) ($chambre['capacite'] ?? 0) ?></li>
        <li>Cuisine : <?= !empty($chambre['cuisine']) ? 'Oui' : 'Non' ?></li>
        <li>Prix : <?= number_format((float) ($chambre['prix'] ?? 0), 2, ',', ' ') ?></li>
    </ul>

    <?php if (!empty($chambre['description'])): ?>
        <p><?= nl2br(htmlspecialchars((string) $chambre['description'])) ?></p>
    <?php endif; ?>

    <form action="/chambres/<?= (int) $chambre['id'] ?>/delete" method="POST">
        <button type="submit">Supprimer</button>
    </form>
</body>

</html>