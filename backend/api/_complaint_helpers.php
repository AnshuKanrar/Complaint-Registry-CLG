<?php
declare(strict_types=1);

/**
 * Map a search keyword to an internal complaints.status enum value when applicable.
 */
function resolve_status_search_alias(string $query): ?string
{
    $qLower = strtolower(trim($query));
    if ($qLower === '') {
        return null;
    }

    if (str_contains('pending', $qLower) || str_contains('unresolved', $qLower)) {
        return 'unresolved';
    }
    if (str_contains('in progress', $qLower) || str_contains('progress', $qLower)) {
        return 'in_progress';
    }
    if (str_contains('done', $qLower) || str_contains('resolved', $qLower) || str_contains('finished', $qLower)) {
        return 'finished';
    }

    return null;
}

/**
 * Format a v_complaint_details row into a consistent JSON structure.
 */
function format_complaint_row(array $row, string $finishedLabel = 'Done'): array
{
    $dbStatus = (string) $row['status'];
    $statusLabels = [
        'unresolved'  => 'Pending',
        'in_progress' => 'In Progress',
        'finished'    => $finishedLabel,
    ];

    $id = (int) $row['complaint_id'];

    return [
        'complaint_id'    => $id,
        'code'            => sprintf('#CMP-%04d', $id),
        'title'           => $row['title'],
        'description'     => $row['description'],
        'status'          => $dbStatus,
        'status_label'    => $statusLabels[$dbStatus] ?? $dbStatus,
        'room_no'         => $row['room_no'],
        'created_at'      => $row['created_at'],
        'finished_at'     => $row['finished_at'],
        'hostel_id'       => (int) $row['hostel_id'],
        'hostel_name'     => $row['hostel_name'],
        'hostel_code'     => $row['hostel_code'],
        'category_id'     => (int) $row['category_id'],
        'category_name'   => $row['category_name'],
        'scope'           => $row['scope'],
        'user_id'         => (int) $row['user_id'],
        'raised_by'       => $row['raised_by'],
        'supporter_count' => (int) $row['supporter_count'],
        'proof_count'     => (int) $row['proof_count'],
        'upvoted_by_me'   => isset($row['upvoted_by_me']) && (int) $row['upvoted_by_me'] === 1,
    ];
}
