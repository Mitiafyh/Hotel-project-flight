<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\app\utils\Translator::currentLang(), ENT_QUOTES, 'UTF-8') ?>"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Nouveau mot de passe</title><link rel="stylesheet" href="/style.css?v=11"></head>
<body>
    <?php include __DIR__ . '/../partials/language_switcher.php'; ?>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>
    <h1>Choisir un nouveau mot de passe</h1>
    <?php if (!empty($error)): ?><p style="color: red;"><?= htmlspecialchars((string) $error) ?></p><?php endif; ?>
    <form action="/reset-password/<?= rawurlencode((string) $token) ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? '')) ?>">
        <label for="password">Nouveau mot de passe :</label>
        <input type="password" name="password" id="password" minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d\s])\S{8,128}" required><br>
        <label for="password_confirmation">Confirmer :</label>
        <input type="password" name="password_confirmation" id="password_confirmation" required><br>
        <small>8 caractères minimum, avec majuscule, minuscule, chiffre et caractère spécial.</small><br>
        <button type="submit">Réinitialiser</button>
    </form>
</body></html>
