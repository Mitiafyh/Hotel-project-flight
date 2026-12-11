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
    
    public static function isEmailVerified(?array $user): bool
    {
        if (!is_array($user)) {
            return false;
        }
        if (array_key_exists('email_verified', $user)) {
            return (bool) $user['email_verified'];
        }
        return !empty($user['email_verified_at'])
            && trim((string) $user['email_verified_at']) !== '';
    }

    public static function requireVerifiedEmail(?array $user, string $redirectUrl = '/login'): bool
    {
        if (self::isEmailVerified($user)) {
            return true;
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $emailParam = !empty($user['email']) ? '?email=' . rawurlencode((string) $user['email']) : '';
        $_SESSION['flash_error'] = 'Veuillez vérifier votre adresse e-mail avant d’effectuer cette action.';
        Flight::redirect($redirectUrl . $emailParam);
        return false;
    }
}