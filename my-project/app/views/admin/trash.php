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
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>

    <main class="content">
        <h1><?= \app\utils\Translator::trans('trash.title') ?></h1>
        <p class="page-intro">Retrouvez les éléments supprimés, restaurez-les ou supprimez-les définitivement.</p>

        <nav class="trash-filters" aria-label="Filtre de la corbeille">
            <a href="/corbeille?type=all"<?= $selectedType === 'all' ? ' aria-current="page"' : '' ?>><?= \app\utils\Translator::trans('trash.all') ?></a> |
            <a href="/corbeille?type=chambres"<?= $selectedType === 'chambres' ? ' aria-current="page"' : '' ?>><?= \app\utils\Translator::trans('trash.rooms') ?></a> |
            <a href="/corbeille?type=clients"<?= $selectedType === 'clients' ? ' aria-current="page"' : '' ?>><?= \app\utils\Translator::trans('trash.clients') ?></a> |
            <a href="/corbeille?type=users"<?= $selectedType === 'users' ? ' aria-current="page"' : '' ?>><?= \app\utils\Translator::trans('trash.users') ?></a>
        </nav>

        <?php if (empty($items)): ?>
            <p><?= \app\utils\Translator::trans('trash.empty') ?></p>
        <?php else: ?>
            <div class="table-responsive trash-table-wrap">
            <table class="trash-table">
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
                        $itemLabel = (string) ($item['label'] ?? '');
                        $avatarLetter = strtoupper(substr($displayType, 0, 1));
                        $deletedAt = (string) ($item['deleted_at'] ?? '');
                        try {
                            $deletedAt = $deletedAt !== ''
                                ? (new DateTimeImmutable($deletedAt))->format('d/m/Y à H:i')
                                : '—';
                        } catch (Throwable $e) {
                            $deletedAt = (string) ($item['deleted_at'] ?? '—');
                        }
                        ?>
                        <tr>
                            <td><span class="trash-type-badge trash-type-<?= htmlspecialchars($entityType, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($displayType) ?></span></td>
                            <td>
                                <div class="trash-item-summary">
                                    <?php if (!empty($item['photo'])): ?>
                                        <img class="trash-thumbnail" src="<?= htmlspecialchars((string) $item['photo'], ENT_QUOTES, 'UTF-8') ?>" alt="Photo de <?= htmlspecialchars($itemLabel, ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                    <?php else: ?>
                                        <span class="trash-avatar trash-avatar-<?= htmlspecialchars($entityType, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"><?= htmlspecialchars($avatarLetter) ?></span>
                                    <?php endif; ?>
                                    <span class="trash-item-copy">
                                        <strong><?= htmlspecialchars($itemLabel) ?></strong>
                                        <small>ID <?= (int) ($item['id'] ?? 0) ?><?= !empty($item['numero']) ? ' · Chambre n° ' . htmlspecialchars((string) $item['numero']) : '' ?></small>
                                    </span>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($deletedAt) ?></td>
                            <td class="trash-actions-cell">
                                <div class="trash-actions">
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
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
