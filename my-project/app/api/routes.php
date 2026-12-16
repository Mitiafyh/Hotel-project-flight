<?php

use app\api\v1\ReservationControllerV1;
use app\api\v2\ReservationControllerV2;
use app\api\Reponse;
use app\api\DeprecationMiddleware;

Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',      [ReservationControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id',  [ReservationControllerV1::class, 'lire']);
    Flight::route('POST /commandes',  [ReservationControllerV1::class, 'creer']);
    Flight::route('PUT /commandes/@id',  [ReservationControllerV1::class, 'modifier']);
    Flight::route('DELETE /commandes/@id',  [ReservationControllerV1::class, 'supprimer']);
},[new DeprecationMiddleware()]);

Flight::map('notFound', function () {
    if (str_starts_with(Flight::request()->url, '/api')) {
        Reponse::erreur('Route introuvable', 404);
    } else {
        // page 404 HTML existante
    }
});
Flight::group('/api/v2', function () {
    Flight::route('GET /commandes',      [ReservationControllerV2::class, 'lister']);
    Flight::route('GET /commandes/@id',  [ReservationControllerV2::class, 'lire']);
    Flight::route('POST /commandes',  [ReservationControllerV2::class, 'creer']);
    Flight::route('PUT /commandes/@id',  [ReservationControllerV2::class, 'modifier']);
    Flight::route('DELETE /commandes/@id',  [ReservationControllerV2::class, 'supprimer']);
});