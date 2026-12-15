<?php

use app\api\v1\ReservationControllerV1;

Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',      [ReservationControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id',  [ReservationControllerV1::class, 'lire']);
});