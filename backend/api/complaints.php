<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/_complaint_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$q        = trim((string) ($_GET['q'] ?? ''));
$hostelId = isset($_GET['hostel_id']) ? (int) $_GET['hostel_id'] : 0;
$status   = trim((string) ($_GET['status'] ?? ''));

$user     = current_user();
$viewerId = $user !== null ? (int) $user['user_id'] : 0;

$sql = 'SELECT d.complaint_id, d.title, d.description, d.status, d.room_no,
               d.created_at, d.finished_at, d.hostel_id, d.hostel_name, d.hostel_code,
               d.category_id, d.category_name, d.scope, d.user_id, d.raised_by,
               d.supporter_count, d.proof_count,
               CASE WHEN cs.user_id IS NOT NULL THEN 1 ELSE 0 END AS upvoted_by_me
        FROM v_complaint_details d
        LEFT JOIN complaint_supporters cs
               ON cs.complaint_id = d.complaint_id AND cs.user_id = :viewer_id
        WHERE 1=1';

$params = [':viewer_id' => $viewerId];

if ($hostelId > 0) {
    $sql .= ' AND d.hostel_id = :hostel_id';
    $params[':hostel_id'] = $hostelId;
}

if (in_array($status, ['unresolved', 'in_progress', 'finished'], true)) {
    $sql .= ' AND d.status = :status';
    $params[':status'] = $status;
}

if ($q !== '') {
    $like        = '%' . $q . '%';
    $statusAlias = resolve_status_search_alias($q);

    $sql .= ' AND (
        d.title LIKE :q1
        OR d.description LIKE :q2
        OR d.hostel_name LIKE :q3
        OR d.hostel_code LIKE :q4
        OR d.category_name LIKE :q5
        OR COALESCE(d.room_no, "") LIKE :q6
        OR d.status LIKE :q7';

    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
    $params[':q5'] = $like;
    $params[':q6'] = $like;
    $params[':q7'] = $like;

    if ($statusAlias !== null) {
        $sql .= ' OR d.status = :q_status_alias';
        $params[':q_status_alias'] = $statusAlias;
    }

    $sql .= ')';
}

$sql .= ' ORDER BY d.created_at DESC, d.complaint_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$complaints = array_map(
    static fn (array $row): array => format_complaint_row($row, 'Done'),
    $stmt->fetchAll()
);

json_response([
    'total'      => count($complaints),
    'complaints' => $complaints,
]);
