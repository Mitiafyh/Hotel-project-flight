<?php

namespace app\controllers;

use app\models\ChambreModel;
use app\models\ReservationModel;
use app\models\AuditLogModel;
use app\utils\Authorization;
use Flight;
use PDOException;

class ChambreController
{
    private ChambreModel $modele;
    private ReservationModel $reservationModel;
    private AuditLogModel $auditLogModel;

    public function __construct()
    {
        $this->modele = new ChambreModel();
        $this->reservationModel = new ReservationModel();
        $this->auditLogModel = new AuditLogModel();
    }

    // Liste des chambres
    public function index(): void
    {
        $query = Flight::request()->query;
        $q = trim((string) ($query->q ?? '')); $category = (string) ($query->category ?? '');
        $availability = (string) ($query->availability ?? '');
        if (!in_array($availability, ['', 'available', 'en maintenance', 'non disponible'], true)) $availability = '';
        $sort = (string) ($query->sort ?? 'numero'); $dir = strtoupper((string) ($query->dir ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $perPage = (int) ($query->per_page ?? 10);
        if (!in_array($perPage, [10, 25, 50], true)) $perPage = 10;
        $result = $this->modele->searchPage($q, $category, $availability, $sort, $dir, $perPage, max(1, (int) ($query->page ?? 1)));
        $categories = $this->modele->findAllCategories();
        Flight::render('chambres/liste', [
            'chambres' => $this->reservationModel->addAvailabilityToRooms($result['rows']),
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'perPage' => $perPage,
            'q' => $q,
            'category' => $category,
            'availability' => $availability,
            'sort' => $sort,
            'dir' => $dir,
            'categories' => $categories,
            'isAdmin' => (string) (Authorization::currentUser()['role'] ?? '') === 'admin',
        ]);
    }

    // Détail d'une chambre (consultation publique)
    public function show(int $id): void
    {
        $chambre = $this->modele->findById($id);
        if ($chambre === null) {
            Flight::notFound();
            return;
        }

        Flight::render('chambres/detail', [
            'chambre' => $chambre,
            'availability' => $this->reservationModel->getRoomAvailability($id),
        ]);
    }
   
    // Formulaire de création
    public function create(): void
    {
        if (!$this->requireStaff()) { return; }
        $categories = $this->modele->findAllCategories();
        Flight::render('chambres/formulaire', [
            'chambre'    => null,
            'categories' => $categories,
        ]);
    }

    // Traitement du formulaire de création
    public function store(): void
    {
        if (!$this->requireStaff()) { return; }
        $data = Flight::request()->data->getData();

        $numero      = trim((string) ($data['numero'] ?? ''));
        $idCategorie = (int) ($data['id_categorie'] ?? 0);
        $capacite    = (int) ($data['capacite'] ?? 0);
        $cuisine     = isset($data['cuisine']) && (string) $data['cuisine'] === '1' ? 1 : 0;
        $description = trim((string) ($data['description'] ?? ''));
        $prix        = (float) ($data['prix'] ?? 0);

        if ($numero === '' || $idCategorie <= 0 || $capacite <= 0 || $prix <= 0) {
            $categories = $this->modele->findAllCategories();
            Flight::render('chambres/formulaire', [
                'chambre'    => null,
                'categories' => $categories,
                'error'      => 'Veuillez remplir correctement tous les champs obligatoires.',
            ]);
            return;
        }

        $photoPath = null;

        if (!empty($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if (($_FILES['photo']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                $categories = $this->modele->findAllCategories();
                Flight::render('chambres/formulaire', [
                    'chambre'    => null,
                    'categories' => $categories,
                    'error'      => 'Erreur lors du téléversement de la photo.',
                ]);
                return;
            }

            $tmpName = (string) $_FILES['photo']['tmp_name'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = $finfo ? finfo_file($finfo, $tmpName) : '';
            if ($finfo) {
                finfo_close($finfo);
            }

            $allowedMimes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
                'image/gif'  => 'gif',
            ];

            if (!isset($allowedMimes[$mimeType])) {
                $categories = $this->modele->findAllCategories();
                Flight::render('chambres/formulaire', [
                    'chambre'    => null,
                    'categories' => $categories,
                    'error'      => 'Format d’image non autorisé (JPG, PNG, WEBP ou GIF uniquement).',
                ]);
                return;
            }

            $uploadDir = __DIR__ . '/../../public/uploads/chambres';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }

            $fileName = uniqid('chambre_', true) . '.' . $allowedMimes[$mimeType];
            $destination = $uploadDir . '/' . $fileName;

            if (!move_uploaded_file($tmpName, $destination)) {
                $categories = $this->modele->findAllCategories();
                Flight::render('chambres/formulaire', [
                    'chambre'    => null,
                    'categories' => $categories,
                    'error'      => 'Impossible d’enregistrer la photo sur le serveur.',
                ]);
                return;
            }

            $photoPath = '/uploads/chambres/' . $fileName;
        }

        try {
            $this->modele->create([
                'numero'       => $numero,
                'id_categorie' => $idCategorie,
                'capacite'     => $capacite,
                'cuisine'      => $cuisine,
                'description'  => $description !== '' ? $description : null,
                'prix'         => $prix,
                'photo'        => $photoPath,
            ]);

            Flight::redirect('/chambres?message=cree');
        } catch (PDOException $e) {
            if ($photoPath !== null && file_exists(__DIR__ . '/../../public' . $photoPath)) {
                unlink(__DIR__ . '/../../public' . $photoPath);
            }

            $categories = $this->modele->findAllCategories();
            Flight::render('chambres/formulaire', [
                'chambre'    => null,
                'categories' => $categories,
                'error'      => 'Erreur lors de l’enregistrement en base (numéro déjà existant ou contrainte SQL).',
            ]);
        }
    }

    // Afficher le formulaire pré-rempli
    public function edit(int $id): void
    {
        if (!$this->requireStaff()) { return; }
        $chambre = $this->modele->findById($id);
        if ($chambre === null) {
            Flight::notFound();
            return;
        }

        $categories = $this->modele->findAllCategories();
        Flight::render('chambres/formulaire', [
            'chambre'    => $chambre,
            'categories' => $categories,
        ]);
    }

    // Enregistrer les modifications (POST /chambres/@id:[0-9]+/update)
    public function update(int $id): void
    {
        if (!$this->requireStaff()) { return; }
        $existing = $this->modele->findById($id);
        if ($existing === null) {
            Flight::notFound();
            return;
        }

        $data = Flight::request()->data->getData();

        $numero      = trim((string) ($data['numero'] ?? ''));
        $idCategorie = (int) ($data['id_categorie'] ?? 0);
        $capacite    = (int) ($data['capacite'] ?? 0);
        $cuisine     = isset($data['cuisine']) && (string) $data['cuisine'] === '1' ? 1 : 0;
        $description = trim((string) ($data['description'] ?? ''));
        $prix        = (float) ($data['prix'] ?? 0);

        if ($numero === '' || $idCategorie <= 0 || $capacite <= 0 || $prix <= 0) {
            $categories = $this->modele->findAllCategories();
            Flight::render('chambres/formulaire', [
                'chambre'    => array_merge($existing, $data),
                'categories' => $categories,
                'error'      => 'Veuillez remplir correctement tous les champs obligatoires.',
            ]);
            return;
        }

        // Garde l'ancienne photo par défaut si aucune nouvelle image n'est envoyée
        $photoPath = $existing['photo'] ?? null;

        if (!empty($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if (($_FILES['photo']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                $categories = $this->modele->findAllCategories();
                Flight::render('chambres/formulaire', [
                    'chambre'    => array_merge($existing, $data),
                    'categories' => $categories,
                    'error'      => 'Erreur lors du téléversement de la photo.',
                ]);
                return;
            }

            $tmpName = (string) $_FILES['photo']['tmp_name'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = $finfo ? finfo_file($finfo, $tmpName) : '';
            if ($finfo) {
                finfo_close($finfo);
            }

            $allowedMimes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
                'image/gif'  => 'gif',
            ];

            if (!isset($allowedMimes[$mimeType])) {
                $categories = $this->modele->findAllCategories();
                Flight::render('chambres/formulaire', [
                    'chambre'    => array_merge($existing, $data),
                    'categories' => $categories,
                    'error'      => 'Format d’image non autorisé (JPG, PNG, WEBP ou GIF uniquement).',
                ]);
                return;
            }

            $uploadDir = __DIR__ . '/../../public/uploads/chambres';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }

            $fileName = uniqid('chambre_', true) . '.' . $allowedMimes[$mimeType];
            $destination = $uploadDir . '/' . $fileName;

            if (!move_uploaded_file($tmpName, $destination)) {
                $categories = $this->modele->findAllCategories();
                Flight::render('chambres/formulaire', [
                    'chambre'    => array_merge($existing, $data),
                    'categories' => $categories,
                    'error'      => 'Impossible d’enregistrer la photo sur le serveur.',
                ]);
                return;
            }

            // Supprime l'ancienne photo après succès du nouvel upload
            if (!empty($existing['photo'])) {
                $oldFile = __DIR__ . '/../../public' . $existing['photo'];
                if (file_exists($oldFile)) {
                    unlink($oldFile);
                }
            }

            $photoPath = '/uploads/chambres/' . $fileName;
        }

        try {
            $this->modele->update($id, [
                'numero'       => $numero,
                'id_categorie' => $idCategorie,
                'capacite'     => $capacite,
                'cuisine'      => $cuisine,
                'description'  => $description !== '' ? $description : null,
                'prix'         => $prix,
                'photo'        => $photoPath,
            ]);

            Flight::redirect('/chambres?message=modifie');
        } catch (PDOException $e) {
            $categories = $this->modele->findAllCategories();
            Flight::render('chambres/formulaire', [
                'chambre'    => array_merge($existing, $data),
                'categories' => $categories,
                'error'      => 'Erreur lors de la mise à jour en base.',
            ]);
        }
    }
    // Supprimer une chambre (POST /chambres/@id:[0-9]+/delete)
    public function destroy(int $id): void
    {
        if (!$this->requireStaff()) { return; }
        $existing = $this->modele->findById($id);
        if ($existing === null) {
            Flight::notFound();
            return;
        }

        try {
            $deleted = $this->modele->delete($id);

            if ($deleted) {
                $actorId = (string) ($_SESSION['user']['id'] ?? 0);
                $this->auditLogModel->addAudit(
                    'suppression logique',
                    'chambres',
                    (string) $id,
                    $actorId,
                    'Chambre active: ' . (string) ($existing['numero'] ?? ''),
                    'Chambre supprimée logiquement'
                );
            }

            Flight::redirect('/chambres?' . ($deleted ? 'message=supprime' : 'error=suppression'));
        } catch (PDOException $e) {
            $chambres = $this->modele->findAll();
            Flight::render('chambres/liste', [
                'chambres' => $chambres,
                'error'    => 'Suppression impossible : cette chambre est liée à d’autres enregistrements (réservations ou statuts).',
            ]);
        }
    }

    // Suppression definitive d'une chambre (admin uniquement)
    public function forceDestroy(int $id): void
    {
        if (!$this->requireAdmin()) { return; }

        $existing = $this->modele->findByIdWithDeleted($id);
        if ($existing === null) {
            Flight::notFound();
            return;
        }

        try {
            $deleted = $this->modele->forceDelete($id);

            if ($deleted && !empty($existing['photo'])) {
                $photoFile = __DIR__ . '/../../public' . $existing['photo'];
                if (file_exists($photoFile)) {
                    unlink($photoFile);
                }
            }

            if ($deleted) {
                $actorId = (string) ($_SESSION['user']['id'] ?? 0);
                $this->auditLogModel->addAudit(
                    'suppression definitive',
                    'chambres',
                    (string) $id,
                    $actorId,
                    'Chambre: ' . (string) ($existing['numero'] ?? ''),
                    'Chambre supprimée définitivement'
                );
            }

            Flight::redirect('/chambres?' . ($deleted ? 'message=supprime_definitif' : 'error=force_suppression'));
        } catch (PDOException $e) {
            Flight::redirect('/chambres?error=force_suppression');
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
        if ($role !== 'admin' && $role !== 'receptioniste') {
            Flight::halt(403, 'Accès refusé.');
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
