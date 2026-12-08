<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des clients</title>
    <link rel="stylesheet" href="/style.css?v=3">
</head>
<body>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>

    <div class="layout">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <main class="content">
            <h1>Gestion des clients</h1>

            <p><a href="/clients/create">+ Nouveau client</a></p>

            <?php if (!empty($error)): ?>
                <p style="color: red;"><?= htmlspecialchars((string) $error) ?></p>
            <?php endif; ?>

            <div class="record-grid">
                <?php foreach (($clients ?? []) as $c): ?>
                    <article class="record-card">
                        <div class="record-card-header">
                            <h2><?= htmlspecialchars((string) $c['prenom'] . ' ' . $c['nom']) ?></h2>
                            <span class="status-pill">Client #<?= (int) $c['id'] ?></span>
                        </div>
                        <dl class="record-details">
                            <div><dt>Email</dt><dd><?= htmlspecialchars((string) $c['email']) ?></dd></div>
                            <div><dt>Téléphone</dt><dd><?= htmlspecialchars((string) $c['telephone']) ?></dd></div>
                            <div><dt>Créé le</dt><dd><?= htmlspecialchars((string) $c['date_creation']) ?></dd></div>
                        </dl>
                        <div class="record-actions">
                            <a class="button-link button-secondary" href="/clients/<?= (int) $c['id'] ?>/edit">Modifier</a>
                            <form action="/clients/<?= (int) $c['id'] ?>/delete" method="POST" onsubmit="return confirm('Supprimer ce client ?');">
                                <button class="button-danger" type="submit">Supprimer</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</body>
</html>