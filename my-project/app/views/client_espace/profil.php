<?php
use app\utils\Authorization;
use app\utils\Translator;

$prefs = $_SESSION['user_preferences'] ?? [
    'langue' => 'fr',
    'notifications_enabled' => 1,
];
$currentLang = in_array(($prefs['langue'] ?? 'fr'), ['fr', 'en'], true) ? $prefs['langue'] : 'fr';
$notifEnabled = !empty($prefs['notifications_enabled']);
$token = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(Translator::currentLang(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(Translator::trans('nav.profile'), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>

    <main class="content">
        <h1><?= htmlspecialchars(Translator::trans('nav.profile'), ENT_QUOTES, 'UTF-8') ?></h1>

        <form action="/profil" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $token ?>">

            <label for="nom">Nom</label>
            <input id="nom" name="nom" type="text" value="<?= htmlspecialchars((string) ($user['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>

            <label for="prenom">Prenom (non modifiable)</label>
            <input id="prenom" name="prenom" type="text" value="<?= htmlspecialchars((string) ($user['prenom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" readonly>

            <p><strong>Email actuel :</strong> <?= htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                <?= Authorization::isEmailVerified($user ?? null) ? '· Vérifié' : '· Non vérifié' ?></p>

            <button type="submit">Mettre à jour le profil</button>
        </form>

        <form action="/profil/preferences" method="POST">
            <h2><?= htmlspecialchars(Translator::trans('pref.title'), ENT_QUOTES, 'UTF-8') ?></h2>
            <input type="hidden" name="csrf_token" value="<?= $token ?>">

            <label for="langue"><?= htmlspecialchars(Translator::trans('pref.language'), ENT_QUOTES, 'UTF-8') ?></label>
            <select id="langue" name="langue">
                <option value="fr"<?= $currentLang === 'fr' ? ' selected' : '' ?>>Français</option>
                <option value="en"<?= $currentLang === 'en' ? ' selected' : '' ?>>English</option>
            </select>

            <label>
                <input type="checkbox" name="notifications_enabled" value="1"<?= $notifEnabled ? ' checked' : '' ?>>
                <?= htmlspecialchars(Translator::trans('pref.notifications'), ENT_QUOTES, 'UTF-8') ?>
            </label>
            <small><?= htmlspecialchars(Translator::trans('pref.notifications_help'), ENT_QUOTES, 'UTF-8') ?></small>

            <button type="submit"><?= htmlspecialchars(Translator::trans('pref.save'), ENT_QUOTES, 'UTF-8') ?></button>
        </form>

        <form action="/profil/email" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $token ?>">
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
            <input type="hidden" name="csrf_token" value="<?= $token ?>">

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
