<?php

namespace app\controllers;

use app\models\UserModel;
use Flight;
use PDOException;

class AuthController
{
    private UserModel $userModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->userModel = new UserModel();
    }

    public function showLogin(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->redirectByRole($_SESSION['user']);
            return;
        }

        Flight::render('auth/login');
    }

    public function login(): void
    {
        $data = Flight::request()->data->getData();
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($email === '' || $password === '') {
            Flight::render('auth/login', [
                'error' => 'Veuillez saisir votre email et votre mot de passe.',
                'email' => $email,
            ]);
            return;
        }

        $user = $this->userModel->authenticate($email, $password);

        if ($user === null) {
            Flight::render('auth/login', [
                'error' => 'Email ou mot de passe incorrect.',
                'email' => $email,
            ]);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = $user;

        $this->redirectByRole($user);
    }

    public function showRegister(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->redirectByRole($_SESSION['user']);
            return;
        }

        Flight::render('auth/register');
    }

    public function register(): void
    {
        $data = Flight::request()->data->getData();
        $nom = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $telephone = trim((string) ($data['telephone'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($nom === '' || $prenom === '' || $email === '' || $telephone === '' || strlen($password) < 4) {
            Flight::render('auth/register', [
                'error'     => 'Tous les champs sont obligatoires (mot de passe : 4 caractères min.).',
                'nom'       => $nom,
                'prenom'    => $prenom,
                'email'     => $email,
                'telephone' => $telephone,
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
            ]);
            return;
        }

        try {
            $this->userModel->create([
                'nom'       => $nom,
                'prenom'    => $prenom,
                'email'     => $email,
                'password'  => $password,
                'id_role'   => (int) $clientRole['id'],
                'role'      => 'client',
                'telephone' => $telephone,
            ]);

            Flight::redirect('/login');
        } catch (PDOException $e) {
            Flight::render('auth/register', [
                'error'     => 'Impossible de créer le compte (cet email est peut-être déjà utilisé).',
                'nom'       => $nom,
                'prenom'    => $prenom,
                'email'     => $email,
                'telephone' => $telephone,
            ]);
        }
    }

    public function logout(): void
    {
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
}
