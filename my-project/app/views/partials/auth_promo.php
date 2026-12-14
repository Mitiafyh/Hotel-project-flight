<?php use app\utils\Translator; ?>
<aside class="auth-promo" aria-label="<?= htmlspecialchars(Translator::trans('app.title'), ENT_QUOTES, 'UTF-8') ?>">
    <div class="auth-promo-visual">
        <img src="/images/hotel-cover.jpg" alt="Espace de détente de l’hôtel">
        <span class="auth-promo-badge"><?= htmlspecialchars(Translator::trans('app.title'), ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <div class="auth-promo-copy">
        <span class="auth-eyebrow"><?= htmlspecialchars(Translator::trans('app.title'), ENT_QUOTES, 'UTF-8') ?></span>
        <h2><?= htmlspecialchars(Translator::trans('auth.promo_title'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars(Translator::trans('auth.promo_text'), ENT_QUOTES, 'UTF-8') ?></p>
        <ul class="auth-services">
            <li><?= htmlspecialchars(Translator::trans('auth.service_rooms'), ENT_QUOTES, 'UTF-8') ?></li>
            <li><?= htmlspecialchars(Translator::trans('auth.service_booking'), ENT_QUOTES, 'UTF-8') ?></li>
            <li><?= htmlspecialchars(Translator::trans('auth.service_support'), ENT_QUOTES, 'UTF-8') ?></li>
        </ul>
    </div>
</aside>
