<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\app\utils\Translator::currentLang(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(\app\utils\Translator::trans('users.title'), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>
    
    <main class="content users-page">
    <h1><?= \app\utils\Translator::trans('users.title') ?></h1>

    <p>
        <a href="/users/create"><?= \app\utils\Translator::trans('users.new') ?></a> |
        <a href="/corbeille?type=users"><?= \app\utils\Translator::trans('users.trash') ?></a>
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
                    <a class="button-link button-secondary" href="/users/<?= (int) $u['id'] ?>/edit"><?= \app\utils\Translator::trans('common.edit') ?></a>
                    <form action="/users/<?= (int) $u['id'] ?>/delete" method="POST" data-confirm="Supprimer cet utilisateur ?" onsubmit="return confirm('Voulez-vous vraiment supprimer cet utilisateur ?');">
                        <button class="button-danger" type="submit"><?= \app\utils\Translator::trans('common.delete') ?></button>
                    </form>
                    <form action="/users/<?= (int) $u['id'] ?>/force-delete" method="POST" data-confirm="Cette suppression est définitive. L’historique des réservations sera conservé.">
                        <button class="button-danger" type="submit"><?= \app\utils\Translator::trans('common.delete_forever') ?></button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    </main>
</body>
</html>
