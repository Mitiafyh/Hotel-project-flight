<?php

namespace app\api\v2;

use app\api\v2\ReservationPresenterV2;
use app\models\ReservationModel;
use Flight;

class ReservationControllerV2
{
    public static function lister(): void
    {
        $query    = Flight::request()->query;
        $statut   = isset($query['statut']) && (string) $query['statut'] !== ''
            ? (string) $query['statut']
            : null;
        $page     = max(1, (int) ($query['page'] ?? 1));
        $limite   = min(100, max(1, (int) ($query['limite'] ?? 10)));
        $decalage = ($page - 1) * $limite;

        $lignes = ReservationModel::findAll($statut, $limite, $decalage);
        $total  = ReservationModel::compter($statut);
        $data   = array_map([ReservationPresenterV2::class, 'presenter'], $lignes);

        Flight::json([
            'data' => $data,
            'meta' => [
                'page'   => $page,
                'limite' => $limite,
                'total'  => $total,
            ],
        ], 200);
    }

    public static function lire(int $id): void
    {
        $liste = ReservationModel::findByClientId($id);
        if ($liste == null || $liste === []) {
            self::erreur('NOT_FOUND', 'Cet identifiant n existe pas', 404);
            return;
        }

        $sortie = array_map([ReservationPresenterV2::class, 'presenter'], $liste);
        Flight::json(['data' => $sortie], 200);
    }

    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            self::erreur('INVALID_JSON', 'Corps JSON invalide', 400);
            return;
        }

        $erreurs = ReservationModel::valider($data);
        if (!empty($erreurs)) {
            self::erreur('VALIDATION', 'Données invalides', 400, $erreurs);
            return;
        }

        $resp = ReservationModel::create($data);
        Flight::response()->header('Location', "/api/v2/commandes/$resp");
        Flight::json(['data' => ['id' => $resp]], 201);
    }

    public static function modifier(int $id): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            self::erreur('INVALID_JSON', 'Corps JSON invalide', 400);
            return;
        }

        $erreurs = ReservationModel::valider($data);
        if (!empty($erreurs)) {
            self::erreur('VALIDATION', 'Données invalides', 400, $erreurs);
            return;
        }

        ReservationModel::editReservation($id, $data);
        Flight::json(['data' => ['id' => $id, 'modifie' => true]], 200);
    }

    public static function supprimer(int $id): void
    {
        $actorUserId = null;
        ReservationModel::cancel($id, 6, $actorUserId);
        Flight::response()->status(204)->send();
    }

    private static function erreur(string $code, string $message, int $statutHttp, array $champs = []): void
    {
        Flight::json([
            'erreur' => [
                'code'    => $code,
                'message' => $message,
                'champs'  => empty($champs) ? (object) [] : $champs,
            ],
        ], $statutHttp);
    }
}