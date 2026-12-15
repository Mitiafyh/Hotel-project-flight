<?php

namespace app\api\v1;

use app\models\ReservationModel;
use app\api\Reponse;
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
}
