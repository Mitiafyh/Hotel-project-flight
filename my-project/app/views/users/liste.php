<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilisateurs</title>
</head>
<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    
    <h1>Gestion des utilisateurs</h1>

    <p>
        <a href="/users/create">+ Nouvel utilisateur</a> |
        <a href="/chambres">Chambres</a> |
        <a href="/logout">Déconnexion</a>
    </p>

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
                <th>Rôle</th>
                <th>Téléphone</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= (int) $u['id'] ?></td>
                    <td><?= htmlspecialchars((string) $u['nom']) ?></td>
                    <td><?= htmlspecialchars((string) $u['prenom']) ?></td>
                    <td><?= htmlspecialchars((string) $u['email']) ?></td>
                    <td><?= htmlspecialchars((string) $u['role']) ?></td>
                    <td><?= htmlspecialchars((string) ($u['telephone'] ?? '—')) ?></td>
                    <td>
                        <a href="/users/<?= (int) $u['id'] ?>/edit">Modifier</a> |
                        <form action="/users/<?= (int) $u['id'] ?>/delete" method="POST" style="display:inline;">
                            <button type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>