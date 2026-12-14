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

<div id="network-status" class="network-status" role="alert" aria-live="assertive" hidden>
    <span class="network-status-icon" aria-hidden="true">⚠</span>
    <span id="network-status-message">Connexion Internet perdue. Votre demande n’a pas été envoyée. Vérifiez votre réseau puis réessayez.</span>
    <button id="network-retry" type="button" disabled>Réessayer</button>
</div>

<div id="connection-indicator" class="connection-indicator" role="status" aria-live="polite">
    <span class="connection-indicator-icon" aria-hidden="true">●</span>
    <span id="connection-indicator-label">Vérification de la connexion…</span>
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
        const networkStatus = document.getElementById('network-status');
        const networkMessage = document.getElementById('network-status-message');
        const retryButton = document.getElementById('network-retry');
        const connectionIndicator = document.getElementById('connection-indicator');
        const connectionIndicatorLabel = document.getElementById('connection-indicator-label');
        let lastSubmittedForm = null;

        const setConnectionState = (isOnline) => {
            if (!connectionIndicator || !connectionIndicatorLabel) return;
            connectionIndicator.classList.toggle('is-online', isOnline);
            connectionIndicator.classList.toggle('is-offline', !isOnline);
            connectionIndicatorLabel.textContent = isOnline ? 'En ligne' : 'Hors ligne';
        };

        const showNetworkError = () => {
            setConnectionState(false);
            if (networkStatus) networkStatus.hidden = false;
            if (networkMessage) networkMessage.textContent = 'Connexion Internet perdue. Votre demande n’a pas été envoyée. Vérifiez votre réseau puis réessayez.';
            if (retryButton) retryButton.disabled = true;
            if (overlay) {
                overlay.classList.remove('is-visible');
                overlay.setAttribute('aria-hidden', 'true');
            }
        };
        const connectionRestored = () => {
            setConnectionState(true);
            if (!networkStatus || networkStatus.hidden) return;
            if (networkMessage) networkMessage.textContent = 'Connexion rétablie. Vous pouvez envoyer à nouveau votre demande.';
            if (retryButton) retryButton.disabled = false;
        };
        const draftKey = (form, index) => `hotel-form-draft:${location.pathname}:${form.getAttribute('action') || ''}:${form.id || index}`;
        const generateIdempotencyKey = () => (
            typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
                ? crypto.randomUUID()
                : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (character) => {
                    const value = Math.floor(Math.random() * 16);
                    return (character === 'x' ? value : (value & 0x3) | 0x8).toString(16);
                })
        );
        const ensureIdempotencyKey = (form, renew = false) => {
            if (String(form.method || 'get').toLowerCase() !== 'post') return;
            let field = form.querySelector('input[name="idempotency_key"]');
            if (!field) {
                field = document.createElement('input');
                field.type = 'hidden';
                field.name = 'idempotency_key';
                form.appendChild(field);
            }
            if (renew || !field.value) {
                field.value = generateIdempotencyKey();
            }
        };
        const saveDraft = (form, index) => {
            const values = {};
            Array.from(form.elements).forEach((field) => {
                if (!field.name || ['password', 'file', 'submit', 'button', 'reset'].includes(field.type) || ['csrf_token', 'idempotency_key'].includes(field.name)) return;
                if (field.type === 'checkbox' || field.type === 'radio') {
                    values[field.name] = values[field.name] || [];
                    if (field.checked) values[field.name].push(field.value);
                    return;
                }
                if (field.tagName === 'SELECT' && field.multiple) {
                    values[field.name] = Array.from(field.selectedOptions).map((option) => option.value);
                    return;
                }
                values[field.name] = field.value;
            });
            try {
                sessionStorage.setItem(draftKey(form, index), JSON.stringify(values));
            } catch (_) {
                // Le formulaire reste utilisable si le stockage du navigateur est indisponible.
            }
        };
        const restoreDraft = (form, index) => {
            let values;
            try {
                values = JSON.parse(sessionStorage.getItem(draftKey(form, index)) || 'null');
            } catch (_) {
                values = null;
            }
            if (!values) return;
            Array.from(form.elements).forEach((field) => {
                if (!field.name || !(field.name in values) || ['password', 'file'].includes(field.type)) return;
                const value = values[field.name];
                if (field.type === 'checkbox' || field.type === 'radio') {
                    field.checked = Array.isArray(value) && value.includes(field.value);
                } else if (field.tagName === 'SELECT' && field.multiple) {
                    Array.from(field.options).forEach((option) => { option.selected = Array.isArray(value) && value.includes(option.value); });
                } else {
                    field.value = value;
                }
            });
        };

        window.addEventListener('offline', showNetworkError);
        window.addEventListener('online', connectionRestored);
        if (!navigator.onLine) showNetworkError();
        else setConnectionState(true);
        retryButton?.addEventListener('click', () => {
            if (!navigator.onLine) return;
            if (lastSubmittedForm) {
                lastSubmittedForm.dataset.retryingSubmission = '1';
                lastSubmittedForm.dataset.loading = '';
                lastSubmittedForm.requestSubmit();
                return;
            }
            window.location.reload();
        });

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

        document.querySelectorAll('form').forEach((form, index) => {
            ensureIdempotencyKey(form);
            restoreDraft(form, index);
            form.addEventListener('input', () => saveDraft(form, index));
            form.addEventListener('change', () => saveDraft(form, index));
            form.addEventListener('submit', (event) => {
                saveDraft(form, index);
                lastSubmittedForm = form;
                if (!navigator.onLine) {
                    event.preventDefault();
                    showNetworkError();
                    return;
                }

                if (form.dataset.loading === 'done') {
                    event.preventDefault();
                    return;
                }

                if (!form.checkValidity()) return;

                const isRetryingSubmission = form.dataset.retryingSubmission === '1';
                if (isRetryingSubmission) {
                    delete form.dataset.retryingSubmission;
                } else {
                    ensureIdempotencyKey(form, true);
                }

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
