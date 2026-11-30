<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/_complaint_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$user = require_login(true);
require_csrf(true);

$hostelId    = (int) ($_POST['hostel_id'] ?? 0);
$categoryId  = (int) ($_POST['category_id'] ?? 0);
$roomNo      = trim((string) ($_POST['room_no'] ?? ''));
$title       = trim((string) ($_POST['title'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));

if ($hostelId <= 0) {
    json_response(['error' => 'Please select a hostel.'], 422);
}
if ($categoryId <= 0) {
    json_response(['error' => 'Please select a category.'], 422);
}
if ($title === '' || mb_strlen($title) > 150) {
    json_response(['error' => 'Title is required (max 150 characters).'], 422);
}
if ($description === '' || mb_strlen($description) > 5000) {
    json_response(['error' => 'Description is required (max 5000 characters).'], 422);
}
if ($roomNo !== '' && mb_strlen($roomNo) > 10) {
    json_response(['error' => 'Room number must be 10 characters or fewer.'], 422);
}

// Validate proof file upload
if (!isset($_FILES['proof']) || !is_array($_FILES['proof'])) {
    json_response(['error' => 'Proof image is required.'], 422);
}

$file = $_FILES['proof'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $msg = match ($file['error'] ?? UPLOAD_ERR_NO_FILE) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Proof image exceeds the allowed file size limit.',
        UPLOAD_ERR_NO_FILE                        => 'Please attach a JPEG or PNG proof image.',
        default                                   => 'File upload failed. Please try again.',
    };
    json_response(['error' => $msg], 422);
}

$tmpPath  = (string) ($file['tmp_name'] ?? '');
$fileSize = (int) ($file['size'] ?? 0);
$maxBytes = 5 * 1024 * 1024; // 5 MB

if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
    json_response(['error' => 'Invalid file upload.'], 422);
}
if ($fileSize <= 0 || $fileSize > $maxBytes) {
    json_response(['error' => 'Proof image must be between 1 byte and 5 MB.'], 422);
}

$finfo    = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($tmpPath) ?: '';
$allowed  = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
];

if (!isset($allowed[$mimeType])) {
    json_response(['error' => 'Only JPEG and PNG proof images are allowed.'], 422);
}

$uploadsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
if (!is_dir($uploadsDir) && !mkdir($uploadsDir, 0755, true) && !is_dir($uploadsDir)) {
    json_response(['error' => 'Server upload directory is unavailable.'], 500);
}

$storedFileName = bin2hex(random_bytes(16)) . '.' . $allowed[$mimeType];
$destPath       = $uploadsDir . DIRECTORY_SEPARATOR . $storedFileName;

if (!move_uploaded_file($tmpPath, $destPath)) {
    json_response(['error' => 'Failed to save uploaded proof image.'], 500);
}

try {
    $pdo->beginTransaction();

    $insertComplaint = $pdo->prepare(
        'INSERT INTO complaints (hostel_id, category_id, user_id, room_no, title, description)
         VALUES (:hostel_id, :category_id, :user_id, :room_no, :title, :description)'
    );
    $insertComplaint->execute([
        ':hostel_id'   => $hostelId,
        ':category_id' => $categoryId,
        ':user_id'     => (int) $user['user_id'],
        ':room_no'     => $roomNo !== '' ? $roomNo : null,
        ':title'       => $title,
        ':description' => $description,
    ]);

    $complaintId = (int) $pdo->lastInsertId();

    $insertProof = $pdo->prepare(
        'INSERT INTO complaint_proofs (complaint_id, user_id, file_name)
         VALUES (:complaint_id, :user_id, :file_name)'
    );
    $insertProof->execute([
        ':complaint_id' => $complaintId,
        ':user_id'      => (int) $user['user_id'],
        ':file_name'    => $storedFileName,
    ]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (is_file($destPath)) {
        @unlink($destPath);
    }

    $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
    if ($sqlState === '45000') {
        $triggerMsg = (string) ($e->errorInfo[2] ?? 'Complaint violates hostel or category rules.');
        json_response(['error' => $triggerMsg], 422);
    }

    throw $e;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (is_file($destPath)) {
        @unlink($destPath);
    }
    throw $e;
}

$detailStmt = $pdo->prepare(
    'SELECT complaint_id, title, description, status, room_no, created_at, finished_at,
            hostel_id, hostel_name, hostel_code, category_id, category_name, scope,
            user_id, raised_by, supporter_count, proof_count
     FROM v_complaint_details
     WHERE complaint_id = :complaint_id
     LIMIT 1'
);
$detailStmt->execute([':complaint_id' => $complaintId]);
$row = $detailStmt->fetch();

json_response([
    'ok'        => true,
    'complaint' => $row ? format_complaint_row($row, 'Done') : null,
], 201);
