<?php

namespace app\controllers;

use app\models\UserModel;
use app\utils\Authorization;
use app\utils\PasswordPolicy;
use Flight;
use PDOException;

class ProfileController
{
    private UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function show(): void
    {
        $user = $this->requireClientUser();
        if ($user === null) {
            return;
        }

        $stmt = Flight::db()->prepare(
            'SELECT langue, notifications_enabled FROM UserPreference WHERE id_user = :id_user LIMIT 1'
        );
        $stmt->execute([':id_user' => (int) $user['id']]);
        $preferences = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (is_array($preferences)) {
            $_SESSION['user_preferences'] = [
                'langue' => in_array((string) ($preferences['langue'] ?? ''), ['fr', 'en'], true)
                    ? (string) $preferences['langue']
                    : 'fr',
                'notifications_enabled' => (int) ($preferences['notifications_enabled'] ?? 1) === 1 ? 1 : 0,
            ];
        }

        Flight::render('client_espace/profil', [
            'user' => $user,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function showPreferences(): void
    {
        $user = Authorization::currentUser();
        if ($user === null) {
            Flight::redirect('/login');
            return;
        }

        $stmt = Flight::db()->prepare(
            'SELECT langue, notifications_enabled FROM UserPreference WHERE id_user = :id_user LIMIT 1'
        );
        $stmt->execute([':id_user' => (int) $user['id']]);
        $preferences = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (is_array($preferences)) {
            $_SESSION['user_preferences'] = [
                'langue' => in_array((string) ($preferences['langue'] ?? ''), ['fr', 'en'], true)
                    ? (string) $preferences['langue']
                    : 'fr',
                'notifications_enabled' => (int) ($preferences['notifications_enabled'] ?? 1) === 1 ? 1 : 0,
            ];
        }

        Flight::render('preferences/index', ['csrfToken' => $this->csrfToken()]);
    }

    public function updateIdentity(): void
    {
        $user = $this->requireClientUser();
        if ($user === null) {
            return;
        }

        $data = Flight::request()->data->getData();
        if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
            Flight::halt(403, 'Requete invalide. Veuillez reessayer.');
            return;
        }

        $nom = trim((string) ($data['nom'] ?? ''));
        if ($nom === '') {
            Flight::render('client_espace/profil', [
                'user' => array_merge($user, ['nom' => $nom]),
                'csrfToken' => $this->csrfToken(),
                'error' => 'Le nom est obligatoire.',
            ]);
            return;
        }

        try {
            $this->userModel->updateProfileName((int) $user['id'], $nom);
            Flight::redirect('/profil?message=profil_modifie');
        } catch (PDOException $e) {
            Flight::render('client_espace/profil', [
                'user' => array_merge($user, ['nom' => $nom]),
                'csrfToken' => $this->csrfToken(),
                'error' => 'Impossible de modifier le profil.',
            ]);
        }
    }

    public function requestEmailChange(): void
    {
        $user = $this->requireClientUser();
        if ($user === null) return;
        $data = Flight::request()->data->getData();
        if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
            Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
            return;
        }

        $email = strtolower(trim((string) ($data['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strcasecmp($email, (string) $user['email']) === 0) {
            Flight::render('client_espace/profil', [
                'user' => $user,
                'csrfToken' => $this->csrfToken(),
                'error' => 'Saisissez une adresse valide et différente de votre adresse actuelle.',
            ]);
            return;
        }

        $link = null;
        try {
            if ($this->userModel->findByEmail($email) !== null) {
                Flight::render('client_espace/profil', [
                    'user' => $user,
                    'csrfToken' => $this->csrfToken(),
                    'error' => 'Cette adresse e-mail est déjà utilisée.',
                ]);
                return;
            }
            $token = $this->userModel->createEmailChangeToken((int) $user['id'], $email);
            $baseUrl = rtrim((string) Flight::get('app.url'), '/');
            if ($baseUrl === '') throw new \RuntimeException('URL de l’application manquante.');
            $link = $baseUrl . '/verify-email-change/' . rawurlencode($token);
            error_log($link);
            $message = "Confirmez votre nouvelle adresse e-mail dans les 24 heures :\n{$link}\n\nVotre adresse actuelle reste active tant que vous ne confirmez pas ce lien.";
            if (!@mail($email, 'Confirmation de votre nouvelle adresse e-mail', $message, "Content-Type: text/plain; charset=UTF-8\r\n")) {
                throw new \RuntimeException('Envoi du message impossible.');
            }
            $host = parse_url($baseUrl, PHP_URL_HOST);
            if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
                Flight::render('client_espace/profil', [
                    'user' => $user,
                    'csrfToken' => $this->csrfToken(),
                    'success' => 'Un lien de confirmation a été généré pour cette adresse.',
                    'debugVerificationLink' => $link,
                ]);
                return;
            }
            Flight::redirect('/profil?message=verification_email_envoyee');
        } catch (PDOException $e) {
            Flight::render('client_espace/profil', [
                'user' => $user,
                'csrfToken' => $this->csrfToken(),
                'error' => 'Cette adresse e-mail est déjà utilisée ou la demande n’a pas pu être enregistrée.',
            ]);
        } catch (\RuntimeException $e) {
            $host = parse_url((string) Flight::get('app.url'), PHP_URL_HOST);
            Flight::render('client_espace/profil', [
                'user' => $user,
                'csrfToken' => $this->csrfToken(),
                'error' => 'La demande a été enregistrée, mais le courriel n’a pas pu être envoyé.',
                'debugVerificationLink' => in_array($host, ['localhost', '127.0.0.1', '::1'], true) ? $link : null,
            ]);
        }
    }

    public function confirmEmailChange(string $token): void
    {
        if ($token === '') {
            Flight::render('auth/login', ['error' => 'Ce lien de changement d’adresse est invalide ou expiré.']);
            return;
        }
        try {
            $confirmed = $this->userModel->confirmEmailChange($token);
        } catch (PDOException $e) {
            $confirmed = false;
        }
        Flight::render('auth/login', [
            'success' => $confirmed ? 'Votre nouvelle adresse e-mail est confirmée. Vous pouvez vous connecter avec celle-ci.' : null,
            'error' => $confirmed ? null : 'Ce lien de changement d’adresse est invalide, expiré ou cette adresse est déjà utilisée.',
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function updatePassword(): void
    {
        $user = $this->requireClientUser();
        if ($user === null) {
            return;
        }

        $data = Flight::request()->data->getData();
        if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
            Flight::halt(403, 'Requete invalide. Veuillez reessayer.');
            return;
        }

        $oldPassword = (string) ($data['old_password'] ?? '');
        $newPassword = (string) ($data['new_password'] ?? '');
        $confirmPassword = (string) ($data['confirm_password'] ?? '');

        if ($oldPassword === '' || $newPassword === '' || $confirmPassword === '') {
            Flight::render('client_espace/profil', [
                'user' => $user,
                'csrfToken' => $this->csrfToken(),
                'error' => 'Tous les champs du mot de passe sont obligatoires.',
            ]);
            return;
        }

        $currentHash = $this->userModel->getPasswordHashById((int) $user['id']);
        if ($currentHash === null || !password_verify($oldPassword, $currentHash)) {
            Flight::render('client_espace/profil', [
                'user' => $user,
                'csrfToken' => $this->csrfToken(),
                'error' => 'Ancien mot de passe incorrect.',
            ]);
            return;
        }

        if (password_verify($newPassword, $currentHash)) {
            Flight::render('client_espace/profil', [
                'user' => $user,
                'csrfToken' => $this->csrfToken(),
                'error' => 'On ne peut pas utiliser le mot de passe ancien.',
            ]);
            return;
        }

        if ($newPassword !== $confirmPassword) {
            Flight::render('client_espace/profil', [
                'user' => $user,
                'csrfToken' => $this->csrfToken(),
                'error' => 'La confirmation du nouveau mot de passe est differente.',
            ]);
            return;
        }

        if (!PasswordPolicy::isValid($newPassword)) {
            Flight::render('client_espace/profil', [
                'user' => $user,
                'csrfToken' => $this->csrfToken(),
                'error' => PasswordPolicy::message(),
            ]);
            return;
        }

        $this->userModel->updatePasswordById((int) $user['id'], $newPassword);
        Flight::redirect('/profil?message=motdepasse_modifie');
    }

    private function requireClientUser(): ?array
    {
        $user = Authorization::currentUser();
        if ($user === null) {
            Flight::redirect('/login');
            return null;
        }

        if ((string) ($user['role'] ?? '') !== 'client') {
            Flight::halt(403, 'Acces reserve aux clients.');
            return null;
        }

        return $user;
    }

    private function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['csrf_token'];
    }

    private function isValidCsrfToken(string $token): bool
    {
        return !empty($_SESSION['csrf_token']) && hash_equals((string) $_SESSION['csrf_token'], $token);
    }

    public function updatePreferences(): void
{
    $user = Authorization::currentUser();
    if ($user === null) {
        Flight::redirect('/login');
        return;
    }

    $data = Flight::request()->data->getData();
    if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
        Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
        return;
    }

    $allowedLangs = ['fr', 'en'];
    $rawLang = (string) ($data['langue'] ?? 'fr');
    $langue = in_array($rawLang, $allowedLangs, true) ? $rawLang : 'fr';
    $notificationsEnabled = (string) ($data['notifications_enabled'] ?? '') === '1' ? 1 : 0;

    $pdo = Flight::db();
    $userId = (int) $user['id'];

    $sql = <<<SQL
        INSERT INTO UserPreference (id_user, langue, notifications_enabled, updated_at)
        VALUES (:id_user, :langue, :notifications_enabled, CURRENT_TIMESTAMP)
        ON CONFLICT(id_user) DO UPDATE SET
            langue = excluded.langue,
            notifications_enabled = excluded.notifications_enabled,
            updated_at = CURRENT_TIMESTAMP
    SQL;

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id_user' => $userId,
        ':langue' => $langue,
        ':notifications_enabled' => $notificationsEnabled,
    ]);

    $_SESSION['user_preferences'] = [
        'langue' => $langue,
        'notifications_enabled' => $notificationsEnabled,
    ];

    $_SESSION['flash_success'] = \app\utils\Translator::trans('pref.saved', $langue);
    Flight::redirect((string) ($user['role'] ?? '') === 'client' ? '/profil' : '/preferences');
}

public function updateLanguage(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $data = Flight::request()->data->getData();
    if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
        Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
        return;
    }

    $language = (string) ($data['langue'] ?? 'fr');
    if (!in_array($language, ['fr', 'en'], true)) {
        $language = 'fr';
    }
    $_SESSION['langue'] = $language;

    $user = Authorization::currentUser();
    if ($user !== null) {
        $stmt = Flight::db()->prepare(
            'INSERT INTO UserPreference (id_user, langue, updated_at)
             VALUES (:id_user, :langue, CURRENT_TIMESTAMP)
             ON CONFLICT(id_user) DO UPDATE SET langue = excluded.langue, updated_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([':id_user' => (int) $user['id'], ':langue' => $language]);
        $_SESSION['user_preferences']['langue'] = $language;
    }

    $returnTo = (string) ($data['return_to'] ?? '/chambres');
    $path = parse_url($returnTo, PHP_URL_PATH);
    $query = parse_url($returnTo, PHP_URL_QUERY);
    if (!is_string($path) || $path === '' || $path[0] !== '/' || str_starts_with($path, '//') || str_contains($path, '\\') || preg_match('/[\r\n]/', $returnTo)) {
        $path = '/chambres';
        $query = null;
    }
    Flight::redirect($path . (is_string($query) && $query !== '' ? '?' . $query : ''));
}
}
