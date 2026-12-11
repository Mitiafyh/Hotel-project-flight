<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil</title>
    <link rel="stylesheet" href="/style.css?v=4">
</head>
<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>

    <main class="content">
        <h1>Mon profil</h1>

        <form action="/profil" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? '')) ?>">

            <label for="nom">Nom</label>
            <input id="nom" name="nom" type="text" value="<?= htmlspecialchars((string) ($user['nom'] ?? '')) ?>" required>

            <label for="prenom">Prenom (non modifiable)</label>
            <input id="prenom" name="prenom" type="text" value="<?= htmlspecialchars((string) ($user['prenom'] ?? '')) ?>" readonly>

            <p><strong>Email actuel :</strong> <?= htmlspecialchars((string) ($user['email'] ?? '')) ?>
                <?= \app\utils\Authorization::isEmailVerified($user ?? null) ? '· Vérifié' : '· Non vérifié' ?></p>

            <button type="submit">Mettre à jour le profil</button>
        </form>

        <form action="/profil/email" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? '')) ?>">
            <label for="email">Nouvelle adresse e-mail</label>
            <input id="email" name="email" type="email" maxlength="254" required>
            <button type="submit">Envoyer le lien de confirmation</button>
            <p>Votre adresse actuelle reste active jusqu’à la confirmation du lien envoyé à la nouvelle adresse.</p>
        </form>
        <?php if (!empty($debugVerificationLink)): ?>
            <p role="status">Lien de confirmation local :
                <a href="<?= htmlspecialchars((string) $debugVerificationLink, ENT_QUOTES, 'UTF-8') ?>">Ouvrir le lien</a>
            </p>
        <?php endif; ?>

        <form action="/profil/password" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? '')) ?>">

            <label for="old_password">Ancien mot de passe</label>
            <input id="old_password" name="old_password" type="password" required>

            <label for="new_password">Nouveau mot de passe</label>
            <input id="new_password" name="new_password" type="password" required>

            <label for="confirm_password">Confirmer le nouveau mot de passe</label>
            <input id="confirm_password" name="confirm_password" type="password" required>

            <button type="submit">Changer le mot de passe</button>
        </form>
    </main>
</body>
</html>
