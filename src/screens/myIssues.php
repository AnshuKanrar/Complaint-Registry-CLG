<?php
// Serves myIssues.html with the logged-in user's own complaints filled into {{placeholders}}.
require_once __DIR__ . '/../core/session/UserSession.php';
require_once __DIR__ . '/../core/backend/db.php';
require_once __DIR__ . '/../core/backend/helpers.php';

$user = UserSession::user();
if (!$user) { // must be logged in -> back to dashboard with the login popup open
    header('Location: dashboard.php#loginModal');
    exit;
}

$badge = [
    'unresolved'  => ['status-pending',  'Pending'],
    'in_progress' => ['status-progress', 'In Progress'],
    'finished'    => ['status-resolved', 'Resolved'],
];

// Timeline log (complaint_updates, the DB docs' "history log" table) for every complaint below,
// grouped by complaint so each card can show its own log of status changes.
$timelineByComplaint = [];
$ids = array_column($user['complaints'], 'complaint_id');
if ($ids) {
    $db = db();
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $st = $db->prepare(
        "SELECT u.complaint_id, u.old_status, u.new_status, u.message, u.created_at, usr.full_name AS changed_by_name
           FROM complaint_updates u JOIN users usr ON usr.user_id = u.changed_by
          WHERE u.complaint_id IN ($placeholders)
          ORDER BY u.created_at ASC, u.update_id ASC"
    );
    $st->execute($ids);
    foreach ($st->fetchAll() as $row) {
        $timelineByComplaint[$row['complaint_id']][] = $row;
    }
}

$issues = '';
foreach ($user['complaints'] as $c) {
    [$cls, $label] = $badge[$c['status']];
    $finishedCls = $c['status'] === 'finished' ? ' is-finished' : '';
    $footer = 'Filed on: ' . e(date('d M Y', strtotime($c['created_at']))) . ' &middot; Location: ' . e($c['hostel'])
        . ($c['room_no'] ? ' · Room ' . e($c['room_no']) : '');
    if ($c['finished_at']) {
        $footer .= ' &middot; Resolved on: ' . e(date('d M Y', strtotime($c['finished_at'])));
    }

    // "Active complaints can be deleted" — once a complaint is finished it's part of the resolved
    // record and the Delete button goes away (complaint_delete.php enforces this too, server-side).
    $deleteForm = $c['status'] === 'finished'
        ? '<span class="font3 opacity-75">Resolved — can\'t be deleted</span>'
        : '<form method="post" action="../core/backend/complaint_delete.php" class="m-0"'
            . ' onsubmit="return confirm(\'Delete this complaint? This cannot be undone.\')">'
            . '<input type="hidden" name="complaint_id" value="' . (int)$c['complaint_id'] . '">'
            . '<button type="submit" class="btn-rect-curved btn-delete">Delete</button>'
            . '</form>';

    $timeline = '';
    foreach ($timelineByComplaint[$c['complaint_id']] ?? [] as $t) {
        $timeline .= '<li>'
            . '<span class="fw-semibold">' . e(STATUS[$t['new_status']][1]) . '</span>'
            . ($t['message'] ? ' — ' . e($t['message']) : '')
            . ' <span class="opacity-75">(' . e($t['changed_by_name']) . ', ' . ago($t['created_at']) . ')</span>'
            . '</li>';
    }
    $timelineHtml = $timeline ? '<ul class="issue-timeline font3">' . $timeline . '</ul>' : '';

    $issues .= '<article class="issue-card theme-list">'
        . '<div class="issue-top-row">'
        . '<div class="issue-meta font3"><span>#CMP-' . (int)$c['complaint_id'] . '</span><span>&bull;</span>'
        . '<span class="category-tag">' . e($c['category']) . '</span></div>'
        . '<span class="status-badge ' . $cls . ' font3">' . $label . '</span>'
        . '</div>'
        . '<h2 class="issue-title font1' . $finishedCls . '">' . e($c['title']) . '</h2>'
        . ($c['description'] ? '<p class="issue-description">' . nl2br(e($c['description'])) . '</p>' : '')
        . $timelineHtml
        . '<div class="issue-footer font3"><span>' . $footer . '</span>' . $deleteForm . '</div>'
        . '</article>';
}
if (!$issues) {
    $issues = '<p class="opacity-75">You haven\'t filed any complaints yet.</p>';
}

$flash     = UserSession::takeFlash();
$flashHtml = $flash ? '<div class="theme-list flash-banner font3">' . e($flash) . '</div>' : '';

echo strtr(file_get_contents(__DIR__ . '/myIssues.html'), [
    '{{count}}'  => count($user['complaints']),
    '{{issues}}' => $issues,
    '{{flash}}'  => $flashHtml,
]);
