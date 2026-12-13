<?php

namespace app\controllers;

use app\models\AuditLogModel;
use app\models\UserModel;
use app\utils\PasswordPolicy;
use Flight;
use PDOException;
use PDO;

class AuthController
{
    private UserModel $userModel;
    private AuditLogModel $auditLogModel;

    public function __construct()
    {
        $this->startSecureSession();
        $this->userModel = new UserModel();
        $this->auditLogModel = new AuditLogModel();
    }

    public function showLogin(): void
    {
        $redirect = $this->validatedReservationRedirect((string) ($_GET['redirect'] ?? ''));
        if (!empty($_SESSION['user'])) {
            if ($redirect !== null && $this->userModel->hasRole($_SESSION['user'], 'client')) {
                Flight::redirect($redirect);
                return;
            }
            $this->redirectByRole($_SESSION['user']);
            return;
        }

        Flight::render('auth/login', [
            'csrfToken' => $this->csrfToken(),
            'redirect'  => $redirect ?? '',
        ]);
    }

    public function login(): void
    {
        $data = Flight::request()->data->getData();
        if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
            Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
            return;
        }
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $redirect = $this->validatedReservationRedirect((string) ($data['redirect'] ?? ''));
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

        if ($email === '' || $password === '') {
            Flight::render('auth/login', [
                'error' => 'Veuillez saisir votre email et votre mot de passe.',
                'email' => $email,
                'csrfToken' => $this->csrfToken(),
                'redirect' => $redirect ?? '',
            ]);
            return;
        }

        if ($this->userModel->isLoginRateLimited($email, $ip)) {
            Flight::render('auth/login', ['error' => 'Trop de tentatives. Réessayez dans 15 minutes.', 'email' => $email, 'csrfToken' => $this->csrfToken(), 'redirect' => $redirect ?? '']);
            return;
        }

        $user = $this->userModel->authenticate($email, $password);

        if ($user === null) {
            $this->userModel->recordFailedLogin($email, $ip);
            $this->auditLogModel->addAudit('connexion echoue', 'users', 'N/A', 'N/A', " email: $email from IP: $ip", "Connection failed");

            Flight::render('auth/login', [
                'error' => 'Email ou mot de passe incorrect.',
                'email' => $email,
                'csrfToken' => $this->csrfToken(),
                'redirect' => $redirect ?? '',
            ]);
            return;
        }

        $this->userModel->clearFailedLogins($email, $ip);
        session_regenerate_id(true);
        $_SESSION['user'] = $user;

       $pdo = Flight::db();
        $stmt = $pdo->prepare(
            'SELECT langue, notifications_enabled FROM UserPreference WHERE id_user = :id_user LIMIT 1'
        );
        $stmt->execute([':id_user' => (int) $user['id']]);
        $pref = $stmt->fetch(PDO::FETCH_ASSOC);

        $rawLang = is_array($pref) ? ($pref['langue'] ?? 'fr') : 'fr';
        $rawNotif = is_array($pref) ? ($pref['notifications_enabled'] ?? 1) : 1;

        $_SESSION['user_preferences'] = [
            'langue' => in_array((string) $rawLang, ['fr', 'en'], true) ? (string) $rawLang : 'fr',
            'notifications_enabled' => (int) $rawNotif,
        ];

