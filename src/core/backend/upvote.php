<?php
// Toggle "Me Too" support on a complaint (Controller): POST complaint_id.
// Global (hostel-wide) complaints: anybody can upvote.
// Room-specific complaints: only roommates (same hostel + room number) can upvote.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../session/UserSession.php';

const BACK = '../../screens/dashboard.php';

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
if ($complaintId <= 0) {
    header('Location: ' . BACK);
    exit;
}

$db = db();

$del = $db->prepare('DELETE FROM complaint_supporters WHERE complaint_id = ? AND user_id = ?');
$del->execute([$complaintId, $user['user_id']]);

if ($del->rowCount() === 0) { // wasn't supported yet -> try to add it
    $st = $db->prepare(
        'SELECT cat.scope, c.hostel_id, c.room_no
           FROM complaints c JOIN categories cat ON cat.category_id = c.category_id
          WHERE c.complaint_id = ?'
    );
    $st->execute([$complaintId]);
    $complaint = $st->fetch();

    $isRoommate = $complaint
        && $user['student']['hostel_id'] == $complaint['hostel_id']
        && $user['student']['room_no'] == $complaint['room_no'];

    if ($complaint && ($complaint['scope'] !== 'room' || $isRoommate)) {
        try {
            $db->prepare('INSERT INTO complaint_supporters (complaint_id, user_id) VALUES (?, ?)')
                ->execute([$complaintId, $user['user_id']]);
        } catch (PDOException $e) {
            if ((int)$e->errorInfo[1] !== 1062) throw $e; // 1062 = already supported (race), ignore
        }
    } else {
        UserSession::flash('Only roommates can upvote a room-specific issue.');
    }
}

header('Location: ' . BACK);
