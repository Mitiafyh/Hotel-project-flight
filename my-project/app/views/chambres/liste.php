<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des chambres</title>
</head>
<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    
    <h1>Liste des chambres</h1>

    <p>
        <a href="/chambres/create">+ Nouvelle chambre</a>
    </p>

    <?php if (empty($chambres)): ?>
        <p>Aucune chambre enregistrée pour le moment.</p>
    <?php else: ?>
        <table border="1">
                <tr>
                    <th>Photo</th>
                    <th>Numéro</th>
                    <th>Catégorie</th>
                    <th>Capacité</th>
                    <th>Cuisine</th>
                    <th>Prix</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($chambres as $ch): ?>
                    <tr>
                        <td>
                            <?php if (!empty($ch['photo'])): ?>
                                <img
                                    src="<?= htmlspecialchars((string) $ch['photo']) ?>"
                                    alt="Chambre <?= htmlspecialchars((string) ($ch['numero'] ?? '')) ?>"
                                    style="width: 80px; height: 55px; object-fit: cover;"
                                >
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars((string) ($ch['numero'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string) ($ch['categorie'] ?? '')) ?></td>
                        <td><?= (int) ($ch['capacite'] ?? 0) ?> pers.</td>
                        <td><?= !empty($ch['cuisine']) ? 'Oui' : 'Non' ?></td>
                        <td><?= number_format((float) ($ch['prix'] ?? 0), 2, ',', ' ') ?></td>
                        <td><?= htmlspecialchars((string) ($ch['description'] ?? '—')) ?></td>
                        <td>
                            <a href="/chambres/<?= (int) $ch['id'] ?>">Voir</a> |
                            <a href="/chambres/<?= (int) $ch['id'] ?>/edit">Modifier</a> |
                            <form
                                action="/chambres/<?= (int) $ch['id'] ?>/delete"
                                method="POST"
                                style="display: inline;"
                                onsubmit="return confirm('Supprimer cette chambre ?');"
                            >
                                <button type="submit">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>