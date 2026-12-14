<?php

namespace app\controllers;

use app\models\ClientModel;
use app\models\AuditLogModel;
use app\utils\Authorization;
use app\utils\PasswordPolicy;
use Flight;
use PDOException;

class ClientController
{
    private ClientModel $modele;
    private AuditLogModel $auditLogModel;

    public function __construct()
    {
        $this->modele = new ClientModel();
        $this->auditLogModel = new AuditLogModel();
    }

    public function index(): void
    {
        if (!$this->requireStaff()) {
            return;
        }

        $query = Flight::request()->query;
        $search = trim((string) ($query->q ?? ''));
        $sort = (string) ($query->sort ?? 'id');
        $direction = strtoupper((string) ($query->dir ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $perPage = (int) ($query->per_page ?? 10);
        if (!in_array($perPage, [10, 25, 50], true)) $perPage = 10;
        $result = $this->modele->searchPage($search, $sort, $direction, $perPage, max(1, (int) ($query->page ?? 1)));
        Flight::render('clients/liste', [
            'clients' => $result['rows'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'perPage' => $perPage,
            'q' => $search,
            'sort' => $sort,
            'dir' => $direction,
            'isAdmin' => (string) (Authorization::currentUser()['role'] ?? '') === 'admin',
        ]);
    }

    public function create(): void
    {
        if (!$this->requireStaff()) {
            return;
        }

        Flight::render('clients/formulaire', ['client' => null]);
    }

    public function store(): void
    {
        if (!$this->requireStaff()) {
            return;
        }

        $data = Flight::request()->data->getData();
        $nom = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $telephone = trim((string) ($data['telephone'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $telephone === '' || !PasswordPolicy::isValid($password)) {
            Flight::render('clients/formulaire', [
                'client' => $data,
                'error'  => 'Tous les champs sont obligatoires. ' . PasswordPolicy::message(),
            ]);
            return;
        }

        try {
            $this->modele->create([
                'nom'       => $nom,
                'prenom'    => $prenom,
                'email'     => $email,
                'telephone' => $telephone,
                'password'  => $password,
            ]);
            Flight::redirect('/clients?message=cree');
        } catch (PDOException $e) {
            Flight::render('clients/formulaire', [
                'client' => $data,
                'error'  => 'Impossible de créer le client (cet email est peut-être déjà utilisé).',
            ]);
        }
    }

    public function edit(int $id): void
    {
        if (!$this->requireStaff()) {
            return;
        }

        $client = $this->modele->findById($id);
        if ($client === null) {
            Flight::notFound();
            return;
        }

        Flight::render('clients/formulaire', ['client' => $client]);
    }

    public function update(int $id): void
    {
        if (!$this->requireStaff()) {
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
        $telephone = trim((string) ($data['telephone'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $telephone === '') {
            Flight::render('clients/formulaire', [
                'client' => array_merge($existing, $data),
                'error'  => 'Le nom, le prénom, l’email et le téléphone sont obligatoires.',
            ]);
            return;
        }

        if ($password !== '' && !PasswordPolicy::isValid($password)) {
            Flight::render('clients/formulaire', [
                'client' => array_merge($existing, $data),
                'error'  => PasswordPolicy::message(),
            ]);
            return;
        }

        try {
            $this->modele->update($id, [
                'nom'       => $nom,
                'prenom'    => $prenom,
                'email'     => $email,
                'telephone' => $telephone,
                'password'  => $password,
            ]);
            Flight::redirect('/clients?message=modifie');
        } catch (PDOException $e) {
            Flight::render('clients/formulaire', [
                'client' => array_merge($existing, $data),
                'error'  => 'Erreur lors de la mise à jour (email déjà utilisé ?).',
            ]);
        }
    }

    public function destroy(int $id): void
    {
        if (!$this->requireStaff()) {
            return;
        }

        $existing = $this->modele->findById($id);
        if ($existing === null) {
            Flight::redirect('/clients?error=suppression');
            return;
        }

        try {
            $deleted = $this->modele->delete($id);
            if ($deleted) {
                $actorId = (string) ($_SESSION['user']['id'] ?? 0);
                $this->auditLogModel->addAudit(
                    'suppression logique',
                    'clients',
                    (string) $id,
                    $actorId,
                    'Client actif',
                    'Client supprimé logiquement: ' . (string) ($existing['email'] ?? '')
                );
            }
            Flight::redirect('/clients?' . ($deleted ? 'message=supprime' : 'error=suppression'));
        } catch (PDOException $e) {
            Flight::redirect('/clients?error=suppression');
        }
    }

    public function forceDestroy(int $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $existing = $this->modele->findByIdWithDeleted($id);
        if ($existing === null) {
            Flight::redirect('/clients?error=force_suppression');
            return;
        }

        try {
            $deleted = $this->modele->forceDelete($id);
            if ($deleted) {
                $actorId = (string) ($_SESSION['user']['id'] ?? 0);
                $this->auditLogModel->addAudit(
                    'suppression definitive',
                    'clients',
                    (string) $id,
                    $actorId,
                    'Client: ' . (string) ($existing['email'] ?? ''),
                    'Client et utilisateur supprimés définitivement'
                );
            }
            Flight::redirect('/clients?' . ($deleted ? 'message=supprime_definitif' : 'error=force_suppression'));
        } catch (PDOException $e) {
            Flight::redirect('/clients?error=force_suppression');
        }
    }

    private function requireStaff(): bool
    {
        $user = Authorization::currentUser();
        if ($user === null) {
            Flight::redirect('/login');
            return false;
        }

        $role = (string) ($user['role'] ?? '');
        if ($role !== 'receptioniste' && $role !== 'admin') {
            Flight::halt(403, 'Accès réservé à la réception.');
            return false;
        }

        return true;
    }

    private function requireAdmin(): bool
    {
        $user = Authorization::currentUser();
        if ($user === null) {
            Flight::redirect('/login');
            return false;
        }

        if ((string) ($user['role'] ?? '') !== 'admin') {
            Flight::halt(403, 'Suppression definitive reservee a l\'administrateur.');
            return false;
        }

        return true;
    }
}
