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

        Flight::render('client_espace/profil', [
            'user' => $user,
            'csrfToken' => $this->csrfToken(),
        ]);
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
        $email = trim((string) ($data['email'] ?? ''));

        if ($nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flight::render('client_espace/profil', [
                'user' => array_merge($user, ['nom' => $nom, 'email' => $email]),
                'csrfToken' => $this->csrfToken(),
                'error' => 'Le nom et un email valide sont obligatoires.',
            ]);
            return;
        }

        try {
            $this->userModel->updateProfileIdentity((int) $user['id'], $nom, $email);
            Flight::redirect('/profil?message=profil_modifie');
        } catch (PDOException $e) {
            Flight::render('client_espace/profil', [
                'user' => array_merge($user, ['nom' => $nom, 'email' => $email]),
                'csrfToken' => $this->csrfToken(),
                'error' => 'Impossible de modifier le profil (email deja utilise ?).',
            ]);
        }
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
}
