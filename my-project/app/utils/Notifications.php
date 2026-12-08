<?php

namespace app\utils;

class Notifications
{
    public static function success(string $message): void
    {
        self::add('success', $message);
    }

    public static function error(string $message): void
    {
        self::add('error', $message);
    }

    private static function add(string $type, string $message): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['notifications'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    public static function pull(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $notifications = $_SESSION['notifications'] ?? [];
        unset($_SESSION['notifications']);

        return is_array($notifications) ? $notifications : [];
    }
}
