<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte</title>
    <link rel="stylesheet" href="/style.css?v=3">
</head>
<body>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>

    <h1>Créer un compte client</h1>

    <?php if (!empty($error)): ?>
        <p style="color: red;"><?= htmlspecialchars((string) $error) ?></p>
    <?php endif; ?>

    <form action="/register" method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? '')) ?>">
        <label for="nom">Nom :</label>
        <input type="text" name="nom" id="nom" maxlength="50" value="<?= htmlspecialchars((string) ($nom ?? '')) ?>" required><br>

        <label for="prenom">Prénom :</label>
        <input type="text" name="prenom" id="prenom" maxlength="50" value="<?= htmlspecialchars((string) ($prenom ?? '')) ?>" required><br>

        <label for="email">Email :</label>
        <input type="email" name="email" id="email" maxlength="100" value="<?= htmlspecialchars((string) ($email ?? '')) ?>" required><br>

        <label for="telephone">Téléphone :</label>
        <input type="text" name="telephone" id="telephone" maxlength="15" value="<?= htmlspecialchars((string) ($telephone ?? '')) ?>" required><br>

        <label for="password">Mot de passe :</label>
        <input type="password" name="password" id="password" minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d\s])\S{8,128}" title="8 caractères minimum avec majuscule, minuscule, chiffre et caractère spécial" required><br>
        <small>8 caractères minimum, avec majuscule, minuscule, chiffre et caractère spécial.</small><br>

        <button type="submit">Créer mon compte</button>
    </form>

    <p><a href="/login">Déjà un compte ? Se connecter</a></p>
</body>
</html>
