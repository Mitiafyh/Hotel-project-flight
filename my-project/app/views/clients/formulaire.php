<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= !empty($client['id']) ? 'Modifier un client' : 'Nouveau client' ?></title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>

    <div class="layout">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <main class="content">
            <h1><?= !empty($client['id']) ? 'Modifier un client' : 'Ajouter un client' ?></h1>

            <p><a href="/clients">Retour à la liste</a></p>

            <?php if (!empty($error)): ?>
                <p style="color: red;"><?= htmlspecialchars((string) $error) ?></p>
            <?php endif; ?>

            <form
                action="<?= !empty($client['id']) ? '/clients/' . (int) $client['id'] . '/update' : '/clients' ?>"
                method="POST"
            >
                <label for="nom">Nom :</label>
                <input type="text" name="nom" id="nom" maxlength="50" value="<?= htmlspecialchars((string) ($client['nom'] ?? '')) ?>" required><br>

                <label for="prenom">Prénom :</label>
                <input type="text" name="prenom" id="prenom" maxlength="50" value="<?= htmlspecialchars((string) ($client['prenom'] ?? '')) ?>" required><br>

                <label for="email">Email :</label>
                <input type="email" name="email" id="email" maxlength="100" value="<?= htmlspecialchars((string) ($client['email'] ?? '')) ?>" required><br>

                <label for="telephone">Téléphone :</label>
                <input type="text" name="telephone" id="telephone" maxlength="15" value="<?= htmlspecialchars((string) ($client['telephone'] ?? '')) ?>" required><br>

                <label for="password">
                    Mot de passe <?= !empty($client['id']) ? '(laisser vide pour ne pas changer)' : '*' ?> :
                </label>
                <input type="password" name="password" id="password" <?= empty($client['id']) ? 'required' : '' ?>><br>

                <button type="submit"><?= !empty($client['id']) ? 'Enregistrer' : 'Créer' ?></button>
            </form>
        </main>
    </div>
</body>
</html>