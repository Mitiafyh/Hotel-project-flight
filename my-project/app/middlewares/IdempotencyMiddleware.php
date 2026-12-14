<?php
declare(strict_types=1);

namespace app\middlewares;

use Flight;
use flight\Engine;

/** Empêche qu'un même envoi POST soit traité plusieurs fois après une reprise réseau. */
class IdempotencyMiddleware
{
    public function __construct(private Engine $app)
    {
    }

    public function before(array $params): void
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            return;
        }

        $key = (string) ($_POST['idempotency_key'] ?? '');
        if (!preg_match('/^[a-f0-9-]{36}$/i', $key)) {
            return;
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $processed = $_SESSION['processed_submission_keys'] ?? [];
        if (isset($processed[$key])) {
            Flight::halt(409, 'Cette demande a déjà été traitée. Aucun doublon n’a été créé.');
            return;
        }

        $processed[$key] = time();
        // Limite la taille de la session tout en gardant les derniers envois.
        if (count($processed) > 100) {
            asort($processed);
            $processed = array_slice($processed, -100, null, true);
        }
        $_SESSION['processed_submission_keys'] = $processed;
    }
}
