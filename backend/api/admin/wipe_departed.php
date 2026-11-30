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

$hostelId   = (int) ($input['hostel_id'] ?? 0);
$hostelCode = trim((string) ($input['hostel_code'] ?? ''));

$hostel = resolve_hostel($pdo, $hostelId, $hostelCode);
if ($hostel === null) {
    json_response(['error' => 'Valid hostel_id or hostel_code is required.'], 422);
}

assert_staff_hostel_access($pdo, (int) $user['user_id'], (int) $hostel['hostel_id']);

$stmt = $pdo->prepare('CALL wipe_departed_student_complaints(:hostel_code)');
$stmt->execute([':hostel_code' => $hostel['code']]);
$result = $stmt->fetch();
$stmt->closeCursor();

json_response([
    'ok'                 => true,
    'hostel_code'        => $hostel['code'],
    'complaints_deleted' => (int) ($result['complaints_deleted'] ?? 0),
]);
