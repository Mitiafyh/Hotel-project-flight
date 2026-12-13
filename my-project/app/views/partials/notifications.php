<?php

use app\utils\Notifications;

$notifications = Notifications::pull();

if (!empty($_SESSION['flash_success'])) {
    $notifications[] = ['type' => 'success', 'message' => (string) $_SESSION['flash_success']];
    unset($_SESSION['flash_success']);
}
if (!empty($_SESSION['flash_error'])) {
    $notifications[] = ['type' => 'error', 'message' => (string) $_SESSION['flash_error']];
    unset($_SESSION['flash_error']);
}

$notificationsEnabled = (int) ($_SESSION['user_preferences']['notifications_enabled'] ?? 1) === 1;

if (!empty($error)) {
    $notifications[] = ['type' => 'error', 'message' => (string) $error];
}
if (!empty($success)) {
    $notifications[] = ['type' => 'success', 'message' => (string) $success];
}

$queryMessage = (string) ($_GET['message'] ?? '');
$queryError = (string) ($_GET['error'] ?? '');

$messages = [
    'confirmee' => 'La réservation a été confirmée.',
    'annulee' => 'La réservation a été annulée.',
    'cree' => 'Création effectuée avec succès.',
    'modifie' => 'Modification effectuée avec succès.',
    'supprime' => 'Suppression effectuée avec succès.',
    'supprime_definitif' => 'Suppression definitive effectuee avec succes.',
    'inscription' => 'Votre compte a été créé. Vous pouvez maintenant vous connecter.',
    'profil_modifie' => 'Votre profil a ete modifie avec succes.',
    'motdepasse_modifie' => 'Votre mot de passe a ete modifie avec succes.',
    'corbeille_restauree' => 'L’élément a été restauré.',
    'verification_email_envoyee' => 'Un lien de confirmation a été envoyé à votre nouvelle adresse e-mail. Il est valable 24 heures.',
];

$errors = [
    'indisponible' => 'Cette chambre n’est plus disponible pour cette période.',
    'annulation' => 'La réservation n’a pas pu être annulée.',
    'suppression' => 'La suppression n’a pas pu être effectuée.',
    'force_suppression' => 'La suppression definitive a echoue (entites liees ou droits insuffisants).',
    'corbeille_action' => 'Cette action a échoué. L’élément est peut-être lié à des réservations ou a déjà été traité.',
    'confirmation' => 'La réservation n’a pas pu être confirmée en raison d’une erreur technique. Réessayez ou consultez le journal du serveur.',
];

if (isset($messages[$queryMessage])) {
    $notifications[] = ['type' => 'success', 'message' => $messages[$queryMessage]];
}
if (isset($errors[$queryError])) {
    $notifications[] = ['type' => 'error', 'message' => $errors[$queryError]];
}

if (!$notificationsEnabled) {
    $notifications = array_values(array_filter(
        $notifications,
        static fn (array $notification): bool => ($notification['type'] ?? '') !== 'success'
    ));
}
?>

<div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true">
    <?php foreach ($notifications as $notification): ?>
        <?php
            $type = in_array((string) ($notification['type'] ?? ''), ['success', 'error'], true)
                ? (string) $notification['type']
                : 'error';
            $message = trim((string) ($notification['message'] ?? ''));
        ?>
        <?php if ($message !== ''): ?>
            <div class="toast toast-<?= htmlspecialchars($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
                <span class="toast-icon" aria-hidden="true"><?= $type === 'success' ? '✓' : '!' ?></span>
                <span class="toast-message"><?= htmlspecialchars($message) ?></span>
                <button class="toast-close" type="button" aria-label="Fermer">×</button>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<div id="loading-overlay" class="loading-overlay" aria-hidden="true">
    <div class="loading-box" role="status">
        <span class="loading-spinner" aria-hidden="true"></span>
        <span>Chargement...</span>
    </div>
</div>

<script nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce')) ?>">
(() => {
    const initUiBehavior = () => {
        const container = document.getElementById('toast-container');
        const overlay = document.getElementById('loading-overlay');

        if (container) {
            container.querySelectorAll('.toast').forEach((toast, index) => {
                const close = () => {
                    toast.classList.add('toast-leaving');
                    window.setTimeout(() => toast.remove(), 220);
                };
                toast.querySelector('.toast-close')?.addEventListener('click', close);
                window.setTimeout(close, 5200 + (index * 500));
            });
        }

        document.querySelectorAll('form').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (form.dataset.loading === 'done') {
                    event.preventDefault();
                    return;
                }

                if (!form.checkValidity()) return;

                const action = String(form.getAttribute('action') || '').toLowerCase();
                const confirmMessage = form.getAttribute('data-confirm');
                const isDestructiveAction = confirmMessage !== null || action.includes('/delete') || action.includes('/annuler');

                if (isDestructiveAction) {
                    const message = (confirmMessage || 'Confirmer cette action ?').trim();
                    if (!window.confirm(message)) {
                        event.preventDefault();
                        return;
                    }
                }

                form.dataset.loading = 'done';
                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((control) => {
                    control.disabled = true;
                    control.dataset.originalText = control.textContent || '';
                    if (control.tagName === 'BUTTON') {
                        control.innerHTML = '<span class="button-spinner" aria-hidden="true"></span> Chargement...';
                    }
                });

                if (overlay) {
                    overlay.classList.add('is-visible');
                    overlay.setAttribute('aria-hidden', 'false');
                }
            });
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initUiBehavior, { once: true });
    } else {
        initUiBehavior();
    }
})();
</script>
