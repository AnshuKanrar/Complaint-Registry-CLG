<?php
require_once __DIR__ . '/../backend/db.php';

// Single source of truth for the logged-in user (ViewModel state).
// $_SESSION holds ONLY the user_id; user() loads everything else from the DB once per request,
// so any DB change shows up on the next page load. Always read user data through here.
final class UserSession
{
    private static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
            session_start();
        }
    }

    public static function login(int $userId): void
    {
        self::start();
        session_regenerate_id(true); // stop session fixation
        $_SESSION['uid'] = $userId;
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

    /**
     * Everything about the logged-in user, fresh from the DB (cached for the rest of this request).
     * @return array|null user_id, full_name, email, phone, student{}, roles[],
     *   stats{total, unresolved, in_progress, finished, upvotes_received, upvotes_given},
     *   complaints[] (own, newest first), notifications[] (latest 10) — or null if logged out
     */
    public static function user(): ?array
    {
        static $cache = null;
        if ($cache) return $cache;

        self::start();
        $id = $_SESSION['uid'] ?? null;
        if (!$id) return null;

        $db = db();
        $one = function (string $sql, array $args = []) use ($db) { $st = $db->prepare($sql); $st->execute($args); return $st; };

        $u = $one('SELECT user_id, email, full_name, phone FROM users WHERE user_id = ? AND is_active = 1', [$id])->fetch();
        if (!$u) { self::logout(); return null; } // deleted/deactivated since login

        $u['student'] = $one(
            'SELECT sp.roll_no, sp.branch, sp.admission_year, sp.room_no, sp.hostel_id, h.name AS hostel_name
               FROM student_profiles sp LEFT JOIN hostels h ON h.hostel_id = sp.hostel_id WHERE sp.user_id = ?', [$id]
        )->fetch() ?: null;

        $u['roles'] = $one(
            'SELECT ur.role, ur.hostel_id, h.name AS hostel_name
               FROM user_roles ur LEFT JOIN hostels h ON h.hostel_id = ur.hostel_id WHERE ur.user_id = ?', [$id]
        )->fetchAll();

        $u['complaints'] = $one(
            'SELECT c.complaint_id, c.title, c.description, c.status, c.room_no, c.created_at, c.finished_at,
                    h.name AS hostel, cat.name AS category,
                    (SELECT COUNT(*) FROM complaint_supporters s WHERE s.complaint_id = c.complaint_id) AS votes
               FROM complaints c
               JOIN hostels h ON h.hostel_id = c.hostel_id
               JOIN categories cat ON cat.category_id = c.category_id
              WHERE c.user_id = ? AND c.deleted_at IS NULL ORDER BY c.created_at DESC', [$id]
        )->fetchAll();

        // Counts derived from the rows above — no extra queries to keep in sync.
        $by = array_count_values(array_column($u['complaints'], 'status'));
        $u['stats'] = [
            'total'            => count($u['complaints']),
            'unresolved'       => $by['unresolved'] ?? 0,
            'in_progress'      => $by['in_progress'] ?? 0,
            'finished'         => $by['finished'] ?? 0,
            'upvotes_received' => array_sum(array_column($u['complaints'], 'votes')),
            'upvotes_given'    => (int)$one('SELECT COUNT(*) FROM complaint_supporters WHERE user_id = ?', [$id])->fetchColumn(),
        ];

        // Status updates on complaints the user filed or upvoted.
        $u['notifications'] = $one(
            'SELECT c.title, u.new_status, u.message, u.created_at
               FROM complaint_updates u JOIN complaints c ON c.complaint_id = u.complaint_id
              WHERE c.user_id = :a OR EXISTS(SELECT 1 FROM complaint_supporters s WHERE s.complaint_id = c.complaint_id AND s.user_id = :b)
              ORDER BY u.created_at DESC LIMIT 10', ['a' => $id, 'b' => $id]
        )->fetchAll();

        return $cache = $u;
    }
}
