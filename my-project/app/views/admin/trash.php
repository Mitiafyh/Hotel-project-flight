<?php
$items = is_array($items ?? null) ? $items : [];
$selectedType = (string) ($selectedType ?? 'all');

$typeLabels = [
    'chambres' => \app\utils\Translator::trans('trash.rooms'),
    'clients' => \app\utils\Translator::trans('trash.clients'),
    'users' => \app\utils\Translator::trans('trash.users'),
];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\app\utils\Translator::currentLang(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \app\utils\Translator::trans('trash.title') ?></title>
    <link rel="stylesheet" href="/style.css?v=3">
</head>
<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>

    <main class="content">
        <h1><?= \app\utils\Translator::trans('trash.title') ?></h1>

        <nav aria-label="Filtre de la corbeille">
            <a href="/corbeille?type=all"<?= $selectedType === 'all' ? ' aria-current="page"' : '' ?>><?= \app\utils\Translator::trans('trash.all') ?></a> |
            <a href="/corbeille?type=chambres"<?= $selectedType === 'chambres' ? ' aria-current="page"' : '' ?>><?= \app\utils\Translator::trans('trash.rooms') ?></a> |
            <a href="/corbeille?type=clients"<?= $selectedType === 'clients' ? ' aria-current="page"' : '' ?>><?= \app\utils\Translator::trans('trash.clients') ?></a> |
            <a href="/corbeille?type=users"<?= $selectedType === 'users' ? ' aria-current="page"' : '' ?>><?= \app\utils\Translator::trans('trash.users') ?></a>
        </nav>

        <?php if (empty($items)): ?>
            <p><?= \app\utils\Translator::trans('trash.empty') ?></p>
        <?php else: ?>
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr>
                        <th><?= \app\utils\Translator::trans('trash.type') ?></th>
                        <th><?= \app\utils\Translator::trans('trash.item') ?></th>
                        <th><?= \app\utils\Translator::trans('trash.deleted_at') ?></th>
                        <th><?= \app\utils\Translator::trans('trash.actions') ?></th>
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
                                    <button type="submit"><?= \app\utils\Translator::trans('common.restore') ?></button>
                                </form>
                                <?php if (!empty($isAdmin)): ?>
                                    <form action="/corbeille/<?= rawurlencode($entityType) ?>/<?= (int) $item['id'] ?>/supprimer-definitivement" method="POST" onsubmit="return confirm('Cette suppression est définitive. Continuer ?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        <button class="button-danger" type="submit"><?= \app\utils\Translator::trans('common.delete_forever') ?></button>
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
