<?php
// Single source of truth for the logged-in user (ViewModel state).
// Data lives server-side in $_SESSION; the browser only holds the session-id cookie,
// so a user can only ever read their own record. Always read user data through here.
final class UserSession
{
    private static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
            session_start();
        }
    }

    public static function login(array $user): void
    {
        self::start();
        session_regenerate_id(true); // stop session fixation
        $_SESSION['user'] = $user;
    }

    /** One-time message: set it, redirect, and the next page load reads it once (refresh won't show it again). */
    public static function flash(string $msg): void
    {
        self::start();
        $_SESSION['flash'] = $msg;
    }

    public static function takeFlash(): ?string
    {
        self::start();
        $m = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $m;
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        session_destroy();
    }

    /** @return array|null user_id, full_name, email, phone, student{}, roles[] — or null if logged out */
    public static function user(): ?array
    {
        self::start();
        return $_SESSION['user'] ?? null;
    }
}
