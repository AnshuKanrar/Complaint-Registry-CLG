<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

define('SESSION_IDLE_TIMEOUT', 1800);   // 30 minutes
define('SESSION_MAX_LIFETIME', 28800);  // 8 hours

/**
 * Send baseline HTTP security headers when running in a web request.
 */
function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: frame-ancestors 'none'");
}

/**
 * Start a hardened PHP session and enforce idle/absolute timeouts.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE || headers_sent()) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();

    $now = time();
    if (isset($_SESSION['user_id'])) {
        $idleExpired = ($now - (int) ($_SESSION['last_activity'] ?? 0)) > SESSION_IDLE_TIMEOUT;
        $maxExpired  = ($now - (int) ($_SESSION['created_at'] ?? 0)) > SESSION_MAX_LIFETIME;

        if ($idleExpired || $maxExpired) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['created_at'] = $now;
        }
    } elseif (!isset($_SESSION['created_at'])) {
        $_SESSION['created_at'] = $now;
    }

    $_SESSION['last_activity'] = $now;
}

/**
 * Escape text safely for HTML output.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Send a JSON response with no-store cache headers and terminate execution.
 */
function json_response(array $payload, int $statusCode = 200): never
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Return the per-session CSRF token, generating one if missing.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF form input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify a CSRF token from POST body, X-CSRF-Token header, or explicit value.
 */
function verify_csrf(?string $token = null): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $submitted    = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));

    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($submitted) || $submitted === '') {
        return false;
    }

    return hash_equals($sessionToken, $submitted);
}

/**
 * Enforce a valid CSRF token on state-changing requests.
 */
function require_csrf(bool $asJson = false): void
{
    if (verify_csrf()) {
        return;
    }

    if ($asJson) {
        json_response(['error' => 'Invalid or missing CSRF token.'], 403);
    }

    http_response_code(403);
    exit('Invalid or missing CSRF token.');
}

/**
 * Hash a plaintext password using PHP's standard algorithm.
 */
