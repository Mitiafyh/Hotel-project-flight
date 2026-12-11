<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des réservations</title>
    <link rel="stylesheet" href="/style.css?v=4">
</head>
<body>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>
    <div class="layout">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <main class="content">
            <h1>Gestion des réservations</h1>

            <form method="get" action="/reservations" class="list-toolbar">
                <label>Recherche <input type="search" name="q" value="<?= htmlspecialchars((string) ($q ?? '')) ?>" placeholder="Client ou chambre"></label>
                <label>Statut <select name="status"><option value="">Tous</option><?php foreach (['en attente', 'confirmée', 'annulée'] as $item): ?><option value="<?= htmlspecialchars($item) ?>" <?= ($status ?? '') === $item ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($item)) ?></option><?php endforeach; ?></select></label>
                <label>Trier par <select name="sort"><?php foreach (['date' => 'Arrivée', 'chambre' => 'Chambre', 'client' => 'Client', 'statut' => 'Statut', 'montant' => 'Montant'] as $key => $label): ?><option value="<?= $key ?>" <?= ($sort ?? 'date') === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
                <label>Ordre <select name="dir"><option value="ASC" <?= ($dir ?? '') === 'ASC' ? 'selected' : '' ?>>Croissant</option><option value="DESC" <?= ($dir ?? '') === 'DESC' ? 'selected' : '' ?>>Décroissant</option></select></label>
                <label>Par page <select name="per_page"><?php foreach ([10, 25, 50] as $size): ?><option value="<?= $size ?>" <?= ($perPage ?? 10) === $size ? 'selected' : '' ?>><?= $size ?></option><?php endforeach; ?></select></label>
                <button type="submit">Appliquer</button>
            </form>

            <?php if (($_GET['message'] ?? '') === 'confirmee'): ?>
                <p>La réservation a été confirmée.</p>
            <?php elseif (($_GET['message'] ?? '') === 'annulee'): ?>
                <p>La réservation a été annulée.</p>
            <?php elseif (($_GET['error'] ?? '') === 'indisponible'): ?>
                <p role="alert">Confirmation impossible : la chambre est déjà réservée ou indisponible sur ce créneau.</p>
            <?php elseif (($_GET['error'] ?? '') === 'annulation'): ?>
                <p role="alert">Cette réservation ne peut plus être annulée.</p>
            <?php endif; ?>
            <?php $paginationPage = $page ?? 1; $paginationPages = $pages ?? 1; $paginationTotal = $total ?? 0; include __DIR__ . '/../partials/pagination.php'; ?>

            <?php if (empty($reservations)): ?>
                <p role="status"><?= ($total ?? 0) === 0 ? 'Aucune réservation ne correspond aux critères choisis.' : 'Aucune réservation enregistrée.' ?></p>
            <?php else: ?>
                <ul class="booking-list">
                    <?php foreach ($reservations as $reservation): ?>
                        <li class="booking-item">
                            <div class="booking-main">
                                <h2>Chambre n° <?= htmlspecialchars((string) $reservation['chambre_numero']) ?></h2>
                                <p><?= htmlspecialchars((string) $reservation['client_prenom'] . ' ' . $reservation['client_nom']) ?> · <?= htmlspecialchars((string) $reservation['categorie_nom']) ?></p>
                                <p>Réservation #<?= (int) $reservation['id'] ?></p>
                                <?php if (!empty($reservation['groupe_id'])): ?>
                                    <p><a href="/reservations/groupe/<?= rawurlencode((string) $reservation['groupe_id']) ?>">Voir le groupe complet</a></p>
                                <?php endif; ?>
                            </div>
                            <dl class="booking-details">
                                <div><dt>Arrivée</dt><dd><?= htmlspecialchars(substr((string) $reservation['date_debut'], 0, 10)) ?></dd></div>
                                <div><dt>Départ</dt><dd><?= htmlspecialchars(substr((string) $reservation['date_fin'], 0, 10)) ?></dd></div>
                                <div><dt>Nuits</dt><dd><?= (int) $reservation['nuits'] ?></dd></div>
                                <div><dt>Montant estimé</dt><dd><?= number_format((float) $reservation['montant_total'], 2, ',', ' ') ?></dd></div>
                            </dl>
                            <span class="status-pill" data-status="<?= htmlspecialchars((string) $reservation['statut']) ?>"><?= htmlspecialchars((string) $reservation['statut']) ?></span>
                            <?php if (in_array($reservation['statut'], ['en attente', 'confirmée'], true)): ?>
                                <div class="booking-actions">
                                    <?php if ($reservation['statut'] === 'en attente'): ?>
                                        <form action="/reservations/<?= (int) $reservation['id'] ?>/confirmer" method="POST">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $csrfToken) ?>">
                                            <button type="submit">Confirmer</button>
                                        </form>
                                    <?php endif; ?>
                                    <form action="/reservations/<?= (int) $reservation['id'] ?>/annuler" method="POST" data-confirm="Annuler cette réservation ?" onsubmit="return confirm('Voulez-vous vraiment annuler cette réservation ?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $csrfToken) ?>">
                                        <button class="button-danger" type="submit">Annuler</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </main>
    </div>
    <script nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>">
        document.querySelectorAll('.list-toolbar input[type="search"]').forEach((input) => {
            let timer;
            input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => input.form.requestSubmit(), 350); });
        });
    </script>
</body>
</html>
