<?php
// Warden/caretaker sets a complaint's status (Controller): POST complaint_id, new_status.
// Every change is logged to complaint_updates (the timeline table) in the same transaction as the
// status update — complaints.status only ever holds the latest state, the log is the history.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../session/UserSession.php';

const BACK = '../../screens/dashboard.php';
const VALID_STATUSES = ['unresolved', 'in_progress', 'finished'];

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
$newStatus   = (string)($_POST['new_status'] ?? '');

if ($complaintId <= 0 || !in_array($newStatus, VALID_STATUSES, true)) {
    header('Location: ' . BACK);
    exit;
}

$db = db();

$st = $db->prepare(
    'SELECT c.hostel_id, c.status, c.user_id AS filer_id, cat.scope
       FROM complaints c JOIN categories cat ON cat.category_id = c.category_id
      WHERE c.complaint_id = ? AND c.deleted_at IS NULL'
);
$st->execute([$complaintId]);
$complaint = $st->fetch();

if (!$complaint) {
    header('Location: ' . BACK);
    exit;
}

// Staff only act on hostels they actually warden/caretake for — never trust the client for this.
$isStaffHere = false;
foreach ($user['roles'] as $r) {
    if (in_array($r['role'], ['warden', 'caretaker'], true) && (int)$r['hostel_id'] === (int)$complaint['hostel_id']) {
        $isStaffHere = true;
        break;
    }
}
if (!$isStaffHere) {
    UserSession::flash('Only a warden or caretaker of that hostel can update this complaint.');
    header('Location: ' . BACK);
    exit;
}

if ($newStatus !== $complaint['status']) {
    $db->beginTransaction();
    $db->prepare('UPDATE complaints SET status = ? WHERE complaint_id = ?')->execute([$newStatus, $complaintId]);
    $db->prepare(
        'INSERT INTO complaint_updates (complaint_id, changed_by, old_status, new_status, message)
         VALUES (?, ?, ?, ?, ?)'
    )->execute([$complaintId, $user['user_id'], $complaint['status'], $newStatus, null]);
    $db->commit();
    // Room complaints notify only the student who filed them (see dashboard.php's notifications
    // query); global complaints are already visible to the whole hostel in that same feed, so no
    // separate per-user notification is needed for those.
}

header('Location: ' . BACK);
