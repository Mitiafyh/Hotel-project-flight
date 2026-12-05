<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des chambres</title>
</head>
<body>
    <?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $role = (string) ($_SESSION['user']['role'] ?? '');
    $isStaff = in_array($role, ['admin', 'receptioniste'], true);
    $isClient = ($role === 'client');
    ?>

    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <h1>Liste des chambres</h1>

    <?php if ($isStaff): ?>
        <p>
            <a href="/chambres/create">+ Nouvelle chambre</a>
        </p>
    <?php endif; ?>

    <?php if (empty($chambres)): ?>
        <p>Aucune chambre enregistrée pour le moment.</p>
    <?php else: ?>
        <table border="1" cellpadding="8" cellspacing="0">
            <thead>
                <tr>
                    <th>Photo</th>
                    <th>Numéro</th>
                    <th>Catégorie</th>
                    <th>Prix</th>
                        <th>Disponibilité</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($chambres as $ch): ?>
                    <?php $id = (int) ($ch['id'] ?? 0); ?>
                    <tr>
                        <td>
                            <?php if (!empty($ch['photo'])): ?>
                                <img
                                    src="<?= htmlspecialchars((string) $ch['photo']) ?>"
                                    alt="Chambre <?= htmlspecialchars((string) ($ch['numero'] ?? '')) ?>"
                                    style="width: 80px; height: 55px; object-fit: cover;"
                                >
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars((string) ($ch['numero'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string) ($ch['categorie'] ?? $ch['nom'] ?? '—')) ?></td>
                        <td><?= number_format((float) ($ch['prix'] ?? 0), 2, ',', ' ') ?></td>
                        <td>
                            <?php if (!empty($ch['disponible_maintenant'])): ?>
                                Disponible actuellement
                            <?php else: ?>
                                Indisponible actuellement
                                <?php if (!empty($ch['prochaine_disponibilite'])): ?>
                                    <br>Prochaine disponibilité : <?= htmlspecialchars((new DateTime((string) $ch['prochaine_disponibilite']))->format('d/m/Y')) ?>
                                <?php else: ?>
                                    <br>Date de disponibilité inconnue
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="/chambres/<?= $id ?>">
                                <button type="button">Voir détail</button>
                            </a>

                            <?php if ($isClient): ?>
                                <a href="/reserver/<?= $id ?>">
                                    <button type="button">Réserver</button>
                                </a>
                            <?php endif; ?>

                            <?php if ($isStaff): ?>
                                | <a href="/chambres/<?= $id ?>/edit">Modifier</a>
                                | <form
                                    action="/chambres/<?= $id ?>/delete"
                                    method="POST"
                                    style="display: inline;"
                                    onsubmit="return confirm('Supprimer cette chambre ?');"
                                >
                                    <button type="submit">Supprimer</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>