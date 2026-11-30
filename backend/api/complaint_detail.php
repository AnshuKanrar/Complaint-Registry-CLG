<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/_complaint_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$complaintId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($complaintId <= 0) {
    json_response(['error' => 'Invalid complaint id.'], 422);
}

$user     = current_user();
$viewerId = $user !== null ? (int) $user['user_id'] : 0;

$detailStmt = $pdo->prepare(
    'SELECT d.complaint_id, d.title, d.description, d.status, d.room_no,
            d.created_at, d.finished_at, d.hostel_id, d.hostel_name, d.hostel_code,
            d.category_id, d.category_name, d.scope, d.user_id, d.raised_by,
            d.supporter_count, d.proof_count,
            CASE WHEN cs.user_id IS NOT NULL THEN 1 ELSE 0 END AS upvoted_by_me
     FROM v_complaint_details d
     LEFT JOIN complaint_supporters cs
            ON cs.complaint_id = d.complaint_id AND cs.user_id = :viewer_id
     WHERE d.complaint_id = :complaint_id
     LIMIT 1'
);
$detailStmt->execute([
    ':viewer_id'    => $viewerId,
    ':complaint_id' => $complaintId,
]);
$complaintRow = $detailStmt->fetch();

if (!$complaintRow) {
    json_response(['error' => 'Complaint not found.'], 404);
}

$timelineStmt = $pdo->prepare(
    'SELECT complaint_id, update_id, old_status, new_status, message, created_at, changed_by_name
     FROM v_complaint_timeline
     WHERE complaint_id = :complaint_id
     ORDER BY created_at ASC, update_id ASC'
);
$timelineStmt->execute([':complaint_id' => $complaintId]);
$timeline = array_map(static fn (array $row): array => [
    'update_id'       => (int) $row['update_id'],
    'old_status'      => $row['old_status'],
    'new_status'      => $row['new_status'],
    'message'         => $row['message'],
    'created_at'      => $row['created_at'],
    'changed_by_name' => $row['changed_by_name'],
], $timelineStmt->fetchAll());

$proofs = [];
if ($user !== null) {
    $proofStmt = $pdo->prepare(
        'SELECT proof_id, complaint_id, user_id, file_name, uploaded_at
         FROM complaint_proofs
         WHERE complaint_id = :complaint_id
         ORDER BY proof_id ASC'
    );
    $proofStmt->execute([':complaint_id' => $complaintId]);
    $proofs = array_map(static fn (array $row): array => [
        'proof_id'    => (int) $row['proof_id'],
        'uploaded_at' => $row['uploaded_at'],
        'url'         => '../../backend/api/proof.php?proof_id=' . (int) $row['proof_id'],
    ], $proofStmt->fetchAll());
}

$hostelId        = (int) $complaintRow['hostel_id'];
$canUpdateStatus = user_can_access_hostel($hostelId, 'caretaker', 'warden', 'dsa', 'admin');

json_response([
    'complaint'         => format_complaint_row($complaintRow, 'Done'),
    'timeline'          => $timeline,
    'proofs'            => $proofs,
    'can_update_status' => $canUpdateStatus,
]);
