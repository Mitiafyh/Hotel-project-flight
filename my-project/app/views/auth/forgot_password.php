<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\app\utils\Translator::currentLang(), ENT_QUOTES, 'UTF-8') ?>"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Mot de passe oublié</title><link rel="stylesheet" href="/style.css?v=11"></head>
<body>
    <?php include __DIR__ . '/../partials/language_switcher.php'; ?>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>
    <h1>Mot de passe oublié</h1>
    <?php if (!empty($success)): ?><p style="color: green;"><?= htmlspecialchars((string) $success) ?></p><?php endif; ?>
    <form action="/forgot-password" method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? '')) ?>">
        <label for="email">Email :</label>
        <input type="email" name="email" id="email" required>
        <button type="submit">Envoyer le lien</button>
    </form>
    <p><a href="/login">Retour à la connexion</a></p>
</body></html>
