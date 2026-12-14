<?php
use app\utils\Translator;

$preferences = is_array($_SESSION['user_preferences'] ?? null) ? $_SESSION['user_preferences'] : [];
$currentLang = in_array((string) ($preferences['langue'] ?? 'fr'), ['fr', 'en'], true)
    ? (string) ($preferences['langue'] ?? 'fr')
    : 'fr';
$notificationsEnabled = (int) ($preferences['notifications_enabled'] ?? 1) === 1;
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(Translator::currentLang(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(Translator::trans('pref.title'), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>

    <main class="content">
        <h1><?= htmlspecialchars(Translator::trans('pref.title'), ENT_QUOTES, 'UTF-8') ?></h1>

        <form action="/preferences" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">

            <label for="langue"><?= htmlspecialchars(Translator::trans('pref.language'), ENT_QUOTES, 'UTF-8') ?></label>
            <select id="langue" name="langue">
                <option value="fr"<?= $currentLang === 'fr' ? ' selected' : '' ?>><?= htmlspecialchars(Translator::trans('lang.fr'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="en"<?= $currentLang === 'en' ? ' selected' : '' ?>><?= htmlspecialchars(Translator::trans('lang.en'), ENT_QUOTES, 'UTF-8') ?></option>
            </select>

            <label>
                <input type="checkbox" name="notifications_enabled" value="1"<?= $notificationsEnabled ? ' checked' : '' ?>>
                <?= htmlspecialchars(Translator::trans('pref.notifications'), ENT_QUOTES, 'UTF-8') ?>
            </label>
            <small><?= htmlspecialchars(Translator::trans('pref.notifications_help'), ENT_QUOTES, 'UTF-8') ?></small>

            <button type="submit"><?= htmlspecialchars(Translator::trans('pref.save'), ENT_QUOTES, 'UTF-8') ?></button>
        </form>
    </main>
</body>
</html>
