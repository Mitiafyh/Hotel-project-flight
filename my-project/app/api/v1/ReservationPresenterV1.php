<?php
namespace app\api\v1;
// api/v1/ReservationPresenterV1.php
class ReservationPresenterV1
{
    public static function presenter(array $c): array
    {
        return $c; // la v1 renvoie les champs tels que la base les fournit
    }
}