<?php
// Login logic (Controller): POST email + password -> check users table -> store user in UserSession.
require __DIR__ . '/../backend/db.php';
require __DIR__ . '/../session/UserSession.php';

const BACK = '../../screens/dashboard.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BACK);
    exit;
}

$db = db();

$st = $db->prepare('SELECT user_id, email, password_hash, full_name, phone FROM users WHERE email = ? AND is_active = 1');
$st->execute([trim($_POST['email'] ?? '')]);
$u = $st->fetch();

if (!$u || !password_verify($_POST['password'] ?? '', $u['password_hash'])) {
    UserSession::flash('login_failed'); // shown once as a snackbar, not via the URL
    header('Location: ' . BACK . '#loginModal');
    exit;
}

// Student details (hostel name, room, ...) — false if this user isn't a student.
$st = $db->prepare(
    'SELECT sp.roll_no, sp.branch, sp.admission_year, sp.room_no, sp.hostel_id, h.name AS hostel_name
       FROM student_profiles sp LEFT JOIN hostels h ON h.hostel_id = sp.hostel_id
      WHERE sp.user_id = ?'
);
$st->execute([$u['user_id']]);
$student = $st->fetch() ?: null;

// Roles (student/warden/caretaker/...), each optionally tied to a hostel.
$st = $db->prepare(
    'SELECT ur.role, ur.hostel_id, h.name AS hostel_name
       FROM user_roles ur LEFT JOIN hostels h ON h.hostel_id = ur.hostel_id
      WHERE ur.user_id = ?'
);
$st->execute([$u['user_id']]);

unset($u['password_hash']); // never keep the hash in the session
UserSession::login($u + ['student' => $student, 'roles' => $st->fetchAll()]);

header('Location: ' . BACK);
