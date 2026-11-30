<?php
// "Delete" one of the logged-in user's own complaints (Controller): POST complaint_id.
// This is a soft delete (sets deleted_at) — the row, its photo, upvotes and history all stay in
// the database as a record; it just stops showing up on the dashboard feed and in My Issues.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../session/UserSession.php';

const BACK = '../../screens/myIssues.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BACK);
    exit;
}

$user = UserSession::user();
if (!$user) {
    header('Location: ../../screens/dashboard.php#loginModal');
    exit;
}

$complaintId = (int)($_POST['complaint_id'] ?? 0);
if ($complaintId <= 0) {
    header('Location: ' . BACK);
    exit;
}

$db = db();

// Only the complaint's own author can delete it, only once, and only while it's still active —
// a finished complaint is part of the resolved record and can't be retracted.
$st = $db->prepare(
    "UPDATE complaints SET deleted_at = NOW()
      WHERE complaint_id = ? AND user_id = ? AND deleted_at IS NULL AND status <> 'finished'"
);
$st->execute([$complaintId, $user['user_id']]);

if ($st->rowCount()) {
    UserSession::flash('Complaint deleted.');
} else {
    $st = $db->prepare("SELECT status FROM complaints WHERE complaint_id = ? AND user_id = ?");
    $st->execute([$complaintId, $user['user_id']]);
    $status = $st->fetchColumn();
    UserSession::flash($status === 'finished' ? "Resolved complaints can't be deleted." : 'Complaint not found.');
}
header('Location: ' . BACK);
