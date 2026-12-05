<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des clients</title>
</head>
<body>
    <div class="layout">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <main class="content">
            <h1>Gestion des clients</h1>

            <p><a href="/clients/create">+ Nouveau client</a></p>

            <?php if (!empty($error)): ?>
                <p style="color: red;"><?= htmlspecialchars((string) $error) ?></p>
            <?php endif; ?>

            <table border="1" cellpadding="8" cellspacing="0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Créé le</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (($clients ?? []) as $c): ?>
                        <tr>
                            <td><?= (int) $c['id'] ?></td>
                            <td><?= htmlspecialchars((string) $c['nom']) ?></td>
                            <td><?= htmlspecialchars((string) $c['prenom']) ?></td>
                            <td><?= htmlspecialchars((string) $c['email']) ?></td>
                            <td><?= htmlspecialchars((string) $c['telephone']) ?></td>
                            <td><?= htmlspecialchars((string) $c['date_creation']) ?></td>
                            <td>
                                <a href="/clients/<?= (int) $c['id'] ?>/edit">Modifier</a> |
                                <form action="/clients/<?= (int) $c['id'] ?>/delete" method="POST" style="display:inline;">
                                    <button type="submit" onclick="return confirm('Supprimer ce client ?');">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </main>
    </div>
</body>
</html>