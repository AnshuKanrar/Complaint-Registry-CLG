<?php
// Warden/caretaker pins a complaint's priority (Controller): POST complaint_id, priority.
// Priority normally auto-computes from how long the complaint has been open (see dashboard.php's
// priorityPill()); setting it here overrides that until someone clears/changes it again.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../session/UserSession.php';

const BACK = '../../screens/dashboard.php';
const VALID_PRIORITIES = ['low', 'mid', 'high'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BACK);
    exit;
}

$user = UserSession::user();
if (!$user) {
    header('Location: ' . BACK . '#loginModal');
    exit;
}

$complaintId = (int)($_POST['complaint_id'] ?? 0);
$priority    = (string)($_POST['priority'] ?? '');

if ($complaintId <= 0 || !in_array($priority, VALID_PRIORITIES, true)) {
    header('Location: ' . BACK);
    exit;
}

$db = db();
$st = $db->prepare('SELECT hostel_id FROM complaints WHERE complaint_id = ? AND deleted_at IS NULL');
$st->execute([$complaintId]);
$complaint = $st->fetch();

if (!$complaint) {
    header('Location: ' . BACK);
    exit;
}

$isStaffHere = false;
foreach ($user['roles'] as $r) {
    if (in_array($r['role'], ['warden', 'caretaker'], true) && (int)$r['hostel_id'] === (int)$complaint['hostel_id']) {
        $isStaffHere = true;
        break;
    }
}
if (!$isStaffHere) {
    UserSession::flash('Only a warden or caretaker of that hostel can set priority.');
    header('Location: ' . BACK);
    exit;
}

$db->prepare('UPDATE complaints SET priority_override = ? WHERE complaint_id = ?')->execute([$priority, $complaintId]);

header('Location: ' . BACK);