function hash_password(string $password): string
{
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify a plaintext password against a stored password_hash.
 */
function verify_password(string $password, string $hash): bool
{
    return password_verify($password, $hash);
}

/**
 * Load an active user, their roles (via v_user_access), and student profile into session.
 */
function load_user_into_session(PDO $pdo, int $userId): ?array
{
    $userStmt = $pdo->prepare(
        'SELECT user_id, email, full_name, phone, is_active
         FROM users
         WHERE user_id = :user_id AND is_active = 1
         LIMIT 1'
    );
    $userStmt->execute([':user_id' => $userId]);
    $userRow = $userStmt->fetch();

    if (!$userRow) {
        return null;
    }

    $roleStmt = $pdo->prepare(
        'SELECT role, hostel_id, hostel_name
         FROM v_user_access
         WHERE user_id = :user_id'
    );
    $roleStmt->execute([':user_id' => $userId]);
    $roles = $roleStmt->fetchAll();

    $profileStmt = $pdo->prepare(
        'SELECT sp.roll_no, sp.branch, sp.admission_year, sp.hostel_id, sp.room_no,
                h.name AS hostel_name, h.code AS hostel_code
         FROM student_profiles sp
         LEFT JOIN hostels h ON h.hostel_id = sp.hostel_id
         WHERE sp.user_id = :user_id
         LIMIT 1'
    );
    $profileStmt->execute([':user_id' => $userId]);
    $studentProfile = $profileStmt->fetch() ?: null;

    $sessionUser = [
        'user_id'         => (int) $userRow['user_id'],
        'email'           => $userRow['email'],
        'full_name'       => $userRow['full_name'],
        'phone'           => $userRow['phone'],
        'roles'           => array_map(static fn (array $r): array => [
            'role'        => $r['role'],
            'hostel_id'   => $r['hostel_id'] !== null ? (int) $r['hostel_id'] : null,
            'hostel_name' => $r['hostel_name'],
        ], $roles),
        'student_profile' => $studentProfile ? [
            'roll_no'        => $studentProfile['roll_no'],
            'branch'         => $studentProfile['branch'],
            'admission_year' => $studentProfile['admission_year'] !== null ? (int) $studentProfile['admission_year'] : null,
            'hostel_id'      => $studentProfile['hostel_id'] !== null ? (int) $studentProfile['hostel_id'] : null,
            'hostel_name'    => $studentProfile['hostel_name'],
            'hostel_code'    => $studentProfile['hostel_code'],
            'room_no'        => $studentProfile['room_no'],
        ] : null,
    ];

    $now = time();
    $_SESSION['user_id']       = $sessionUser['user_id'];
    $_SESSION['user']          = $sessionUser;
    $_SESSION['created_at']    = $now;
    $_SESSION['last_activity'] = $now;

    return $sessionUser;
}

/**
 * Authenticate a user by email and password, upgrading stale password hashes if needed.
 */
function authenticate_user(PDO $pdo, string $email, string $password): ?array
{
    $stmt = $pdo->prepare(
        'SELECT user_id, password_hash, is_active
         FROM users
         WHERE email = :email
         LIMIT 1'
    );
    $stmt->execute([':email' => trim($email)]);
    $row = $stmt->fetch();

    if (!$row || (int) $row['is_active'] !== 1) {
        return null;
    }

    if (!verify_password($password, $row['password_hash'])) {
        return null;
    }

    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        $rehashStmt = $pdo->prepare(
            'UPDATE users SET password_hash = :hash WHERE user_id = :user_id'
        );
        $rehashStmt->execute([
            ':hash'    => hash_password($password),
            ':user_id' => (int) $row['user_id'],
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
        session_regenerate_id(true);
    }

    return load_user_into_session($pdo, (int) $row['user_id']);
}

/**
 * Return the currently logged-in user array from session, or null.
 */
function current_user(): ?array
{
    if (empty($_SESSION['user_id']) || empty($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }

    return $_SESSION['user'];
}

/**
 * Check whether a user session is active.
 */
function is_logged_in(): bool
{
    return current_user() !== null;
}

/**
 * Check whether the logged-in user holds at least one of the given roles.
 */
function user_has_role(string ...$allowedRoles): bool
{
    $user = current_user();
    if ($user === null) {
        return false;
    }

    foreach ($user['roles'] as $entry) {
        if (in_array($entry['role'], $allowedRoles, true)) {
            return true;
        }
    }

    return false;
}

/**
 * Check whether the logged-in user has access to a specific hostel_id.
 */
function user_can_access_hostel(int $hostelId, string ...$allowedRoles): bool
{
    $user = current_user();
    if ($user === null) {
        return false;
    }

    foreach ($user['roles'] as $entry) {
        if ($allowedRoles !== [] && !in_array($entry['role'], $allowedRoles, true)) {
            continue;
        }
        // Campus-wide roles (hostel_id IS NULL, e.g. admin/dsa) or matching hostel_id
        if ($entry['hostel_id'] === null || $entry['hostel_id'] === $hostelId) {
            return true;
        }
    }

    return false;
}

/**
 * Enforce an authenticated session and return the current user array.
 */
function require_login(bool $asJson = false): array
{
    $user = current_user();
    if ($user !== null) {
        return $user;
    }

    if ($asJson) {
        json_response(['error' => 'Authentication required.'], 401);
    }

    http_response_code(401);
    exit('Authentication required.');
}

/**
 * Enforce both authentication and at least one allowed role.
 */
function require_role(array|string $roles, bool $asJson = false): array
{
    $user         = require_login($asJson);
    $allowedRoles = is_array($roles) ? $roles : [$roles];

    if (user_has_role(...$allowedRoles)) {
        return $user;
    }

    if ($asJson) {
        json_response(['error' => 'Forbidden: insufficient permissions.'], 403);
    }

    http_response_code(403);
    exit('Forbidden: insufficient permissions.');
}

/**
 * Clear session data, expire the session cookie, and destroy the PHP session.
 */
function logout_session(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies') && !headers_sent()) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

send_security_headers();
start_secure_session();
