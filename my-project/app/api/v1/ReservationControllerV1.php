<?php

namespace app\api\v1;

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
        Flight::json($liste);
    }
}