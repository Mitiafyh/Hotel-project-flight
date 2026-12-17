<?php

namespace app\api;

use app\api\v1\ReservationControllerV1;
use app\api\v2\ReservationControllerV2;
use Flight;

class ApiVersionRoute
{
    private static function checkVersion(): int
    {
        $accept = Flight::request()->getHeader('Accept') ?? '';
        if (str_contains($accept, 'applcation/vnd.api.v2+json')) {
            return 2;
        }
        return 1;
    }

    public static function lister(): void
    {
        $version = self::checkVersion();
        if ($version === 1) {
            ReservationControllerV1::lister();
        } elseif ($version === 2) {
            ReservationControllerV2::lister();
        }
    }

    public static function lire(int $id): void
    {
        $version = self::checkVersion();
        if ($version === 1) {
            ReservationControllerV1::lire($id);
        } elseif ($version === 2) {
            ReservationControllerV2::lire($id);
        }
    }
}