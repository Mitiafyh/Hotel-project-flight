<?php
use app\utils\Translator;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$currentLanguage = Translator::currentLang();
?>
<form action="/langue" method="POST" class="language-switcher">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="return_to" value="<?= htmlspecialchars((string) ($_SERVER['REQUEST_URI'] ?? '/chambres'), ENT_QUOTES, 'UTF-8') ?>">
    <label for="site-language"><?= htmlspecialchars(Translator::trans('pref.language'), ENT_QUOTES, 'UTF-8') ?></label>
    <select id="site-language" name="langue">
        <option value="fr"<?= $currentLanguage === 'fr' ? ' selected' : '' ?>><?= htmlspecialchars(Translator::trans('lang.fr'), ENT_QUOTES, 'UTF-8') ?></option>
        <option value="en"<?= $currentLanguage === 'en' ? ' selected' : '' ?>><?= htmlspecialchars(Translator::trans('lang.en'), ENT_QUOTES, 'UTF-8') ?></option>
    </select>
    <button type="submit"><?= htmlspecialchars(Translator::trans('common.apply'), ENT_QUOTES, 'UTF-8') ?></button>
</form>
