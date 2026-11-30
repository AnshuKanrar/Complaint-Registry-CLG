<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$user   = require_login(true);
$userId = (int) $user['user_id'];

$statusLabels = [
    'unresolved'  => 'Pending',
    'in_progress' => 'In Progress',
    'finished'    => 'Done',
];

// 1. Status updates on complaints the user raised or upvoted (excluding user's own actions)
$updatesStmt = $pdo->prepare(
    'SELECT cu.update_id, c.complaint_id, c.title AS complaint_title,
            cu.old_status, cu.new_status, cu.message, cu.created_at,
            u.full_name AS actor_name
     FROM complaint_updates cu
     INNER JOIN complaints c ON c.complaint_id = cu.complaint_id
     INNER JOIN users u ON u.user_id = cu.changed_by
     WHERE cu.changed_by <> :uid1
       AND (
           c.user_id = :uid2
           OR EXISTS (
               SELECT 1 FROM complaint_supporters cs
               WHERE cs.complaint_id = c.complaint_id AND cs.user_id = :uid3
           )
       )
     ORDER BY cu.created_at DESC
     LIMIT 20'
);
$updatesStmt->execute([
    ':uid1' => $userId,
    ':uid2' => $userId,
    ':uid3' => $userId,
]);

$notifications = [];
foreach ($updatesStmt->fetchAll() as $row) {
    $oldLabel = $row['old_status'] !== null ? ($statusLabels[$row['old_status']] ?? $row['old_status']) : null;
    $newLabel = $statusLabels[$row['new_status']] ?? $row['new_status'];

    if ($oldLabel !== null && $oldLabel !== $newLabel) {
        $body = "Status updated from {$oldLabel} to {$newLabel} by {$row['actor_name']}.";
    } else {
        $body = "Update by {$row['actor_name']} ({$newLabel}).";
    }
    if (!empty($row['message'])) {
        $body .= ' "' . $row['message'] . '"';
    }

    $notifications[] = [
        'type'         => 'status_update',
        'complaint_id' => (int) $row['complaint_id'],
        'title'        => $row['complaint_title'],
        'body'         => $body,
        'created_at'   => $row['created_at'],
    ];
}

// 2. Aggregated "Me Too" upvotes on complaints raised by this user
$supportersStmt = $pdo->prepare(
    'SELECT c.complaint_id, c.title AS complaint_title, h.name AS hostel_name,
            COUNT(*) AS upvote_count, MAX(cs.created_at) AS latest_at
     FROM complaint_supporters cs
     INNER JOIN complaints c ON c.complaint_id = cs.complaint_id
     INNER JOIN hostels h ON h.hostel_id = c.hostel_id
     WHERE c.user_id = :uid1 AND cs.user_id <> :uid2
     GROUP BY c.complaint_id, c.title, h.name
     ORDER BY latest_at DESC
     LIMIT 10'
);
$supportersStmt->execute([
    ':uid1' => $userId,
    ':uid2' => $userId,
]);

foreach ($supportersStmt->fetchAll() as $row) {
    $cnt = (int) $row['upvote_count'];
    $notifications[] = [
        'type'         => 'upvote_summary',
        'complaint_id' => (int) $row['complaint_id'],
        'title'        => "+{$cnt} \"Me Too\" Upvote" . ($cnt === 1 ? '' : 's'),
        'body'         => "Students in {$row['hostel_name']} upvoted {$row['complaint_title']}.",
        'created_at'   => $row['latest_at'],
    ];
}

usort($notifications, static fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));
$notifications = array_slice($notifications, 0, 20);

json_response([
    'count'         => count($notifications),
    'notifications' => $notifications,
]);
