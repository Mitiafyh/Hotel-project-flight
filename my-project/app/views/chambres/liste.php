<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des chambres</title>
    <link rel="stylesheet" href="/style.css?v=4">
</head>
<body>
    <?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $role = (string) ($_SESSION['user']['role'] ?? '');
    $isStaff = in_array($role, ['admin', 'receptioniste'], true);
    $isAdmin = ($role === 'admin');
    $isClient = ($role === 'client');
    $isVisitor = empty($_SESSION['user']);
    ?>

    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <h1>Liste des chambres</h1>

    <form method="get" action="/chambres" class="list-toolbar">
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
            <a href="/chambres/create">+ Nouvelle chambre</a>
        </p>
    <?php endif; ?>

    <?php if (empty($chambres)): ?>
        <p>Aucune chambre enregistrée pour le moment.</p>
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
                            <dt>Prix par nuit</dt>
                            <dd><?= number_format((float) ($ch['prix'] ?? 0), 2, ',', ' ') ?></dd>
                        </div>
                        <div>
                            <dt>Disponibilité</dt>
                            <dd class="<?= !empty($ch['disponible_maintenant']) ? 'availability-available' : 'availability-unavailable' ?>">
                                <?php if (!empty($ch['disponible_maintenant'])): ?>
                                    Disponible actuellement
                                <?php else: ?>
                                    Indisponible actuellement
                                    <?php if (!empty($ch['prochaine_disponibilite'])): ?>
                                        <br>Prochaine date : <?= htmlspecialchars((new DateTime((string) $ch['prochaine_disponibilite']))->format('d/m/Y')) ?>
                                    <?php else: ?>
                                        <br>Date inconnue
                                    <?php endif; ?>
                                <?php endif; ?>
                            </dd>
                        </div>
                    </dl>

                    <div class="record-actions">
                        <a class="button-link" href="/chambres/<?= $id ?>">Détails</a>
                        <?php if (!$isStaff && ($isClient || $isVisitor)): ?>
                            <?php $reservationUrl = $isClient ? '/reserver/' . $id : '/login?redirect=' . rawurlencode('/reserver/' . $id); ?>
                            <a class="button-link button-secondary" href="<?= htmlspecialchars($reservationUrl) ?>">Réserver</a>
                        <?php endif; ?>
                        <?php if ($isStaff): ?>
                            <a class="button-link button-secondary" href="/chambres/<?= $id ?>/edit">Modifier</a>
                            <form action="/chambres/<?= $id ?>/delete" method="POST" data-confirm="Supprimer cette chambre ?" onsubmit="return confirm('Voulez-vous vraiment supprimer cette chambre ?');">
                                <button class="button-danger" type="submit">Supprimer</button>
                            </form>
                            <?php if ($isAdmin): ?>
                                <form action="/chambres/<?= $id ?>/force-delete" method="POST" data-confirm="Suppression definitive : continuer ?" onsubmit="return confirm('Suppression definitive: cette action est irreversible. Continuer ?');">
                                    <button class="button-danger" type="submit">Suppression definitive</button>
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
