<?php
declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/_admin_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$user   = require_role(['warden', 'dsa', 'admin'], true);
$userId = (int) $user['user_id'];

$hostelId   = isset($_GET['hostel_id']) ? (int) $_GET['hostel_id'] : 0;
$hostelCode = trim((string) ($_GET['hostel_code'] ?? ''));

$allowedHostelIds = get_staff_accessible_hostel_ids($pdo, $userId);

$sql = 'SELECT hostel_id, hostel_name, hostel_code, unresolved, in_progress, finished, total
        FROM v_hostel_status_summary
        WHERE 1=1';
$params = [];

if ($hostelId > 0 || $hostelCode !== '') {
    $hostel = resolve_hostel($pdo, $hostelId, $hostelCode);
    if ($hostel === null) {
        json_response(['error' => 'Hostel not found.'], 404);
    }
    $targetId = (int) $hostel['hostel_id'];
    assert_staff_hostel_access($pdo, $userId, $targetId);
    $sql .= ' AND hostel_id = :hostel_id';
    $params[':hostel_id'] = $targetId;
} elseif ($allowedHostelIds !== null) {
    if ($allowedHostelIds === []) {
        json_response(['summary' => []]);
    }
    $placeholders = [];
    foreach ($allowedHostelIds as $idx => $hid) {
        $key = ':hid' . $idx;
        $placeholders[] = $key;
        $params[$key] = $hid;
    }
    $sql .= ' AND hostel_id IN (' . implode(', ', $placeholders) . ')';
}

$sql .= ' ORDER BY hostel_id ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$summary = array_map(static fn (array $row): array => [
    'hostel_id'   => (int) $row['hostel_id'],
    'hostel_name' => $row['hostel_name'],
    'hostel_code' => $row['hostel_code'],
    'unresolved'  => (int) $row['unresolved'],
    'in_progress' => (int) $row['in_progress'],
    'finished'    => (int) $row['finished'],
    'total'       => (int) $row['total'],
], $stmt->fetchAll());

json_response(['summary' => $summary]);
