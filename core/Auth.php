<?php
/**
 * Auth - login session + role checks (role-based access control).
 */
class Auth
{
    public static function login(array $user): void
    {
        session_regenerate_id(true); // new session id after login (stops session fixation)
        $_SESSION['user'] = [
            'id'        => (int) $user['id'],
            'username'  => $user['username'],
            'role'      => $user['role_name'],
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    // Use at the top of an action: Auth::requireRole('admin');
    // No login -> go to login page. Wrong role -> 403 page.
    public static function requireRole(string ...$roles): void
    {
        $user = self::user();
        if ($user === null) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
        if ($roles !== [] && !in_array($user['role'], $roles, true)) {
            http_response_code(403);
            require ROOT . '/app/Views/errors/403.php';
            exit;
        }
    }
}
