<?php

namespace app\controllers;

use app\models\ChambreModel;
use app\models\ReservationModel;
use Flight;
use PDOException;

class ChambreController
{
    private ChambreModel $modele;
    private ReservationModel $reservationModel;

    public function __construct()
    {
        $this->modele = new ChambreModel();
        $this->reservationModel = new ReservationModel();
    }

    // Liste des chambres
  // Liste des chambres (accessible au staff et au client connecté)
    public function index(): void
    {
        if (!$this->requireAuthenticated()) { return; }
        $chambres = $this->reservationModel->addAvailabilityToRooms($this->modele->findAll());
        Flight::render('chambres/liste', ['chambres' => $chambres]);
    }

    // Détail d'une chambre (accessible au staff et au client connecté)
    public function show(int $id): void
    {
        if (!$this->requireAuthenticated()) { return; }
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

            Flight::redirect('/chambres');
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

            Flight::redirect('/chambres');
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

            if ($deleted && !empty($existing['photo'])) {
                $photoFile = __DIR__ . '/../../public' . $existing['photo'];
                if (file_exists($photoFile)) {
                    unlink($photoFile);
                }
            }

            Flight::redirect('/chambres');
        } catch (PDOException $e) {
            $chambres = $this->modele->findAll();
            Flight::render('chambres/liste', [
                'chambres' => $chambres,
                'error'    => 'Suppression impossible : cette chambre est liée à d’autres enregistrements (réservations ou statuts).',
            ]);
        }
    }
    private function requireStaff(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user'])) {
            Flight::redirect('/login');
            return false;
        }

        $role = (string) ($_SESSION['user']['role'] ?? '');
        if ($role !== 'admin' && $role !== 'receptioniste') {
            Flight::halt(403, 'Accès refusé.');
            return false;
        }

        return true;
    }
    private function requireAuthenticated(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user'])) {
            Flight::redirect('/login');
            return false;
        }

        return true;
    }
}