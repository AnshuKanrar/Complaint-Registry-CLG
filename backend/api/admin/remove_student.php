<?php
declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/_admin_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$user = require_role(['warden', 'dsa', 'admin'], true);
require_csrf(true);

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$input = str_contains($contentType, 'application/json')
    ? (json_decode((string) file_get_contents('php://input'), true) ?: [])
    : $_POST;

$targetUserId = (int) ($input['user_id'] ?? 0);
$hostelId     = (int) ($input['hostel_id'] ?? 0);
$hostelCode   = trim((string) ($input['hostel_code'] ?? ''));
$deactivate   = !empty($input['deactivate']) ? 1 : 0;

if ($targetUserId <= 0) {
    json_response(['error' => 'Valid user_id is required.'], 422);
}

$hostel = resolve_hostel($pdo, $hostelId, $hostelCode);
if ($hostel === null) {
    json_response(['error' => 'Valid hostel_id or hostel_code is required.'], 422);
}

assert_staff_hostel_access($pdo, (int) $user['user_id'], (int) $hostel['hostel_id']);

$stmt = $pdo->prepare('CALL remove_student_from_hostel(:user_id, :hostel_code, :deactivate)');
$stmt->execute([
    ':user_id'     => $targetUserId,
    ':hostel_code' => $hostel['code'],
    ':deactivate'  => $deactivate,
]);
$stmt->closeCursor();

json_response([
    'ok'          => true,
    'user_id'     => $targetUserId,
    'hostel_code' => $hostel['code'],
    'deactivated' => $deactivate === 1,
]);
