<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\app\utils\Translator::currentLang(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(\app\utils\Translator::trans('clients.title'), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>

    <div class="layout">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <main class="content">
            <h1><?= \app\utils\Translator::trans('clients.title') ?></h1>

            <?php if (($_GET['error'] ?? '') === 'suppression'): ?><p role="alert">Suppression impossible : ce client possède des réservations.</p><?php endif; ?>

            <p><a href="/clients/create"><?= \app\utils\Translator::trans('clients.new') ?></a></p>

            <form method="get" action="/clients" class="list-toolbar">
                <label>Recherche <input type="search" name="q" value="<?= htmlspecialchars((string) ($q ?? '')) ?>" placeholder="Nom, email, téléphone"></label>
                <label>Trier par <select name="sort">
                    <?php foreach (['id' => 'Ajout', 'nom' => 'Nom', 'prenom' => 'Prénom', 'email' => 'Email', 'telephone' => 'Téléphone', 'date' => 'Date de création'] as $key => $label): ?>
                        <option value="<?= $key ?>" <?= ($sort ?? 'id') === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select></label>
                <label>Ordre <select name="dir"><option value="ASC" <?= ($dir ?? '') === 'ASC' ? 'selected' : '' ?>>Croissant</option><option value="DESC" <?= ($dir ?? '') === 'DESC' ? 'selected' : '' ?>>Décroissant</option></select></label>
                <label>Par page <select name="per_page"><?php foreach ([10, 25, 50] as $size): ?><option value="<?= $size ?>" <?= ($perPage ?? 10) === $size ? 'selected' : '' ?>><?= $size ?></option><?php endforeach; ?></select></label>
                <button type="submit">Appliquer</button>
            </form>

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
                            <form action="/clients/<?= (int) $c['id'] ?>/delete" method="POST" data-confirm="Supprimer ce client ?">
                                <button class="button-danger" type="submit"><?= \app\utils\Translator::trans('common.delete') ?></button>
                            </form>
                            <?php if (!empty($isAdmin)): ?>
                                <form action="/clients/<?= (int) $c['id'] ?>/force-delete" method="POST" data-confirm="Supprimer définitivement ce client et son compte ? L’historique des réservations sera conservé.">
                                    <button class="button-danger" type="submit"><?= \app\utils\Translator::trans('common.delete_forever') ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if (empty($clients)): ?><p role="status"><?= \app\utils\Translator::trans('common.no_clients') ?></p><?php endif; ?>
            <?php $paginationPage = $page ?? 1; $paginationPages = $pages ?? 1; $paginationTotal = $total ?? 0; include __DIR__ . '/../partials/pagination.php'; ?>
        </main>
    </div>
    <script nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>">
        document.querySelectorAll('.list-toolbar input[type="search"]').forEach((input) => {
            let timer;
            input.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(() => input.form.requestSubmit(), 350);
            });
        });
    </script>
</body>
</html>
