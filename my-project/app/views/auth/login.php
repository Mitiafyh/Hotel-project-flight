<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion</title>
    <link rel="stylesheet" href="/style.css?v=3">
</head>
<body>
    <h1>Connexion</h1>

    <?php if (!empty($error)): ?>
        <p style="color: red;"><?= htmlspecialchars((string) $error) ?></p>
    <?php endif; ?>

    <form action="/login" method="POST">
        <label for="email">Email :</label>
        <input type="email" name="email" id="email" value="<?= htmlspecialchars((string) ($email ?? '')) ?>" required><br>

        <label for="password">Mot de passe :</label>
        <input type="password" name="password" id="password" required><br>

        <button type="submit">Se connecter</button>
    </form>

    <p><a href="/register">Créer un compte</a></p>
</body>
</html>