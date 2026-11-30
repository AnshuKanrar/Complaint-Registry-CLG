<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$user = require_login(true);
require_csrf(true);

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$input = str_contains($contentType, 'application/json')
    ? (json_decode((string) file_get_contents('php://input'), true) ?: [])
    : $_POST;

$complaintId = (int) ($input['complaint_id'] ?? 0);
if ($complaintId <= 0) {
    json_response(['error' => 'Invalid complaint_id.'], 422);
}

$existsStmt = $pdo->prepare('SELECT 1 FROM complaints WHERE complaint_id = :cid LIMIT 1');
$existsStmt->execute([':cid' => $complaintId]);
if (!$existsStmt->fetch()) {
    json_response(['error' => 'Complaint not found.'], 404);
}

$userId = (int) $user['user_id'];

$pdo->beginTransaction();
try {
    $checkStmt = $pdo->prepare(
        'SELECT 1 FROM complaint_supporters
         WHERE complaint_id = :cid AND user_id = :uid
         LIMIT 1'
    );
    $checkStmt->execute([':cid' => $complaintId, ':uid' => $userId]);

    if ($checkStmt->fetch()) {
        $delStmt = $pdo->prepare(
            'DELETE FROM complaint_supporters
             WHERE complaint_id = :cid AND user_id = :uid'
        );
        $delStmt->execute([':cid' => $complaintId, ':uid' => $userId]);
        $upvoted = false;
    } else {
        $insStmt = $pdo->prepare(
            'INSERT INTO complaint_supporters (complaint_id, user_id)
             VALUES (:cid, :uid)'
        );
        $insStmt->execute([':cid' => $complaintId, ':uid' => $userId]);
        $upvoted = true;
    }

    $countStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM complaint_supporters WHERE complaint_id = :cid'
    );
    $countStmt->execute([':cid' => $complaintId]);
    $supporterCount = (int) $countStmt->fetchColumn();

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

json_response([
    'ok'              => true,
    'complaint_id'    => $complaintId,
    'upvoted'         => $upvoted,
    'supporter_count' => $supporterCount,
]);
