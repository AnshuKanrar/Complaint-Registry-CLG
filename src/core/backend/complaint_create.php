<?php
// File a complaint (Controller): POST title (required) + category + optional description/photo.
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

// Hostel comes from the student's own record, never from the form — a user can't file into a hostel they're not in.
$hostelId = $user['student']['hostel_id'] ?? null;
if (!$hostelId) {
    UserSession::flash('Only students currently assigned to a hostel can file a complaint.');
    header('Location: ' . BACK);
    exit;
}

$title       = trim($_POST['title'] ?? '');
$categoryId  = (int)($_POST['category_id'] ?? 0);
$description = trim($_POST['description'] ?? '') ?: null;
$roomNo      = $user['student']['room_no'] ?? null; // already on file from login, never re-typed

if ($title === '' || $categoryId <= 0) {
    UserSession::flash('Title and category are required.');
    header('Location: ' . BACK . '#addComplaintModal');
    exit;
}

$db = db();

// The chosen category must actually belong to this student's hostel (same rule the DB trigger enforces).
$st = $db->prepare('SELECT 1 FROM hostel_categories WHERE hostel_id = ? AND category_id = ?');
$st->execute([$hostelId, $categoryId]);
if (!$st->fetch()) {
    UserSession::flash('That category is not offered by your hostel.');
    header('Location: ' . BACK . '#addComplaintModal');
    exit;
}

try {
    $db->beginTransaction();

    $st = $db->prepare(
        'INSERT INTO complaints (hostel_id, category_id, user_id, room_no, title, description)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $st->execute([$hostelId, $categoryId, $user['user_id'], $roomNo, $title, $description]);
    $complaintId = (int)$db->lastInsertId();

    // Optional proof photo: image only, random filename, original name never trusted or stored.
    if (!empty($_FILES['proof']['tmp_name']) && $_FILES['proof']['error'] === UPLOAD_ERR_OK) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $_FILES['proof']['tmp_name']);
        finfo_close($finfo);

        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
        if ($ext === null || $_FILES['proof']['size'] > 5 * 1024 * 1024) {
            throw new RuntimeException('Proof must be a JPEG, PNG or WebP image under 5MB.');
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destDir  = __DIR__ . '/../../uploads/complaints';
        if (!move_uploaded_file($_FILES['proof']['tmp_name'], $destDir . '/' . $fileName)) {
            throw new RuntimeException('Could not save the uploaded photo.');
        }

        $db->prepare('INSERT INTO complaint_proofs (complaint_id, user_id, file_name) VALUES (?, ?, ?)')
            ->execute([$complaintId, $user['user_id'], $fileName]);
    }

    $db->commit();
    UserSession::flash('Complaint filed.');
} catch (PDOException $e) {
    $db->rollBack();
    // SQLSTATE 45000 = check_complaint_validity trigger (e.g. room number missing for a room-scoped category).
    $msg = $e->getCode() === '45000' ? $e->errorInfo[2] : 'Could not file the complaint.';
    UserSession::flash($msg);
} catch (RuntimeException $e) {
    $db->rollBack();
    UserSession::flash($e->getMessage());
}

header('Location: ' . BACK);
