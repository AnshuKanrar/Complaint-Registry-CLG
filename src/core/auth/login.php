<?php
// Login logic (Controller): POST email + password -> check users table -> store user_id in UserSession.
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../session/UserSession.php';

const BACK = '../../screens/dashboard.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BACK);
    exit;
}

$db = db();

$st = $db->prepare('SELECT user_id, password_hash FROM users WHERE email = ? AND is_active = 1');
$st->execute([trim($_POST['email'] ?? '')]);
$u = $st->fetch();

if (!$u || !password_verify($_POST['password'] ?? '', $u['password_hash'])) {
    UserSession::flash('login_failed'); // shown once as a snackbar, not via the URL
    header('Location: ' . BACK . '#loginModal');
    exit;
}

UserSession::login((int)$u['user_id']); // everything else is loaded fresh by UserSession::user()

header('Location: ' . BACK);
