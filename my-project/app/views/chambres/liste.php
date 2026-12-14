<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\app\utils\Translator::currentLang(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(\app\utils\Translator::trans('rooms.title'), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body>
    <?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $role = (string) ($_SESSION['user']['role'] ?? '');
    $isStaff = in_array($role, ['admin', 'receptioniste'], true);
    $isClient = ($role === 'client');
    $isVisitor = empty($_SESSION['user']);
    ?>

    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <h1><?= htmlspecialchars(\app\utils\Translator::trans('rooms.title'), ENT_QUOTES, 'UTF-8') ?></h1>

    <form method="get" action="/chambres" class="list-toolbar">

        <label><?= \app\utils\Translator::trans('common.search') ?> <input type="search" name="q" value="<?= htmlspecialchars((string) ($q ?? '')) ?>" placeholder="<?= htmlspecialchars(\app\utils\Translator::trans('rooms.number') . ' / ' . \app\utils\Translator::trans('common.category')) ?>"></label>
        <label><?= \app\utils\Translator::trans('common.category') ?> <select name="category"><option value=""><?= \app\utils\Translator::trans('common.all') ?></option><?php foreach (($categories ?? []) as $item): ?><option value="<?= htmlspecialchars((string) $item['nom']) ?>" <?= ($category ?? '') === $item['nom'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $item['nom']) ?></option><?php endforeach; ?></select></label>
        <label><?= \app\utils\Translator::trans('common.sort') ?> <select name="sort"><?php foreach (['numero' => \app\utils\Translator::trans('rooms.number'), 'prix' => \app\utils\Translator::trans('rooms.price'), 'capacite' => 'Capacité', 'categorie' => \app\utils\Translator::trans('common.category')] as $key => $label): ?><option value="<?= $key ?>" <?= ($sort ?? 'numero') === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
        <label><?= \app\utils\Translator::trans('common.order') ?> <select name="dir"><option value="ASC" <?= ($dir ?? '') === 'ASC' ? 'selected' : '' ?>><?= \app\utils\Translator::trans('common.ascending') ?></option><option value="DESC" <?= ($dir ?? '') === 'DESC' ? 'selected' : '' ?>><?= \app\utils\Translator::trans('common.descending') ?></option></select></label>
        <label><?= \app\utils\Translator::trans('common.per_page') ?> <select name="per_page"><?php foreach ([10, 25, 50] as $size): ?><option value="<?= $size ?>" <?= ($perPage ?? 10) === $size ? 'selected' : '' ?>><?= $size ?></option><?php endforeach; ?></select></label>
        <button type="submit"><?= \app\utils\Translator::trans('common.apply') ?></button>

        <label>Recherche <input type="search" name="q" value="<?= htmlspecialchars((string) ($q ?? '')) ?>" placeholder="Numéro ou catégorie"></label>
        <label>Catégorie <select name="category"><option value="">Toutes</option><?php foreach (($categories ?? []) as $item): ?><option value="<?= htmlspecialchars((string) $item['nom']) ?>" <?= ($category ?? '') === $item['nom'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $item['nom']) ?></option><?php endforeach; ?></select></label>
        <label>Disponibilité <select name="availability"><option value="">Toutes</option><option value="available" <?= ($availability ?? '') === 'available' ? 'selected' : '' ?>>Disponible</option><option value="en maintenance" <?= ($availability ?? '') === 'en maintenance' ? 'selected' : '' ?>>En maintenance</option><option value="non disponible" <?= ($availability ?? '') === 'non disponible' ? 'selected' : '' ?>>Non disponible</option></select></label>
        <label>Trier par <select name="sort"><?php foreach (['numero' => 'Numéro', 'prix' => 'Prix', 'capacite' => 'Capacité', 'categorie' => 'Catégorie'] as $key => $label): ?><option value="<?= $key ?>" <?= ($sort ?? 'numero') === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
        <label>Ordre <select name="dir"><option value="ASC" <?= ($dir ?? '') === 'ASC' ? 'selected' : '' ?>>Croissant</option><option value="DESC" <?= ($dir ?? '') === 'DESC' ? 'selected' : '' ?>>Décroissant</option></select></label>
        <label>Par page <select name="per_page"><?php foreach ([10, 25, 50] as $size): ?><option value="<?= $size ?>" <?= ($perPage ?? 10) === $size ? 'selected' : '' ?>><?= $size ?></option><?php endforeach; ?></select></label>
        <button type="submit">Appliquer</button>
    </form>

    <?php if ($isStaff): ?>
        <p>
            <a href="/chambres/create"><?= \app\utils\Translator::trans('rooms.new') ?></a>
        </p>
    <?php endif; ?>

    <?php if (empty($chambres)): ?>
        <p><?= \app\utils\Translator::trans('common.no_rooms') ?></p>
    <?php else: ?>
        <div class="record-grid">
            <?php foreach ($chambres as $ch): ?>
                <?php $id = (int) ($ch['id'] ?? 0); ?>
                <article class="record-card">
                    <?php if (!empty($ch['photo'])): ?>
                        <img class="record-photo" src="<?= htmlspecialchars((string) $ch['photo']) ?>" alt="Chambre <?= htmlspecialchars((string) ($ch['numero'] ?? '')) ?>">
                    <?php else: ?>
                        <div class="record-photo-placeholder">Aucune photo</div>
                    <?php endif; ?>

                    <div class="record-card-header">
                        <div>
                            <h2>Chambre n° <?= htmlspecialchars((string) ($ch['numero'] ?? '')) ?></h2>
                            <p><?= htmlspecialchars((string) ($ch['categorie'] ?? $ch['nom'] ?? '—')) ?></p>
                        </div>
                    </div>

                    <dl class="record-details">
                        <div>
                            <dt><?= \app\utils\Translator::trans('rooms.price') ?></dt>
                            <dd><?= number_format((float) ($ch['prix'] ?? 0), 2, ',', ' ') ?></dd>
                        </div>
                        <div>
                            <dt><?= \app\utils\Translator::trans('rooms.availability') ?></dt>
                            <dd class="<?= !empty($ch['disponible_maintenant']) ? 'availability-available' : 'availability-unavailable' ?>">
                                <?php if (!empty($ch['disponible_maintenant'])): ?>
                                    <?= \app\utils\Translator::trans('rooms.available') ?>
                                <?php else: ?>
                                    <?= \app\utils\Translator::trans('rooms.unavailable') ?>
                                    <?php if (!empty($ch['prochaine_disponibilite'])): ?>
                                        <br><?= \app\utils\Translator::trans('rooms.next_date') ?><?= htmlspecialchars((new DateTime((string) $ch['prochaine_disponibilite']))->format('d/m/Y')) ?>
                                    <?php else: ?>
                                        <br><?= \app\utils\Translator::trans('rooms.unknown_date') ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </dd>
                        </div>
                    </dl>

                    <div class="record-actions">
                        <a class="button-link" href="/chambres/<?= $id ?>"><?= \app\utils\Translator::trans('common.details') ?></a>
                        <?php if (!$isStaff && ($isClient || $isVisitor)): ?>
                            <?php $reservationUrl = $isClient ? '/reserver/' . $id : '/login?redirect=' . rawurlencode('/reserver/' . $id); ?>
                            <a class="button-link button-secondary" href="<?= htmlspecialchars($reservationUrl) ?>"><?= \app\utils\Translator::trans('common.book') ?></a>
                        <?php endif; ?>
                        <?php if ($isStaff): ?>
                            <a class="button-link button-secondary" href="/chambres/<?= $id ?>/edit"><?= \app\utils\Translator::trans('common.edit') ?></a>
                            <form action="/chambres/<?= $id ?>/delete" method="POST" data-confirm="Supprimer cette chambre ?" onsubmit="return confirm('Voulez-vous vraiment supprimer cette chambre ?');">
                                <button class="button-danger" type="submit">Supprimer</button>
                            </form>
                            <?php if (!empty($isAdmin)): ?>
                                <form action="/chambres/<?= $id ?>/force-delete" method="POST" data-confirm="Supprimer définitivement cette chambre ?">
                                    <button class="button-danger" type="submit">Supprimer définitivement</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php include __DIR__ . '/../partials/notifications.php'; ?>
</body>
</html>
