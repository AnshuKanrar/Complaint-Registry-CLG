<?php
// Change the logged-in user's own password (Controller): POST current/new/confirm password.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../session/UserSession.php';

const BACK = '../../screens/settings.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BACK);
    exit;
}

$user = UserSession::user();
if (!$user) {
    header('Location: ../../screens/dashboard.php#loginModal');
    exit;
}

$current = (string)($_POST['current_password'] ?? '');
$new     = (string)($_POST['new_password'] ?? '');
$confirm = (string)($_POST['confirm_password'] ?? '');

$db = db();
$st = $db->prepare('SELECT password_hash FROM users WHERE user_id = ?');
$st->execute([$user['user_id']]);
$hash = $st->fetchColumn();

if (!password_verify($current, $hash)) {
    UserSession::flash('Current password is incorrect.');
} elseif (strlen($new) < 6) {
    UserSession::flash('New password must be at least 6 characters.');
} elseif ($new !== $confirm) {
    UserSession::flash('New password and confirmation do not match.');
} else {
    $db->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
        ->execute([password_hash($new, PASSWORD_DEFAULT), $user['user_id']]);
    UserSession::flash('Password updated.');
}

header('Location: ' . BACK);
