<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/_complaint_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$user = require_role(['caretaker', 'warden', 'dsa', 'admin'], true);
require_csrf(true);

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$input = str_contains($contentType, 'application/json')
    ? (json_decode((string) file_get_contents('php://input'), true) ?: [])
    : $_POST;

$complaintId = (int) ($input['complaint_id'] ?? 0);
$newStatus   = trim((string) ($input['status'] ?? ''));
$message     = trim((string) ($input['message'] ?? ''));

if ($complaintId <= 0) {
    json_response(['error' => 'Invalid complaint_id.'], 422);
}
if (!in_array($newStatus, ['unresolved', 'in_progress', 'finished'], true)) {
    json_response(['error' => 'Invalid status value.'], 422);
}
if (mb_strlen($message) > 500) {
    json_response(['error' => 'Remark message must be 500 characters or fewer.'], 422);
}

/**
 * Verify staff hostel ownership against user_roles in database.
 */
function staff_owns_complaint_hostel(PDO $pdo, int $userId, int $hostelId): bool
{
    $stmt = $pdo->prepare(
        "SELECT role, hostel_id
         FROM user_roles
         WHERE user_id = :user_id
           AND role IN ('caretaker', 'warden', 'dsa', 'admin')"
    );
    $stmt->execute([':user_id' => $userId]);

    foreach ($stmt->fetchAll() as $r) {
        $role      = (string) $r['role'];
        $roleHId   = $r['hostel_id'] !== null ? (int) $r['hostel_id'] : null;

        if (in_array($role, ['admin', 'dsa'], true) && ($roleHId === null || $roleHId === $hostelId)) {
            return true;
        }
        if (in_array($role, ['caretaker', 'warden'], true) && $roleHId === $hostelId) {
            return true;
        }
    }

    return false;
}

try {
    $pdo->beginTransaction();

    $lockStmt = $pdo->prepare(
        'SELECT complaint_id, hostel_id, status
         FROM complaints
         WHERE complaint_id = :complaint_id
         FOR UPDATE'
    );
    $lockStmt->execute([':complaint_id' => $complaintId]);
    $complaint = $lockStmt->fetch();

    if (!$complaint) {
        $pdo->rollBack();
        json_response(['error' => 'Complaint not found.'], 404);
    }

    $hostelId  = (int) $complaint['hostel_id'];
    $oldStatus = (string) $complaint['status'];
    $staffId   = (int) $user['user_id'];

    if (!staff_owns_complaint_hostel($pdo, $staffId, $hostelId)) {
        $pdo->rollBack();
        json_response(['error' => 'Forbidden: you do not manage this hostel.'], 403);
    }

    if ($oldStatus === $newStatus && $message === '') {
        $pdo->rollBack();
        json_response(['error' => 'Status is unchanged and no remark was provided.'], 422);
    }

    if ($oldStatus !== $newStatus) {
        // Trigger set_finish_time automatically sets or clears finished_at
        $updStmt = $pdo->prepare(
            'UPDATE complaints SET status = :status WHERE complaint_id = :complaint_id'
        );
        $updStmt->execute([
            ':status'       => $newStatus,
            ':complaint_id' => $complaintId,
        ]);
    }

    $logStmt = $pdo->prepare(
        'INSERT INTO complaint_updates (complaint_id, changed_by, old_status, new_status, message)
         VALUES (:complaint_id, :changed_by, :old_status, :new_status, :message)'
    );
    $logStmt->execute([
        ':complaint_id' => $complaintId,
        ':changed_by'   => $staffId,
        ':old_status'   => $oldStatus,
        ':new_status'   => $newStatus,
        ':message'      => $message !== '' ? $message : null,
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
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
$updatedRow = $detailStmt->fetch();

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

json_response([
    'ok'        => true,
    'complaint' => $updatedRow ? format_complaint_row($updatedRow, 'Done') : null,
    'timeline'  => $timeline,
]);
