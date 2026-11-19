<?php

namespace App\Services;

use App\Core\Database;
use App\Models\User;

class AuthService
{
    public const ROLES = ['Faculty', 'HOD', 'Admin', 'Dean', 'HR', 'SuperAdmin'];

    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 15;

    public function attempt(string $email, string $password, string $ip = ''): bool
    {
        $email = strtolower(trim($email));

        if ($this->isLockedOut($email, $ip)) {
            return false;
        }

        $userModel = new User();
        $user = $userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->registerFailure($email, $ip);
            return false;
        }

        $this->clearFailures($email, $ip);

        // Session fixation protection: issue a fresh session ID on privilege change.
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'department_id' => (int)$user['department_id'],
            'role_name' => $user['role_name'],
        ];
        $_SESSION['last_activity'] = time();

        return true;
    }

    public function loginAttemptsRemaining(string $email, string $ip = ''): int
    {
        $record = $this->attemptRecord($email, $ip);

        if (!$record || $record['attempts'] < self::MAX_ATTEMPTS) {
            return self::MAX_ATTEMPTS - ((int)($record['attempts'] ?? 0));
        }

        if ($this->isLockoutExpired($record)) {
            return self::MAX_ATTEMPTS;
        }

        return 0;
    }

    public function isLockedOut(string $email, string $ip = ''): bool
    {
        return $this->loginAttemptsRemaining($email, $ip) === 0;
    }

    public function lockoutSecondsRemaining(string $email, string $ip = ''): int
    {
        $record = $this->attemptRecord($email, $ip);

        if (!$record || $record['attempts'] < self::MAX_ATTEMPTS) {
            return 0;
        }

        if ($this->isLockoutExpired($record)) {
            return 0;
        }

        return max(0, (self::LOCKOUT_MINUTES * 60) - (time() - (int)$record['first_attempt_at']));
    }

    public function logout(): void
    {
        unset($_SESSION['user']);
        $_SESSION = [];
    }

    private function attemptRecord(string $email, string $ip): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT email, ip_address, attempts, first_attempt_at, last_attempt_at
             FROM login_attempts
             WHERE email = :email AND ip_address = :ip
             LIMIT 1'
        );
        $stmt->execute(['email' => $email, 'ip' => (string)$ip]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    private function registerFailure(string $email, string $ip): void
    {
        $pdo = Database::connection();
        $now = time();

        $stmt = $pdo->prepare(
            'INSERT INTO login_attempts (email, ip_address, attempts, first_attempt_at, last_attempt_at)
             VALUES (:email, :ip, 1, :now, :now)
             ON DUPLICATE KEY UPDATE
                 attempts = IF(attempts < 999, attempts + 1, attempts),
                 first_attempt_at = IF(first_attempt_at = 0, :now, first_attempt_at),
                 last_attempt_at = :now'
        );
        $stmt->execute(['email' => $email, 'ip' => (string)$ip, 'now' => $now]);
    }

    private function clearFailures(string $email, string $ip): void
    {
        $stmt = Database::connection()->prepare(
            'DELETE FROM login_attempts WHERE email = :email AND ip_address = :ip'
        );
        $stmt->execute(['email' => $email, 'ip' => (string)$ip]);
    }

    private function isLockoutExpired(array $record): bool
    {
        $elapsed = time() - (int)$record['first_attempt_at'];
        if ($elapsed >= self::LOCKOUT_MINUTES * 60) {
            $this->clearFailures($record['email'], $record['ip_address']);
            return true;
        }
        return false;
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']);
    }

    public static function requireAuth(): void
    {
        if (!self::check()) {
            $redirect = self::currentPath();
            header('Location: ' . url('/login') . ($redirect !== '' ? '?redirect=' . urlencode($redirect) : ''));
            exit;
        }

        $now = time();
        $last = $_SESSION['last_activity'] ?? 0;
        if ($last > 0 && ($now - $last) > 30 * 60) {
            $_SESSION = [];
            session_destroy();
            header('Location: ' . url('/login') . '?timeout=1');
            exit;
        }
        $_SESSION['last_activity'] = $now;
    }

    private static function currentPath(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = app_base_path();

        if ($base !== '' && str_starts_with($uri, $base)) {
            $path = substr($uri, strlen($base)) ?: '/';
        } else {
            $path = $uri;
        }

        $query = $_SERVER['QUERY_STRING'] ?? '';
        if ($query !== '') {
            $path .= '?' . $query;
        }

        return $path;
    }

    public static function requireRole(array $roles): void
    {
        self::requireAuth();
        $currentRole = self::user()['role_name'] ?? '';
        if (!in_array($currentRole, $roles, true)) {
            http_response_code(403);
            /* Was `exit('403 Forbidden')`, which skipped the styled error page
               and showed the user bare text. Same status, same hard stop. */
            include BASE_PATH . 'app/Views/errors/403.php';
            exit;
        }
    }

    private const ROLE_LABELS = [
        'HOD' => 'HODiv',
    ];

    public static function roleLabel(string $roleName): string
    {
        return self::ROLE_LABELS[$roleName] ?? $roleName;
    }
}
