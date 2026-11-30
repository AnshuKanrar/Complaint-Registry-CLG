<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$hostelFilter = isset($_GET['hostel_id']) ? (int) $_GET['hostel_id'] : 0;

$hostelStmt = $pdo->prepare(
    'SELECT hostel_id, name, code
     FROM hostels
     ORDER BY hostel_id ASC'
);
$hostelStmt->execute();
$hostels = array_map(static fn (array $row): array => [
    'hostel_id' => (int) $row['hostel_id'],
    'name'      => $row['name'],
    'code'      => $row['code'],
], $hostelStmt->fetchAll());

if ($hostelFilter > 0) {
    $catStmt = $pdo->prepare(
        'SELECT c.category_id, c.name, c.scope, hc.hostel_id
         FROM categories c
         INNER JOIN hostel_categories hc ON hc.category_id = c.category_id
         WHERE c.is_active = 1 AND hc.hostel_id = :hostel_id
         ORDER BY c.category_id ASC'
    );
    $catStmt->execute([':hostel_id' => $hostelFilter]);
} else {
    $catStmt = $pdo->prepare(
        'SELECT c.category_id, c.name, c.scope, hc.hostel_id
         FROM categories c
         INNER JOIN hostel_categories hc ON hc.category_id = c.category_id
         WHERE c.is_active = 1
         ORDER BY c.category_id ASC, hc.hostel_id ASC'
    );
    $catStmt->execute();
}

$categoriesById = [];
foreach ($catStmt->fetchAll() as $row) {
    $catId = (int) $row['category_id'];
    if (!isset($categoriesById[$catId])) {
        $categoriesById[$catId] = [
            'category_id' => $catId,
            'name'        => $row['name'],
            'scope'       => $row['scope'],
            'hostel_ids'  => [],
        ];
    }
    $categoriesById[$catId]['hostel_ids'][] = (int) $row['hostel_id'];
}

json_response([
    'hostels'    => $hostels,
    'categories' => array_values($categoriesById),
]);
