<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilisateurs</title>
    <link rel="stylesheet" href="/style.css?v=3">
</head>
<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>
    
    <h1>Gestion des utilisateurs</h1>

    <p>
        <a href="/users/create">+ Nouvel utilisateur</a> |
        <a href="/corbeille?type=users">Corbeille des utilisateurs</a>
    </p>

    <?php if (!empty($error)): ?>
        <p style="color: red;"><?= htmlspecialchars((string) $error) ?></p>
    <?php endif; ?>

    <div class="record-grid">
        <?php foreach ($users as $u): ?>
            <article class="record-card">
                <div class="record-card-header">
                    <h2><?= htmlspecialchars((string) $u['prenom'] . ' ' . $u['nom']) ?></h2>
                    <span class="status-pill"><?= htmlspecialchars((string) $u['role']) ?></span>
                </div>
                <dl class="record-details">
                    <div><dt>Email</dt><dd><?= htmlspecialchars((string) $u['email']) ?></dd></div>
                    <div><dt>Téléphone</dt><dd><?= htmlspecialchars((string) ($u['telephone'] ?? '—')) ?></dd></div>
                </dl>
                <div class="record-actions">
                    <a class="button-link button-secondary" href="/users/<?= (int) $u['id'] ?>/edit">Modifier</a>
                    <form action="/users/<?= (int) $u['id'] ?>/delete" method="POST" data-confirm="Supprimer cet utilisateur ?" onsubmit="return confirm('Voulez-vous vraiment supprimer cet utilisateur ?');">
                        <button class="button-danger" type="submit">Supprimer</button>
                    </form>
                    <form action="/users/<?= (int) $u['id'] ?>/force-delete" method="POST" data-confirm="Cette suppression est définitive. L’historique des réservations sera conservé.">
                        <button class="button-danger" type="submit">Supprimer définitivement</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</body>
</html>
