<?php

namespace app\api\v1;

use app\api\Reponse;
use app\models\ReservationModel;
use Flight;

class ReservationControllerV1
{
    public static function lister(): void
    {
        $liste = ReservationModel::findAll();
        Flight::json($liste);
    }

    public static function lire(int $id): void
    {
        // TODO : trouver la commande, répondre 200 avec l'objet
        //        ou 404 si elle n'existe pas (voir partie 3)
        $liste = ReservationModel::findByClientId($id);
        if ($liste == null || $liste === []) {
            $message = 'Cette identifiant n existe pas';
            Reponse::erreur($message, 404);
            return;
        }
        Reponse::ok($liste, 200);
    }

    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }
        $erreurs = ReservationModel::valider($data);
        if (!empty($erreurs)) {
            Flight::json($erreurs, 422);
            return;
        }
        $resp = ReservationModel::create($data);
        Flight::response()->header('Location', "/api/v1/commandes/$resp");
    }

    public static function  modifier(int $id): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }
        $erreurs = ReservationModel::valider($data);
        if (!empty($erreurs)) {
            Flight::json($erreurs, 422);
            return;
        }
        ReservationModel::editReservation($id, $data);
    }
    public static function supprimer(int $id): void
    {
        $actorUserId = null;
        ReservationModel::cancel($id,6,$actorUserId);
    }
}