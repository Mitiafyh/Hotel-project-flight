<?php

namespace app\utils;

use Flight;
use PDO;

final class Authorization
{
    public static function currentUser(): ?array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId <= 0) {
            unset($_SESSION['user']);
            return null;
        }

        $stmt = Flight::db()->prepare(
            'SELECT u.id, u.nom, u.prenom, u.email,u.email_verified_at, u.id_role, r.role, c.telephone
             FROM users u
             INNER JOIN roles r ON r.id = u.id_role
             LEFT JOIN clients c ON c.id_user = u.id
             WHERE u.id = ?
             LIMIT 1'
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user === false) {
            unset($_SESSION['user']);
            return null;
        }

        $_SESSION['user'] = $user;
        return $user;
    }
}