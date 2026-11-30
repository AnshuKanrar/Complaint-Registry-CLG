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
$q          = trim((string) ($_GET['q'] ?? ''));

$studentViewMap = [
    'H1' => 'v_students_h1',
    'H3' => 'v_students_h3',
    'H4' => 'v_students_h4',
    'MS' => 'v_students_ms',
    'N1' => 'v_students_n1',
    'P1' => 'v_students_p1',
    'P2' => 'v_students_p2',
];

$allowedHostelIds = get_staff_accessible_hostel_ids($pdo, $userId);
$targetHostel     = null;

if ($hostelId > 0 || $hostelCode !== '') {
    $targetHostel = resolve_hostel($pdo, $hostelId, $hostelCode);
    if ($targetHostel === null) {
        json_response(['error' => 'Hostel not found.'], 404);
    }
    assert_staff_hostel_access($pdo, $userId, (int) $targetHostel['hostel_id']);
} elseif ($allowedHostelIds !== null && count($allowedHostelIds) === 1) {
    $targetHostel = resolve_hostel($pdo, $allowedHostelIds[0], '');
}

$params = [];

if ($targetHostel !== null && isset($studentViewMap[$targetHostel['code']])) {
    $viewName = $studentViewMap[$targetHostel['code']];
    $sql = "SELECT v.user_id, v.full_name, v.email, v.phone, v.roll_no, v.branch,
                   v.admission_year, v.room_no,
                   :h_id AS hostel_id, :h_name AS hostel_name, :h_code AS hostel_code
            FROM `{$viewName}` v
            WHERE 1=1";
    $params[':h_id']   = (int) $targetHostel['hostel_id'];
    $params[':h_name'] = $targetHostel['name'];
    $params[':h_code'] = $targetHostel['code'];
    $prefix = 'v';
} else {
    $sql = 'SELECT u.user_id, u.full_name, u.email, u.phone, sp.roll_no, sp.branch,
                   sp.admission_year, sp.room_no,
                   h.hostel_id, h.name AS hostel_name, h.code AS hostel_code
            FROM student_profiles sp
            INNER JOIN users u ON u.user_id = sp.user_id
            LEFT JOIN hostels h ON h.hostel_id = sp.hostel_id
            WHERE 1=1';

    if ($targetHostel !== null) {
        $sql .= ' AND sp.hostel_id = :hostel_id';
        $params[':hostel_id'] = (int) $targetHostel['hostel_id'];
    } elseif ($allowedHostelIds !== null) {
        if ($allowedHostelIds === []) {
            json_response(['total' => 0, 'students' => []]);
        }
        $placeholders = [];
        foreach ($allowedHostelIds as $idx => $hid) {
            $key = ':hid' . $idx;
            $placeholders[] = $key;
            $params[$key] = $hid;
        }
        $sql .= ' AND sp.hostel_id IN (' . implode(', ', $placeholders) . ')';
    }
    $prefix = 'u';
}

if ($q !== '') {
    $like = '%' . $q . '%';
    if ($prefix === 'v') {
        $sql .= ' AND (v.full_name LIKE :q1 OR v.email LIKE :q2 OR v.roll_no LIKE :q3 OR COALESCE(v.branch, "") LIKE :q4 OR COALESCE(v.room_no, "") LIKE :q5)';
    } else {
        $sql .= ' AND (u.full_name LIKE :q1 OR u.email LIKE :q2 OR sp.roll_no LIKE :q3 OR COALESCE(sp.branch, "") LIKE :q4 OR COALESCE(sp.room_no, "") LIKE :q5)';
    }
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
    $params[':q5'] = $like;
}

$sql .= $prefix === 'v' ? ' ORDER BY v.room_no ASC, v.roll_no ASC' : ' ORDER BY sp.hostel_id ASC, sp.room_no ASC, sp.roll_no ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$students = array_map(static fn (array $row): array => [
    'user_id'        => (int) $row['user_id'],
    'full_name'      => $row['full_name'],
    'email'          => $row['email'],
    'phone'          => $row['phone'],
    'roll_no'        => $row['roll_no'],
    'branch'         => $row['branch'],
    'admission_year' => $row['admission_year'] !== null ? (int) $row['admission_year'] : null,
    'room_no'        => $row['room_no'],
    'hostel_id'      => $row['hostel_id'] !== null ? (int) $row['hostel_id'] : null,
    'hostel_name'    => $row['hostel_name'],
    'hostel_code'    => $row['hostel_code'],
], $stmt->fetchAll());

json_response([
    'total'    => count($students),
    'students' => $students,
]);
