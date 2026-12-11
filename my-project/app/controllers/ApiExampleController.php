<?php

namespace app\controllers;

use app\models\UserModel;
use app\models\AuditLogModel;
use app\utils\Authorization;
use app\utils\PasswordPolicy;
use flight\Engine;
use Flight;
use PDOException;

class ApiExampleController {

	protected Engine $app;
	private UserModel $userModel;
	private AuditLogModel $auditLogModel;

	public function __construct($app) {
		$this->app = $app;
		$this->userModel = new UserModel();
		$this->auditLogModel = new AuditLogModel();
	}

	public function getUsers() {
		if (!$this->requireAdmin()) {
			return;
		}

		$this->app->json($this->userModel->findAll(), 200, true, 'utf-8', JSON_PRETTY_PRINT);
	}

	public function getUser($id) {
		if (!$this->requireAdmin()) {
			return;
		}

		$user = $this->userModel->findById((int) $id);
		if ($user === null) {
			$this->app->json([ 'error' => 'Utilisateur introuvable.' ], 404);
			return;
		}
		$this->app->json($user, 200, true, 'utf-8', JSON_PRETTY_PRINT);
	}

	public function updateUser($id) {
		if (!$this->requireAdmin()) {
			return;
		}

		if (!$this->hasValidCsrfToken()) {
			$this->app->json([ 'error' => 'Jeton CSRF invalide.' ], 403);
			return;
		}

		$userId = (int) $id;
		$existing = $this->userModel->findById($userId);
		if ($existing === null) {
			$this->app->json([ 'error' => 'Utilisateur introuvable.' ], 404);
			return;
		}

		$data = Flight::request()->data->getData();
		$nom = trim((string) ($data['nom'] ?? $existing['nom']));
		$prenom = trim((string) ($data['prenom'] ?? $existing['prenom']));
		$email = trim((string) ($data['email'] ?? $existing['email']));
		$telephone = trim((string) ($data['telephone'] ?? $existing['telephone'] ?? ''));
		$password = (string) ($data['password'] ?? '');
		$idRole = (int) ($data['id_role'] ?? $existing['id_role']);
		$roleName = null;

		foreach ($this->userModel->findAllRoles() as $role) {
			if ((int) $role['id'] === $idRole) {
				$roleName = (string) $role['role'];
				break;
			}
		}

		if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $roleName === null) {
			$this->app->json([ 'error' => 'Les champs nom, prénom, email ou rôle sont invalides.' ], 422);
			return;
		}

		if ($roleName === 'client' && $telephone === '') {
			$this->app->json([ 'error' => 'Le téléphone est obligatoire pour un client.' ], 422);
			return;
		}

		if ($password !== '' && !PasswordPolicy::isValid($password)) {
			$this->app->json([ 'error' => PasswordPolicy::message() ], 422);
			return;
		}

		try {
			$updated = $this->userModel->update($userId, [
				'nom' => $nom,
				'prenom' => $prenom,
				'email' => $email,
				'password' => $password,
				'id_role' => $idRole,
				'role' => $roleName,
				'telephone' => $telephone,
			]);

			if ($updated) {
				$oldRole = (string) ($existing['role'] ?? '');
				if ($oldRole !== $roleName) {
					$actorId = (string) ($_SESSION['user']['id'] ?? 0);
					$this->auditLogModel->addAudit(
						'changement de role',
						'users',
						(string) $userId,
						$actorId,
						'Rôle: ' . $oldRole,
						'Rôle: ' . $roleName
					);
				}
			}
		} catch (PDOException $exception) {
			$this->app->json([ 'error' => 'Impossible de mettre à jour cet utilisateur.' ], 409);
			return;
		}

		$this->app->json($this->userModel->findById($userId), 200, true, 'utf-8', JSON_PRETTY_PRINT);
	}

	private function requireAdmin(): bool {
		$user = Authorization::currentUser();
		if ($user === null) {
			$this->app->json([ 'error' => 'Authentification requise.' ], 401);
			return false;
		}

		if ((string) ($user['role'] ?? '') !== 'admin') {
			$this->app->json([ 'error' => 'Accès réservé à l’administrateur.' ], 403);
			return false;
		}

		return true;
	}

	private function hasValidCsrfToken(): bool {
		$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
		$requestToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

		return $sessionToken !== '' && $requestToken !== '' && hash_equals($sessionToken, $requestToken);
	}
}