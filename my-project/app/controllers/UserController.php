<?php

namespace app\controllers;

use app\models\UserModel;
use app\utils\Authorization;
use app\utils\PasswordPolicy;
use Flight;
use PDOException;

class UserController
{
    private UserModel $modele;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->modele = new UserModel();
    }

    private function requireAdmin(): bool
    {
        $user = Authorization::currentUser();
        if ($user === null) {
            Flight::redirect('/login');
            return false;
        }

        if ((string) ($user['role'] ?? '') !== 'admin') {
            Flight::halt(403, 'Accès réservé à l’administrateur.');
            return false;
        }

        return true;
    }

    public function index(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $users = $this->modele->findAll();
        Flight::render('users/liste', ['users' => $users]);
    }

    public function create(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $roles = $this->modele->findAllRoles();
        Flight::render('users/formulaire', [
            'user'  => null,
            'roles' => $roles,
        ]);
    }

    public function store(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $data = Flight::request()->data->getData();
        $nom = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $idRole = (int) ($data['id_role'] ?? 0);
        $telephone = trim((string) ($data['telephone'] ?? ''));

        $roles = $this->modele->findAllRoles();
        $roleName = '';
        foreach ($roles as $r) {
            if ((int) $r['id'] === $idRole) {
                $roleName = (string) $r['role'];
                break;
            }
        }

        if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !PasswordPolicy::isValid($password) || $idRole <= 0) {
            Flight::render('users/formulaire', [
                'user'  => null,
                'roles' => $roles,
                'error' => 'Nom, prénom, email et rôle sont obligatoires. ' . PasswordPolicy::message(),
            ]);
            return;
        }

        if ($roleName === 'client' && $telephone === '') {
            Flight::render('users/formulaire', [
                'user'  => null,
                'roles' => $roles,
                'error' => 'Le téléphone est obligatoire pour le rôle client.',
            ]);
            return;
        }

        try {
            $this->modele->create([
                'nom'       => $nom,
                'prenom'    => $prenom,
                'email'     => $email,
                'password'  => $password,
                'id_role'   => $idRole,
                'role'      => $roleName,
                'telephone' => $telephone,
            ]);
            Flight::redirect('/users?message=cree');
        } catch (PDOException $e) {
            Flight::render('users/formulaire', [
                'user'  => null,
                'roles' => $roles,
                'error' => 'Impossible de créer cet utilisateur (email déjà utilisé ?).',
            ]);
        }
    }

    public function edit(int $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $user = $this->modele->findById($id);
        if ($user === null) {
            Flight::notFound();
            return;
        }

        $roles = $this->modele->findAllRoles();
        Flight::render('users/formulaire', [
            'user'  => $user,
            'roles' => $roles,
        ]);
    }

    public function update(int $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $existing = $this->modele->findById($id);
        if ($existing === null) {
            Flight::notFound();
            return;
        }

        $data = Flight::request()->data->getData();
        $nom = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $idRole = (int) ($data['id_role'] ?? 0);
        $telephone = trim((string) ($data['telephone'] ?? ''));

        $roles = $this->modele->findAllRoles();
        $roleName = '';
        foreach ($roles as $r) {
            if ((int) $r['id'] === $idRole) {
                $roleName = (string) $r['role'];
                break;
            }
        }

        if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $idRole <= 0) {
            Flight::render('users/formulaire', [
                'user'  => array_merge($existing, $data),
                'roles' => $roles,
                'error' => 'Le nom, le prénom, l’email et le rôle sont obligatoires.',
            ]);
            return;
        }

        if ($password !== '' && !PasswordPolicy::isValid($password)) {
            Flight::render('users/formulaire', [
                'user'  => array_merge($existing, $data),
                'roles' => $roles,
                'error' => PasswordPolicy::message(),
            ]);
            return;
        }

        try {
            $this->modele->update($id, [
                'nom'       => $nom,
                'prenom'    => $prenom,
                'email'     => $email,
                'password'  => $password,
                'id_role'   => $idRole,
                'role'      => $roleName,
                'telephone' => $telephone,
            ]);
            Flight::redirect('/users?message=modifie');
        } catch (PDOException $e) {
            Flight::render('users/formulaire', [
                'user'  => array_merge($existing, $data),
                'roles' => $roles,
                'error' => 'Erreur lors de la mise à jour (email déjà utilisé ?).',
            ]);
        }
    }

    public function destroy(int $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        if ((int) ($_SESSION['user']['id'] ?? 0) === $id) {
            $users = $this->modele->findAll();
            Flight::render('users/liste', [
                'users' => $users,
                'error' => 'Vous ne pouvez pas supprimer votre propre compte connecté.',
            ]);
            return;
        }

        try {
            $this->modele->delete($id);
            Flight::redirect('/users?message=supprime');
        } catch (PDOException $e) {
            $users = $this->modele->findAll();
            Flight::render('users/liste', [
                'users' => $users,
                'error' => 'Suppression impossible : cet utilisateur est lié à un profil client ou à des réservations.',
            ]);
        }
    }
}
