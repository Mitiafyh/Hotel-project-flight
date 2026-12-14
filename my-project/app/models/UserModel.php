<?php

namespace app\models;

use Flight;
use PDO;

class UserModel
{
    private PDO $pdo;
    private const LOGIN_WINDOW_SECONDS = 900;
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const DUMMY_PASSWORD_HASH = '$2y$10$.8cICO7AduY7LNbcYYxuF.H1DXt/QpNLngNCkzGsdp72xBtPL/1xu';
    private const RESET_WINDOW_SECONDS = 900;
    private const RESET_TOKEN_TTL_SECONDS = 1800;
    private const MAX_RESET_REQUESTS = 3;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Flight::db();
        $this->ensureAuthSecurityTables();
    }

    public function findAllRoles(): array
    {
        $stmt = $this->pdo->query('SELECT id, role FROM roles ORDER BY id ASC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findRoleByName(string $roleName): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, role FROM roles WHERE role = ? LIMIT 1');
        $stmt->execute([trim($roleName)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    public function findAll(): array
    {
        $sql = '
            SELECT
                u.id,
                u.nom,
                u.prenom,
                u.email,
                u.email_verified_at,
                u.id_role,
                r.role,
                c.telephone
            FROM users u
            INNER JOIN roles r ON r.id = u.id_role
            LEFT JOIN clients c ON c.id_user = u.id
            WHERE u.deleted_at IS NULL AND (c.id IS NULL OR c.deleted_at IS NULL)
            ORDER BY u.id DESC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        $sql = '
            SELECT
                u.id,
                u.nom,
                u.prenom,
                u.email,
                u.email_verified_at,
                u.id_role,
                r.role,
                c.telephone
            FROM users u
            INNER JOIN roles r ON r.id = u.id_role
            LEFT JOIN clients c ON c.id_user = u.id
            WHERE u.id = ? AND u.deleted_at IS NULL AND (c.id IS NULL OR c.deleted_at IS NULL)
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    public function findByEmail(string $email): ?array
    {
        $sql = '
            SELECT
                u.id,
                u.nom,
                u.prenom,
                u.email,
                u.email_verified_at,
                u.password,
                u.id_role,
                r.role
            FROM users u
            INNER JOIN roles r ON r.id = u.id_role
            LEFT JOIN clients c ON c.id_user = u.id
            WHERE u.email = ? AND u.deleted_at IS NULL
              AND (c.id IS NULL OR c.deleted_at IS NULL)
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([trim(strtolower($email))]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    public function authenticate(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);

        if ($user === null || empty($user['password'])) {
            // Garder un temps de réponse comparable pour un e-mail inconnu ou un mot de passe erroné.
            password_verify($password, self::DUMMY_PASSWORD_HASH);
            return null;
        }

        if (!password_verify($password, (string) $user['password'])) {
            return null;
        }

        unset($user['password']);
        return $user;
    }

    public function hasRole(?array $sessionUser, string $roleName): bool
    {
        return is_array($sessionUser) && (string) ($sessionUser['role'] ?? '') === $roleName;
    }

    public function isLoginRateLimited(string $email, string $ip): bool
    {
        $key = $this->loginAttemptKey($email, $ip);
        $stmt = $this->pdo->prepare('SELECT attempt_count, first_attempt_at FROM login_attempts WHERE identifier_hash = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return false;
        }

        if (time() - (int) $row['first_attempt_at'] >= self::LOGIN_WINDOW_SECONDS) {
            $this->pdo->prepare('DELETE FROM login_attempts WHERE identifier_hash = ?')->execute([$key]);
            return false;
        }

        return (int) $row['attempt_count'] >= self::MAX_LOGIN_ATTEMPTS;
    }

    public function recordFailedLogin(string $email, string $ip): void
    {
        $key = $this->loginAttemptKey($email, $ip);
        $now = time();
        $stmt = $this->pdo->prepare('SELECT attempt_count, first_attempt_at FROM login_attempts WHERE identifier_hash = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false || $now - (int) $row['first_attempt_at'] >= self::LOGIN_WINDOW_SECONDS) {
            $this->pdo->prepare('DELETE FROM login_attempts WHERE identifier_hash = ?')->execute([$key]);
            $this->pdo->prepare('INSERT INTO login_attempts (identifier_hash, attempt_count, first_attempt_at) VALUES (?, 1, ?)')->execute([$key, $now]);
            return;
        }

        $this->pdo->prepare('UPDATE login_attempts SET attempt_count = attempt_count + 1 WHERE identifier_hash = ?')->execute([$key]);
    }

    public function clearFailedLogins(string $email, string $ip): void
    {
        $this->pdo->prepare('DELETE FROM login_attempts WHERE identifier_hash = ?')->execute([$this->loginAttemptKey($email, $ip)]);
    }

    public function createPasswordResetToken(int $userId): string
    {
        $this->pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ? OR expires_at < ?')->execute([$userId, time()]);
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $this->pdo->prepare(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at) VALUES (?, ?, ?, ?)'
        )->execute([$userId, hash('sha256', $token), time() + self::RESET_TOKEN_TTL_SECONDS, time()]);

        return $token;
    }

    public function resetPassword(string $token, string $password): bool
    {
        $hash = hash('sha256', $token);
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at >= ? LIMIT 1'
        );
        $stmt->execute([$hash, time()]);
        $reset = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($reset === false) {
            return false;
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([
                password_hash($password, PASSWORD_DEFAULT),
                (int) $reset['user_id'],
            ]);
            $this->pdo->prepare('UPDATE password_reset_tokens SET used_at = ? WHERE id = ?')->execute([time(), (int) $reset['id']]);
            $this->pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ? AND id != ?')->execute([(int) $reset['user_id'], (int) $reset['id']]);
            $this->pdo->commit();
            return true;
        } catch (\PDOException $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function loginAttemptKey(string $email, string $ip): string
    {
        return hash('sha256', strtolower(trim($email)) . '|' . $ip);
    }

    private function ensureAuthSecurityTables(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS password_reset_tokens (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, token_hash VARCHAR(64) NOT NULL UNIQUE, expires_at INTEGER NOT NULL, used_at INTEGER, created_at INTEGER NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE)');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_password_reset_tokens_lookup ON password_reset_tokens (token_hash, expires_at)');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS login_attempts (identifier_hash VARCHAR(64) PRIMARY KEY, attempt_count INTEGER NOT NULL, first_attempt_at INTEGER NOT NULL)');
    }

    public function create(array $data): int
    {
        $this->pdo->beginTransaction();

        try {
            $emailVerifiedAt = null;
            if (!empty($data['email_verified_at'])) {
                $emailVerifiedAt = (string) $data['email_verified_at'];
            } elseif (!empty($data['email_verified'])) {
                $emailVerifiedAt = date('Y-m-d H:i:s');
            }
            $sql = '
                INSERT INTO users (nom, prenom, email, email_verified_at, password, id_role)
                VALUES (:nom, :prenom, :email, :email_verified_at, :password, :id_role)
            ';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':nom'      => trim((string) $data['nom']),
                ':prenom'   => trim((string) $data['prenom']),
                ':email'    => trim(strtolower((string) $data['email'])),
                ':email_verified_at' => $emailVerifiedAt,
                ':password' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
                ':id_role'  => (int) $data['id_role'],
            ]);

            $userId = (int) $this->pdo->lastInsertId();

            if (!empty($data['role']) && (string) $data['role'] === 'client') {
                $stmtClient = $this->pdo->prepare('
                    INSERT INTO clients (id_user, telephone)
                    VALUES (:id_user, :telephone)
                ');
                $stmtClient->execute([
                    ':id_user'   => $userId,
                    ':telephone' => trim((string) ($data['telephone'] ?? '')),
                ]);
            }

            $this->pdo->commit();
            return $userId;
        } catch (\PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): bool
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return false;
        }

        $this->pdo->beginTransaction();

        try {
            if (!empty($data['password'])) {
                $sql = '
                    UPDATE users
                    SET nom = :nom, prenom = :prenom, email = :email, password = :password
                    WHERE id = :id
                ';
                $params = [
                    ':id'       => $id,
                    ':nom'      => trim((string) $data['nom']),
                    ':prenom'   => trim((string) $data['prenom']),
                    ':email'    => trim(strtolower((string) $data['email'])),
                    ':password' => password_hash((string) $data['password'], PASSWORD_DEFAULT),

                ];
            } else {
                $sql = '
                    UPDATE users
                    SET nom = :nom, prenom = :prenom, email = :email, id_role = :id_role
                    WHERE id = :id
                ';
                $params = [
                    ':id'      => $id,
                    ':nom'     => trim((string) $data['nom']),
                    ':prenom'  => trim((string) $data['prenom']),
                    ':email'   => trim(strtolower((string) $data['email'])),
                    ':id_role' => (int) $data['id_role'],
                ];
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            if (!empty($data['role']) && (string) $data['role'] === 'client') {
                $telephone = trim((string) ($data['telephone'] ?? $existing['telephone'] ?? ''));
                $stmtCheck = $this->pdo->prepare('SELECT id FROM clients WHERE id_user = ?');
                $stmtCheck->execute([$id]);

                if ($stmtCheck->fetch()) {
                    $stmtClient = $this->pdo->prepare('UPDATE clients SET telephone = ? WHERE id_user = ?');
                    $stmtClient->execute([$telephone, $id]);
                } else {
                    $stmtClient = $this->pdo->prepare('INSERT INTO clients (id_user, telephone) VALUES (?, ?)');
                    $stmtClient->execute([$id, $telephone]);
                }
            }

            $this->pdo->commit();
            return true;
        } catch (\PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function delete(int $id): bool
    {
        $this->pdo->beginTransaction();
        try {
            $stmtClient = $this->pdo->prepare('SELECT id FROM clients WHERE id_user = ? LIMIT 1');
            $stmtClient->execute([$id]);
            $clientId = $stmtClient->fetchColumn();
            if ($clientId !== false) {
                $this->pdo->prepare('DELETE FROM reservation_ligne WHERE id_client = ? AND id_reservation IS NULL')
                    ->execute([(int) $clientId]);
            }

            $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$id]);
            $deleted = $stmt->rowCount() > 0;
            $this->pdo->commit();
            return $deleted;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /** Place le profil client dans la corbeille en conservant son compte pour une restauration. */
    public function softDeleteClient(int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE clients SET deleted_at = CURRENT_TIMESTAMP WHERE id_user = :user_id AND deleted_at IS NULL'
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public function softDeleteUser(int $id): bool
    {
        $stmt = $this->pdo->prepare('UPDATE users SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    public function clientIdForUser(int $userId): ?int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM clients WHERE id_user = ? LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function updateProfileName(int $id, string $nom): bool
    {
        $stmt = $this->pdo->prepare('UPDATE users SET nom = :nom WHERE id = :id');
        $stmt->execute([
            ':id' => $id,
            ':nom' => trim($nom),
        ]);

        return $stmt->rowCount() > 0;
    }

    public function createEmailChangeToken(int $userId, string $newEmail, int $ttlSeconds = 86400): string
    {
        $email = trim(strtolower($newEmail));
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('DELETE FROM email_change_tokens WHERE user_id = ?')->execute([$userId]);
            $this->pdo->prepare(
                'INSERT INTO email_change_tokens (user_id, new_email, token_hash, expires_at, created_at) VALUES (?, ?, ?, ?, ?)'
            )->execute([$userId, $email, hash('sha256', $token), time() + $ttlSeconds, time()]);
            $this->pdo->commit();
            return $token;
        } catch (\PDOException $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    public function confirmEmailChange(string $token): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, new_email FROM email_change_tokens WHERE token_hash = ? AND expires_at >= ? LIMIT 1'
        );
        $stmt->execute([hash('sha256', trim($token)), time()]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) return false;

        $this->pdo->beginTransaction();
        try {
            $update = $this->pdo->prepare('UPDATE users SET email = ?, email_verified_at = ? WHERE id = ?');
            $update->execute([$row['new_email'], date('Y-m-d H:i:s'), (int) $row['user_id']]);
            if ($update->rowCount() < 1) {
                $this->pdo->rollBack();
                return false;
            }
            $this->pdo->prepare('DELETE FROM email_change_tokens WHERE user_id = ?')->execute([(int) $row['user_id']]);
            $this->pdo->prepare('DELETE FROM email_verification_tokens WHERE user_id = ?')->execute([(int) $row['user_id']]);
            $this->pdo->commit();
            return true;
        } catch (\PDOException $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    public function getPasswordHashById(int $id): ?string
    {
        $stmt = $this->pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $hash = $stmt->fetchColumn();

        return is_string($hash) && $hash !== '' ? $hash : null;
    }

    public function updatePasswordById(int $id, string $plainPassword): bool
    {
        $stmt = $this->pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
        $stmt->execute([
            ':id' => $id,
            ':password' => password_hash($plainPassword, PASSWORD_DEFAULT),
        ]);

        return $stmt->rowCount() > 0;
    }

    public function isPasswordResetRateLimited(string $email, string $ip): bool
    {
        foreach ($this->passwordResetAttemptKeys($email, $ip) as $key) {
            if ($this->isAttemptRateLimited($key, self::MAX_RESET_REQUESTS)) {
                return true;
            }
        }
        return false;
    }

    public function recordPasswordResetRequest(string $email, string $ip): void
    {
        foreach ($this->passwordResetAttemptKeys($email, $ip) as $key) {
            $this->recordAttempt($key, self::RESET_WINDOW_SECONDS);
        }
    }

    public function clearPasswordResetRequests(string $email, string $ip): void
    {
        foreach ($this->passwordResetAttemptKeys($email, $ip) as $key) {
            $this->pdo->prepare('DELETE FROM login_attempts WHERE identifier_hash = ?')->execute([$key]);
        }
    }

    private function passwordResetAttemptKeys(string $email, string $ip): array
    {
        return [
            hash('sha256', 'reset-email|' . strtolower(trim($email))),
            hash('sha256', 'reset-ip|' . $ip),
        ];
    }

    private function isAttemptRateLimited(string $key, int $maximumAttempts): bool
    {
        $stmt = $this->pdo->prepare('SELECT attempt_count, first_attempt_at FROM login_attempts WHERE identifier_hash = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return false;
        }
        if (time() - (int) $row['first_attempt_at'] >= self::RESET_WINDOW_SECONDS) {
            $this->pdo->prepare('DELETE FROM login_attempts WHERE identifier_hash = ?')->execute([$key]);
            return false;
        }

        return (int) $row['attempt_count'] >= $maximumAttempts;
    }

    private function recordAttempt(string $key, int $windowSeconds): void
    {
        $now = time();
        $stmt = $this->pdo->prepare('SELECT attempt_count, first_attempt_at FROM login_attempts WHERE identifier_hash = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false || $now - (int) $row['first_attempt_at'] >= $windowSeconds) {
            $this->pdo->prepare('DELETE FROM login_attempts WHERE identifier_hash = ?')->execute([$key]);
            $this->pdo->prepare('INSERT INTO login_attempts (identifier_hash, attempt_count, first_attempt_at) VALUES (?, 1, ?)')->execute([$key, $now]);
            return;
        }

        $this->pdo->prepare('UPDATE login_attempts SET attempt_count = attempt_count + 1 WHERE identifier_hash = ?')->execute([$key]);
    }


    public function isEmailVerified(?array $user): bool
    {
        return is_array($user)
            && !empty($user['email_verified_at'])
            && trim((string) $user['email_verified_at']) !== '';
    }

    public function markEmailAsVerified(int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET email_verified_at = :verified_at WHERE id = :id'
        );
        $stmt->execute([
            ':verified_at' => date('Y-m-d H:i:s'),
            ':id'          => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }
    public function createEmailVerificationToken(int $userId, int $ttlSeconds = 86400): string
    {
        $this->pdo->prepare('DELETE FROM email_verification_tokens WHERE user_id = ? OR expires_at < ?')
            ->execute([$userId, time()]);

        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $this->pdo->prepare(
            'INSERT INTO email_verification_tokens (user_id, token_hash, expires_at, created_at) VALUES (?, ?, ?, ?)'
        )->execute([$userId, hash('sha256', $token), time() + $ttlSeconds, time()]);

        return $token;
    }

    public function verifyEmailToken(string $token): bool
    {
        $hash = hash('sha256', trim($token));
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id FROM email_verification_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at >= ? LIMIT 1'
        );
        $stmt->execute([$hash, time()]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return false;
        }
        $this->pdo->beginTransaction();
        try {
            $this->markEmailAsVerified((int) $row['user_id']);
            $this->pdo->prepare('UPDATE email_verification_tokens SET used_at = ? WHERE id = ?')
                ->execute([time(), (int) $row['id']]);
            $this->pdo->prepare('DELETE FROM email_verification_tokens WHERE user_id = ? AND id != ?')
                ->execute([(int) $row['user_id'], (int) $row['id']]);
            $this->pdo->commit();
            return true;
        } catch (\PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
