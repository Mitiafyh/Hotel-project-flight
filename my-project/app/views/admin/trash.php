<?php
$items = is_array($items ?? null) ? $items : [];
$selectedType = (string) ($selectedType ?? 'all');

$typeLabels = [
    'chambres' => 'Chambre',
    'clients' => 'Client',
    'users' => 'Utilisateur',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Corbeille — Administration</title>
    <link rel="stylesheet" href="/style.css?v=3">
</head>
<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>

    <main class="content">
        <h1>Corbeille</h1>

        <nav aria-label="Filtre de la corbeille">
            <a href="/corbeille?type=all"<?= $selectedType === 'all' ? ' aria-current="page"' : '' ?>>Tous</a> |
            <a href="/corbeille?type=chambres"<?= $selectedType === 'chambres' ? ' aria-current="page"' : '' ?>>Chambres</a> |
            <a href="/corbeille?type=clients"<?= $selectedType === 'clients' ? ' aria-current="page"' : '' ?>>Clients</a> |
            <a href="/corbeille?type=users"<?= $selectedType === 'users' ? ' aria-current="page"' : '' ?>>Utilisateurs</a>
        </nav>

        <?php if (empty($items)): ?>
            <p>Aucun élément dans la corbeille.</p>
        <?php else: ?>
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Élément</th>
                        <th>Supprimé le</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $entityType = (string) ($item['entity_type'] ?? '');
                        $displayType = $typeLabels[$entityType] ?? $entityType;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($displayType) ?></td>
                            <td><?= htmlspecialchars((string) ($item['label'] ?? '')) ?></td>
                            <td><?= htmlspecialchars((string) ($item['deleted_at'] ?? '')) ?></td>
                            <td>
                                <form action="/corbeille/<?= rawurlencode($entityType) ?>/<?= (int) $item['id'] ?>/restaurer" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit">Restaurer</button>
                                </form>
                                <?php if (!empty($isAdmin)): ?>
                                    <form action="/corbeille/<?= rawurlencode($entityType) ?>/<?= (int) $item['id'] ?>/supprimer-definitivement" method="POST" onsubmit="return confirm('Cette suppression est définitive. Continuer ?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        <button class="button-danger" type="submit">Supprimer définitivement</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>
