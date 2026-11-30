<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$results = [];

$addCheck = static function (string $name, bool $passed, string $detail) use (&$results): void {
    $results[] = [
        'name'   => $name,
        'passed' => $passed,
        'detail' => $detail,
    ];
};

// 1. Database connection via db.php
try {
    $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    $addCheck('PDO Connection', $dbName === 'hostel_complaints', "Connected to database: {$dbName}");
} catch (Throwable $e) {
    $addCheck('PDO Connection', false, $e->getMessage());
}

// 2. Hardened PHP session & cookie params
$cookieParams = session_get_cookie_params();
$sessionOk = session_status() === PHP_SESSION_ACTIVE
    && session_id() !== ''
    && $cookieParams['httponly'] === true
    && $cookieParams['samesite'] === 'Lax';
$addCheck(
    'Session & Cookie Flags',
    $sessionOk,
    'session_id=' . session_id() . ', httponly=' . ($cookieParams['httponly'] ? 'true' : 'false') . ', samesite=' . $cookieParams['samesite']
);

// 3. CSRF token generation & verification
$token = csrf_token();
$csrfOk = $token !== '' && verify_csrf($token) && !verify_csrf('invalid_token');
$addCheck('CSRF Helper', $csrfOk, 'Token length=' . strlen($token) . ', valid=true, tampered=false');

// 4. Password hashing & verification
$sampleHash = hash_password('campus-secret-passphrase');
$pwOk = verify_password('campus-secret-passphrase', $sampleHash) && !verify_password('wrong-password', $sampleHash);
$addCheck('Password Hash/Verify', $pwOk, 'password_hash() + password_verify() roundtrip passed');

// 5. XSS escaping helper
$escaped = e('<script>alert("xss")</script>');
$xssOk = $escaped === '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;';
$addCheck('XSS Escaping e()', $xssOk, $escaped);

// 6. Prepared statement checks on actual auth tables/views
try {
    $userStmt = $pdo->prepare('SELECT COUNT(*) FROM users');
    $userStmt->execute();
    $userCount = (int) $userStmt->fetchColumn();
    $roleStmt = $pdo->prepare('SELECT COUNT(*) FROM v_user_access WHERE role = :role');
    $roleStmt->execute([':role' => 'student']);
    $studentRoles = (int) $roleStmt->fetchColumn();

    $profileStmt = $pdo->prepare('SELECT COUNT(*) FROM student_profiles');
    $profileStmt->execute();
    $profiles = (int) $profileStmt->fetchColumn();

    $addCheck(
        'Auth Schema Queries',
        true,
        "users={$userCount}, v_user_access(student)={$studentRoles}, student_profiles={$profiles}"
    );
} catch (Throwable $e) {
    $addCheck('Auth Schema Queries', false, $e->getMessage());
}

// 7. Current session auth state
$user = current_user();
$addCheck(
    'Current Auth State',
    true,
    $user === null ? 'Guest (not logged in)' : 'Logged in as ' . $user['email']
);

$allPassed = !in_array(false, array_column($results, 'passed'), true);

if (PHP_SAPI === 'cli') {
    foreach ($results as $r) {
        $tag = $r['passed'] ? '[PASS]' : '[FAIL]';
        echo "{$tag} {$r['name']}: {$r['detail']}\n";
    }
    exit($allPassed ? 0 : 1);
}

header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Feature 1 Test — Bootstrap, Sessions &amp; Security Helpers</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 780px; margin: 2rem auto; padding: 0 1rem; background: #F2F6F3; color: #243B31; }
        h1 { font-size: 1.4rem; }
        .card { background: #E3ECE6; border: 1px solid rgba(36,59,49,0.2); border-radius: 8px; padding: 1rem 1.25rem; }
        .row { padding: 0.6rem 0; border-bottom: 1px solid rgba(36,59,49,0.12); }
        .row:last-child { border-bottom: none; }
        .pass { color: #1f5f2e; font-weight: 700; }
        .fail { color: #991b1b; font-weight: 700; }
        code { background: rgba(36,59,49,0.08); padding: 0.1rem 0.35rem; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Feature 1 Verification — Bootstrap, Sessions &amp; Security Helpers</h1>
    <div class="card">
        <?php foreach ($results as $r): ?>
            <div class="row">
                <span class="<?= $r['passed'] ? 'pass' : 'fail' ?>"><?= $r['passed'] ? 'PASS' : 'FAIL' ?></span>
                <strong><?= e($r['name']) ?>:</strong>
                <code><?= e($r['detail']) ?></code>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
