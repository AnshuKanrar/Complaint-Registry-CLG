<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/_complaint_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$user   = require_login(true);
$userId = (int) $_SESSION['user_id'];
$q      = trim((string) ($_GET['q'] ?? ''));

$sql = 'SELECT complaint_id, title, description, status, room_no, created_at, finished_at,
               hostel_id, hostel_name, hostel_code, category_id, category_name, scope,
               user_id, raised_by, supporter_count, proof_count
        FROM v_complaint_details
        WHERE user_id = :user_id';

$params = [':user_id' => $userId];

if ($q !== '') {
    $like        = '%' . $q . '%';
    $statusAlias = resolve_status_search_alias($q);

    $sql .= ' AND (
        title LIKE :q1
        OR description LIKE :q2
        OR category_name LIKE :q3
        OR hostel_name LIKE :q4
        OR COALESCE(room_no, "") LIKE :q5
        OR status LIKE :q6';

    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
    $params[':q5'] = $like;
    $params[':q6'] = $like;

    if ($statusAlias !== null) {
        $sql .= ' OR status = :q_status_alias';
        $params[':q_status_alias'] = $statusAlias;
    }

    $sql .= ')';
}

$sql .= ' ORDER BY created_at DESC, complaint_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$issues = array_map(
    static fn (array $row): array => format_complaint_row($row, 'Resolved'),
    $stmt->fetchAll()
);

json_response([
    'total'  => count($issues),
    'issues' => $issues,
]);
