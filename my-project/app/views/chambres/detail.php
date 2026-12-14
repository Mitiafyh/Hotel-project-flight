<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\app\utils\Translator::currentLang(), ENT_QUOTES, 'UTF-8') ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chambre n° <?= htmlspecialchars((string) ($chambre['numero'] ?? '')) ?></title>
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
    $idChambre = (int) ($chambre['id'] ?? 0);
    $reservationUrl = $isClient
        ? '/reserver/' . $idChambre
        : '/login?redirect=' . rawurlencode('/reserver/' . $idChambre);
    ?>

    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <main class="content room-detail">
    <h1>Chambre n° <?= htmlspecialchars((string) ($chambre['numero'] ?? '')) ?></h1>

    <p>
        <a href="/chambres"><?= \app\utils\Translator::trans('common.back') ?></a>
        <?php if (!$isStaff && ($isClient || $isVisitor)): ?>
            | <a href="<?= htmlspecialchars($reservationUrl) ?>"><?= \app\utils\Translator::trans('common.book') ?></a>
        <?php endif; ?>
        <?php if ($isStaff): ?>
            | <a href="/chambres/<?= $idChambre ?>/edit">Modifier</a>
        <?php endif; ?>
    </p>

    <?php if (!empty($chambre['photo'])): ?>
        <p>
            <img class="room-detail-photo" src="<?= htmlspecialchars((string) $chambre['photo']) ?>" alt="Photo chambre <?= htmlspecialchars((string) ($chambre['numero'] ?? '')) ?>">
        </p>
    <?php endif; ?>

    <ul class="detail-specs">
        <li><?= \app\utils\Translator::trans('rooms.category') ?> : <?= htmlspecialchars((string) ($chambre['categorie'] ?? $chambre['nom'] ?? '')) ?></li>
        <li><?= \app\utils\Translator::trans('rooms.capacity') ?> : <?= (int) ($chambre['capacite'] ?? 0) ?> pers.</li>
        <li><?= \app\utils\Translator::trans('rooms.kitchen') ?> : <?= \app\utils\Translator::trans(!empty($chambre['cuisine']) ? 'common.yes' : 'common.no') ?></li>
        <li><?= \app\utils\Translator::trans('rooms.price') ?> : <?= number_format((float) ($chambre['prix'] ?? 0), 2, ',', ' ') ?></li>
        <li>
            <?= \app\utils\Translator::trans('rooms.availability') ?> :
            <?php if (!empty($availability['disponible'])): ?>
                <?= \app\utils\Translator::trans('rooms.available') ?>
            <?php else: ?>
                <?= \app\utils\Translator::trans('rooms.unavailable') ?>.
                <?php if (!empty($availability['prochaine_disponibilite'])): ?>
                    <?= \app\utils\Translator::trans('rooms.next_date') ?><?= htmlspecialchars((new DateTime((string) $availability['prochaine_disponibilite']))->format('d/m/Y')) ?>.
                <?php else: ?>
                    <?= \app\utils\Translator::trans('rooms.unknown_date') ?>.
                <?php endif; ?>
            <?php endif; ?>
        </li>
    </ul>

    <?php if (!empty($chambre['description'])): ?>
        <p><?= nl2br(htmlspecialchars((string) $chambre['description'])) ?></p>
    <?php endif; ?>

    <?php if ($isStaff): ?>
        <form action="/chambres/<?= $idChambre ?>/delete" method="POST" data-confirm="Supprimer cette chambre ?" onsubmit="return confirm('Voulez-vous vraiment supprimer cette chambre ?');">
            <button type="submit">Supprimer</button>
        </form>
        <?php if ($role === 'admin'): ?>
            <form action="/chambres/<?= $idChambre ?>/force-delete" method="POST" data-confirm="Supprimer définitivement cette chambre ?">
                <button class="button-danger" type="submit">Supprimer définitivement</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../partials/notifications.php'; ?>
</body>

</html>