        if ($redirect !== null && $this->userModel->hasRole($user, 'client')) {
            $this->auditLogModel->addAudit('connexion reussie', 'users', (string) $user['id'], (string) $user['id'], " email: $email from IP: $ip", "Connection successful");
            Flight::redirect($redirect);
            return;
        }
        $this->auditLogModel->addAudit('connexion reussie', 'users', (string) $user['id'], (string) $user['id'], " email: $email from IP: $ip", "Connection successful");
        $this->redirectByRole($user);
    }

    public function showRegister(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->redirectByRole($_SESSION['user']);
            return;
        }

        Flight::render('auth/register', ['csrfToken' => $this->csrfToken()]);
    }

    public function register(): void
    {
        $data = Flight::request()->data->getData();
        if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
            Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
            return;
        }
        $nom = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $telephone = trim((string) ($data['telephone'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($nom === '' || $prenom === '' || $telephone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !PasswordPolicy::isValid($password)) {
            Flight::render('auth/register', [
                'error'     => 'Tous les champs sont obligatoires. ' . PasswordPolicy::message(),
                'nom'       => $nom,
                'prenom'    => $prenom,
                'email'     => $email,
                'telephone' => $telephone,
                'csrfToken' => $this->csrfToken(),
            ]);
            return;
        }

        $clientRole = $this->userModel->findRoleByName('client');
        if ($clientRole === null) {
            Flight::render('auth/register', [
                'error'     => 'Le rôle client est introuvable en base.',
                'nom'       => $nom,
                'prenom'    => $prenom,
                'email'     => $email,
                'telephone' => $telephone,
                'csrfToken' => $this->csrfToken(),
            ]);
            return;
        }

        try {
            $userId = $this->userModel->create([
                'nom'       => $nom,
                'prenom'    => $prenom,
                'email'     => $email,
                'password'  => $password,
                'id_role'   => (int) $clientRole['id'],
                'role'      => 'client',
                'telephone' => $telephone,
                'csrfToken' => $this->csrfToken(),
            ]);

            $token = $this->userModel->createEmailVerificationToken($userId);
            $this->sendVerificationEmail($email, $token);

            Flight::redirect('/login?message=inscription');
        } catch (PDOException $e) {
            Flight::render('auth/register', [
                'error'     => 'Impossible de créer le compte (cet email est peut-être déjà utilisé).',
                'nom'       => $nom,
                'prenom'    => $prenom,
                'email'     => $email,
                'telephone' => $telephone,
                'csrfToken' => $this->csrfToken(),
            ]);
        }
    }

    public function logout(): void
    {
        $data = Flight::request()->data->getData();
        if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
            Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
            return;
        }
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }

        session_destroy();
        Flight::redirect('/login');
    }

    public function showForgotPassword(): void
    {
        Flight::render('auth/forgot_password', ['csrfToken' => $this->csrfToken()]);
    }

    public function forgotPassword(): void
    {
        $data = Flight::request()->data->getData();
        if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
            Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
            return;
        }

        $email = trim((string) ($data['email'] ?? ''));
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flight::render('auth/forgot_password', [
                'success' => 'Si cette adresse correspond à un compte, un lien de réinitialisation valable 30 minutes a été envoyé.',
                'csrfToken' => $this->csrfToken(),
            ]);
            return;
        }

        if ($this->userModel->isPasswordResetRateLimited($email, $ip)) {
            Flight::render('auth/forgot_password', [
                'success' => 'Si cette adresse correspond à un compte, un lien de réinitialisation valable 30 minutes a été envoyé.',
                'csrfToken' => $this->csrfToken(),
            ]);
            return;
        }

        $this->userModel->recordPasswordResetRequest($email, $ip);
        $user = $this->userModel->findByEmail($email);

        if ($user !== null) {
            $this->sendResetEmail((string) $user['email'], $this->userModel->createPasswordResetToken((int) $user['id']));
        }

        Flight::render('auth/forgot_password', [
            'success' => 'Si cette adresse correspond à un compte, un lien de réinitialisation valable 30 minutes a été envoyé.',
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function showResetPassword(string $token): void
    {
        Flight::render('auth/reset_password', ['token' => $token, 'csrfToken' => $this->csrfToken()]);
    }

    public function resetPassword(string $token): void
    {
        $data = Flight::request()->data->getData();
        if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
            Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
            return;
        }
        $password = (string) ($data['password'] ?? '');
        $confirmation = (string) ($data['password_confirmation'] ?? '');
        if ($password !== $confirmation || !PasswordPolicy::isValid($password)) {
            $error = $password !== $confirmation ? 'Les mots de passe ne correspondent pas.' : PasswordPolicy::message();
            Flight::render('auth/reset_password', ['token' => $token, 'csrfToken' => $this->csrfToken(), 'error' => $error]);
            return;
        }
        if (!$this->userModel->resetPassword($token, $password)) {
            Flight::render('auth/reset_password', ['token' => $token, 'csrfToken' => $this->csrfToken(), 'error' => 'Ce lien est invalide, expiré ou a déjà été utilisé.']);
            return;
        }
        Flight::render('auth/login', ['success' => 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.', 'csrfToken' => $this->csrfToken()]);
    }

    public function verifyEmail(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        if ($token === '' || !$this->userModel->verifyEmailToken($token)) {
            Flight::render('auth/login', [
                'error'     => 'Ce lien de vérification est invalide ou a expiré.',
                'csrfToken' => $this->csrfToken(),
            ]);
            return;
        }

        Flight::render('auth/login', [
            'success'   => 'Votre adresse e-mail est vérifiée. Vous pouvez maintenant vous connecter.',
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    private function startSecureSession(): void
    {
        if (session_status() !== PHP_SESSION_NONE) return;
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }

    private function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return (string) $_SESSION['csrf_token'];
    }

    private function isValidCsrfToken(string $token): bool
    {
        return !empty($_SESSION['csrf_token']) && hash_equals((string) $_SESSION['csrf_token'], $token);
    }

    private function sendResetEmail(string $email, string $token): void
    {
        $baseUrl = rtrim((string) Flight::get('app.url'), '/');
        if ($baseUrl === '') return;
        $link = $baseUrl . '/reset-password/' . rawurlencode($token);
        // $message = "Vous avez demandé la réinitialisation de votre mot de passe.\n\nUtilisez ce lien dans les 30 minutes : {$link}\n\nSi vous n’êtes pas à l’origine de cette demande, ignorez cet e-mail.";
        error_log('Password reset link: ' . $link);
        // @mail($email, 'Réinitialisation de votre mot de passe', $message, "Content-Type: text/plain; charset=UTF-8\r\n");
    }
    private function sendVerificationEmail(string $email, string $token): void
    {
        $baseUrl = rtrim((string) Flight::get('app.url'), '/');
        if ($baseUrl === '') {
            return;
        }
        $link = $baseUrl . '/verify-email?token=' . rawurlencode($token);
        $message = "Bienvenue !\n\nConfirmez votre adresse e-mail en cliquant sur ce lien (valable 24h) :\n{$link}";
        @mail($email, 'Vérification de votre adresse e-mail', $message, "Content-Type: text/plain; charset=UTF-8\r\n");
        error_log($link);
    }

    private function redirectByRole(array $user): void
    {
        if ($this->userModel->hasRole($user, 'admin')) {
            Flight::redirect('/users');
            return;
        }

        if ($this->userModel->hasRole($user, 'receptioniste')) {
            Flight::redirect('/chambres');
            return;
        }

        Flight::redirect('/chambres');
    }

    private function validatedReservationRedirect(string $redirect): ?string
    {
        return preg_match('#^/reserver/[0-9]+$#D', $redirect) === 1 ? $redirect : null;
    }

    public function resendVerification(): void
    {
        $data = Flight::request()->data->getData();
        if (!$this->isValidCsrfToken((string) ($data['csrf_token'] ?? ''))) {
            Flight::halt(403, 'Requête invalide. Veuillez réessayer.');
            return;
        }

        $email = trim((string) ($data['email'] ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $user = $this->userModel->findByEmail($email);
            if ($user !== null && !$this->userModel->isEmailVerified($user)) {
                $token = $this->userModel->createEmailVerificationToken((int) $user['id']);
                $this->sendVerificationEmail((string) $user['email'], $token);
            }
        }

        Flight::render('auth/login', [
            'success'   => 'Si ce compte existe et n’est pas encore vérifié, un nouveau lien de vérification a été envoyé.',
            'email'     => $email,
            'csrfToken' => $this->csrfToken(),
        ]);
    }
}
