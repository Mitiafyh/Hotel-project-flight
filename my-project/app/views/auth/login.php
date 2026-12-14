<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\app\utils\Translator::currentLang(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \app\utils\Translator::trans('auth.login') ?></title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body class="auth-page">
    <?php include __DIR__ . '/../partials/language_switcher.php'; ?>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>

    <div class="auth-layout">
        <?php include __DIR__ . '/../partials/auth_promo.php'; ?>
        <main class="auth-content">
    <a class="auth-back-link" href="/chambres">← <?= \app\utils\Translator::trans('nav.rooms') ?></a>
    <h1><?= \app\utils\Translator::trans('auth.login') ?></h1>
    <p class="auth-intro"><?= \app\utils\Translator::trans('auth.welcome_back') ?></p>

    <?php if (!empty($error)): ?>
        <p style="color: red;"><?= htmlspecialchars((string) $error) ?></p>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <p style="color: green;"><?= htmlspecialchars((string) $success) ?></p>
    <?php endif; ?>

    <form class="auth-form" action="/login" method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? '')) ?>">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars((string) ($redirect ?? '')) ?>">
        <label for="email"><?= \app\utils\Translator::trans('auth.email') ?> :</label>
        <input type="email" name="email" id="email" value="<?= htmlspecialchars((string) ($email ?? '')) ?>" required><br>

        <label for="password"><?= \app\utils\Translator::trans('auth.password') ?> :</label>
        <input type="password" name="password" id="password" required><br>

        <button type="submit"><?= \app\utils\Translator::trans('auth.submit_login') ?></button>
    </form>

    <p class="auth-links"><a href="/register"><?= \app\utils\Translator::trans('nav.register') ?></a><a href="/forgot-password">Mot de passe oublié ?</a></p>

    <details class="auth-secondary-action">
        <summary>Renvoyer le lien de vérification</summary>
    <form class="auth-form auth-form-secondary" action="/resend-verification" method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? '')) ?>">
        <label for="resend_email">Email :</label>
        <input type="email" name="email" id="resend_email" value="<?= htmlspecialchars((string) ($email ?? '')) ?>" required>
        <button type="submit">Renvoyer le lien</button>
    </form>
    </details>
        </main>
    </div>
</body>
</html>
