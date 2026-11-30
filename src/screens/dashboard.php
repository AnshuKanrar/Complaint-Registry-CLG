<?php
// Serves dashboard.html (kept as plain HTML) with session state, login popup, and DB data injected.
require_once __DIR__ . '/../core/session/UserSession.php';
require_once __DIR__ . '/../core/backend/db.php';
require_once __DIR__ . '/../core/backend/helpers.php';

$user     = UserSession::user(); // null when logged out
$uid      = $user['user_id'] ?? 0;
$db       = db();
$q        = trim($_GET['q'] ?? '');
$hostelId = $user['student']['hostel_id'] ?? null;
$roomNo   = $user['student']['room_no'] ?? null;

// Hostels this user wardens/caretakes for (a staff member can manage more than one, see seed_staff.sql).
$staffHostelIds = array_values(array_unique(array_column(
    array_filter($user['roles'] ?? [], fn($r) => in_array($r['role'], ['warden', 'caretaker'], true) && $r['hostel_id']),
    'hostel_id'
)));
$isStaff = (bool)$staffHostelIds;

// Shared complaint query: hostel/category/filer, upvote count + whether the viewer already upvoted,
// and a severity score (recent + well-supported bubbles to the top; see section 2.8/4.5 of the DB docs).
// $scopeWhere is an extra SQL condition (with its own ? placeholders) narrowing room-vs-hostel-wide.
function fetchComplaints(PDO $db, int $uid, string $scopeWhere, array $scopeArgs, string $q): array
{
    $sql = 'SELECT c.complaint_id, c.title, c.status, c.created_at, c.priority_override, c.user_id AS filer_id, filer.full_name AS filer_name,
                   h.name AS hostel, cat.name AS category,
                   (SELECT COUNT(*) FROM complaint_supporters s WHERE s.complaint_id = c.complaint_id) AS votes,
                   EXISTS(SELECT 1 FROM complaint_supporters s WHERE s.complaint_id = c.complaint_id AND s.user_id = ?) AS voted,
                   (SELECT COUNT(*) FROM complaint_supporters s WHERE s.complaint_id = c.complaint_id)
                     - TIMESTAMPDIFF(HOUR, c.created_at, NOW()) / 24.0 AS severity_score
              FROM complaints c
              JOIN hostels h ON h.hostel_id = c.hostel_id
              JOIN categories cat ON cat.category_id = c.category_id
              JOIN users filer ON filer.user_id = c.user_id
             WHERE c.deleted_at IS NULL AND ' . $scopeWhere;
    $args = array_merge([$uid], $scopeArgs);
    if ($q !== '') {
        $sql .= ' AND (c.title LIKE ? OR h.name LIKE ? OR cat.name LIKE ?)';
        $like = '%' . $q . '%';
        array_push($args, $like, $like, $like);
    }
    $sql .= ' ORDER BY severity_score DESC';
    $st = $db->prepare($sql);
    $st->execute($args);
    return $st->fetchAll();
}

function renderComplaintList(array $rows, string $emptyMsg): string
{
    $html = '';
    foreach ($rows as $c) {
        [$cls, $label] = STATUS[$c['status']];
        $html .= '<li class="complaint-row theme-list-item px-4 py-3">'
            . '<div class="d-flex align-items-start gap-3">'
            . '<div class="d-flex align-items-center justify-content-center issue-icon font3" title="' . e($c['category']) . '">' . e(mb_strtoupper(mb_substr($c['category'], 0, 1))) . '</div>'
            . '<div class="complaint-info"><div class="fw-semibold complaint-title">' . e($c['title']) . '</div>'
            . '<small class="complaint-meta opacity-75"><span class="fw-semibold">' . e($c['hostel']) . '</span> &middot; ' . e($c['category']) . ' &middot; Filed ' . ago($c['created_at']) . '</small></div></div>'
            . '<div class="complaint-actions d-flex align-items-center gap-2">'
            . priorityPill(effectivePriority($c['priority_override'], $c['created_at']))
            . '<span class="status-pill ' . $cls . '">' . $label . '</span>'
            . '<form method="post" action="../core/backend/upvote.php" class="d-inline m-0">'
            . '<input type="hidden" name="complaint_id" value="' . (int)$c['complaint_id'] . '">'
            . '<button type="submit" class="btn-square-curved' . ($c['voted'] ? ' is-active' : '') . '" title="Upvote Me Too" aria-label="Upvote">👍</button>'
            . '</form>'
            . '<span class="font3 small fw-semibold">' . (int)$c['votes'] . '</span></div></li>';
    }
    return $html ?: '<li class="px-4 py-3 opacity-75">' . $emptyMsg . '</li>';
}

const PRIORITY_LABEL = ['low' => 'Low', 'mid' => 'Mid', 'high' => 'High'];

// Default priority from how long the complaint has sat open: <2 days = low, 2-4 = mid, 5+ = high.
// A warden/caretaker's priority_override (if set) always wins over this calculation.
function effectivePriority(?string $override, string $createdAt): string
{
    if ($override) return $override;
    $days = (time() - strtotime($createdAt)) / 86400;
    if ($days >= 5) return 'high';
    if ($days >= 2) return 'mid';
    return 'low';
}

function priorityPill(string $priority): string
{
    $cls = $priority === 'mid' ? 'medium' : $priority;
    return '<span class="severity-pill severity-' . $cls . '">' . PRIORITY_LABEL[$priority] . ' priority</span>';
}

// Warden/caretaker view: every active complaint in the hostel(s) they manage — no room restriction —
// with buttons to move it through Pending / In Progress / Finished and to set its priority.
function renderStaffComplaintList(array $rows, string $emptyMsg): string
{
    $html = '';
    foreach ($rows as $c) {
        [$cls, $label] = STATUS[$c['status']];
        $buttons = '';
        foreach (['unresolved', 'in_progress', 'finished'] as $s) {
            $isCurrent = $s === $c['status'];
            $buttons .= '<form method="post" action="../core/backend/complaint_status.php" class="d-inline m-0">'
                . '<input type="hidden" name="complaint_id" value="' . (int)$c['complaint_id'] . '">'
                . '<input type="hidden" name="new_status" value="' . $s . '">'
                . '<button type="submit" class="status-action-btn' . ($isCurrent ? ' is-current' : '') . '"'
                . ($isCurrent ? ' disabled' : '') . '>' . STATUS[$s][1] . '</button>'
                . '</form>';
        }

        $priority = effectivePriority($c['priority_override'], $c['created_at']);
        $priorityButtons = '';
        foreach (['low', 'mid', 'high'] as $p) {
            $isCurrent = $p === $priority;
            $priorityButtons .= '<form method="post" action="../core/backend/complaint_priority.php" class="d-inline m-0">'
                . '<input type="hidden" name="complaint_id" value="' . (int)$c['complaint_id'] . '">'
                . '<input type="hidden" name="priority" value="' . $p . '">'
                . '<button type="submit" class="status-action-btn' . ($isCurrent ? ' is-current' : '') . '"'
                . ($isCurrent ? ' disabled' : '') . '>' . PRIORITY_LABEL[$p] . '</button>'
                . '</form>';
        }

        $html .= '<li class="complaint-row theme-list-item px-4 py-3">'
            . '<div class="d-flex align-items-start gap-3">'
            . '<div class="d-flex align-items-center justify-content-center issue-icon font3" title="' . e($c['category']) . '">' . e(mb_strtoupper(mb_substr($c['category'], 0, 1))) . '</div>'
            . '<div class="complaint-info"><div class="fw-semibold complaint-title">' . e($c['title']) . '</div>'
            . '<small class="complaint-meta opacity-75"><span class="fw-semibold">' . e($c['hostel']) . '</span> &middot; ' . e($c['category'])
            . ' &middot; Filed by <span class="filed-by">' . e($c['filer_name']) . '</span> &middot; ' . ago($c['created_at']) . '</small></div></div>'
            . '<div class="complaint-actions d-flex flex-column gap-2">'
            . '<div class="d-flex align-items-center gap-2 flex-wrap"><span class="status-pill ' . $cls . '">' . $label . '</span>' . $buttons . '</div>'
            . '<div class="d-flex align-items-center gap-2 flex-wrap">' . priorityPill($priority) . $priorityButtons . '</div>'
            . '</div></li>';
    }
    return $html ?: '<li class="px-4 py-3 opacity-75">' . $emptyMsg . '</li>';
}

if ($isStaff) {
    // Staff bypass the room restriction entirely and only see currently-active complaints.
    $placeholders = implode(',', array_fill(0, count($staffHostelIds), '?'));
    $activeOnly   = "c.status IN ('unresolved', 'in_progress') AND c.hostel_id IN ($placeholders)";

    $leftTitle = 'Room Complaints (Active)';
    $leftRows  = fetchComplaints($db, $uid, "cat.scope = 'room' AND $activeOnly", $staffHostelIds, $q);
    $leftEmpty = 'No active room complaints' . ($q !== '' ? ' match "' . e($q) . '"' : '') . '.';

    $rightTitle = 'Hostel-Wide Complaints (Active)';
    $rightRows  = fetchComplaints($db, $uid, "cat.scope = 'global' AND $activeOnly", $staffHostelIds, $q);
    $rightEmpty = 'No active hostel-wide complaints' . ($q !== '' ? ' match "' . e($q) . '"' : '') . '.';
} else {
    // Left: issues about the viewer's own room (room-scoped categories), visible/upvotable only by
    // roommates — anyone who shares the same hostel + room number. See upvote.php for the server-side check.
    // Finished complaints drop off the feed here — My Issues is where the full history (with strikethrough) lives.
    $leftTitle = 'My Room\'s Issues';
    $leftRows  = ($hostelId && $roomNo)
        ? fetchComplaints($db, $uid, "cat.scope = 'room' AND c.status <> 'finished' AND c.hostel_id = ? AND c.room_no = ?", [$hostelId, $roomNo], $q)
        : [];
    $leftEmpty = ($hostelId && $roomNo)
        ? 'No room issues' . ($q !== '' ? ' match "' . e($q) . '"' : ' yet') . '.'
        : 'Login as a student to see your room\'s issues.';

    // Right: hostel-wide issues (global-scoped categories) for the viewer's own hostel — anybody can upvote.
    $rightTitle = 'Hostel-Wide Issues';
    $rightWhere = "cat.scope = 'global' AND c.status <> 'finished'" . ($hostelId ? ' AND c.hostel_id = ?' : '');
    $rightArgs  = $hostelId ? [$hostelId] : [];
    $rightRows  = fetchComplaints($db, $uid, $rightWhere, $rightArgs, $q);
    $rightEmpty = 'No hostel-wide issues' . ($q !== '' ? ' match "' . e($q) . '"' : ' yet') . '.';
}

// Notifications: a global (hostel-wide) complaint's update is broadcast to the whole hostel; a
// room complaint's update is private to the student who filed it — not the whole hostel.
$notifyHostelIds = $isStaff ? $staffHostelIds : ($hostelId ? [$hostelId] : []);
$notifs = '<div class="notif-item px-4 py-3 opacity-75">Login to see your notifications.</div>';
if ($user) {
    $notifs = '';
    $conds = ["(cat.scope = 'room' AND c.user_id = ?)"];
    $args  = [$uid];
    if ($notifyHostelIds) {
        $conds[] = "(cat.scope = 'global' AND c.hostel_id IN (" . implode(',', array_fill(0, count($notifyHostelIds), '?')) . '))';
        array_push($args, ...$notifyHostelIds);
    }
    $st = $db->prepare(
        'SELECT c.title, u.new_status, u.message, u.created_at
           FROM complaint_updates u
           JOIN complaints c ON c.complaint_id = u.complaint_id
           JOIN categories cat ON cat.category_id = c.category_id
          WHERE c.deleted_at IS NULL AND (' . implode(' OR ', $conds) . ')
          ORDER BY u.created_at DESC LIMIT 10'
    );
    $st->execute($args);
    foreach ($st->fetchAll() as $n) {
        $notifs .= '<div class="notif-item theme-list-item px-4 py-3"><div class="fw-semibold">' . e($n['title']) . '</div>'
            . '<div class="small opacity-75">' . e(STATUS[$n['new_status']][1] . ($n['message'] ? ' — ' . $n['message'] : '')) . '</div>'
            . '<small class="font3 opacity-75">' . ago($n['created_at']) . '</small></div>';
    }
    $notifs = $notifs ?: '<div class="notif-item px-4 py-3 opacity-75">No notifications yet.</div>';
}

// Category dropdown for the "Add Complaint" form: only categories this student's own hostel actually offers.
$categoryOptions = '<option value="">Choose a category…</option>';
if ($hostelId) {
    $st = $db->prepare(
        'SELECT cat.category_id, cat.name, cat.scope FROM hostel_categories hc
           JOIN categories cat ON cat.category_id = hc.category_id
          WHERE hc.hostel_id = ? AND cat.is_active = 1 ORDER BY cat.name'
    );
    $st->execute([$hostelId]);
    foreach ($st->fetchAll() as $cat) {
        $categoryOptions .= '<option value="' . (int)$cat['category_id'] . '">' . e($cat['name'])
            . ($cat['scope'] === 'room' ? ' (your room)' : ' (hostel-wide)') . '</option>';
    }
}

// Search suggestions (native <datalist>, no JS): every category + hostel name.
$searchSuggestions = '';
foreach ($db->query('SELECT name FROM categories WHERE is_active = 1')->fetchAll() as $r) {
    $searchSuggestions .= '<option value="' . e($r['name']) . '">';
}
foreach ($db->query('SELECT name FROM hostels')->fetchAll() as $r) {
    $searchSuggestions .= '<option value="' . e($r['name']) . '">';
}

$flash      = UserSession::takeFlash();
$loginFail  = $flash === 'login_failed';
$flashMsg   = $loginFail ? '' : (string)$flash; // 'login_failed' keeps its own hardcoded snackbar text
$body = 'theme-bg font2'
    . ($user ? ' is-logged-in' : '')
    . ($loginFail ? ' login-failed' : '')
    . ($flashMsg !== '' ? ' flash-msg' : '');

$loginFragment = str_replace('{{flash_msg}}', e($flashMsg), file_get_contents(__DIR__ . '/../ui/login/login.html'));

echo strtr(file_get_contents(__DIR__ . '/dashboard.html'), [
    '</head>'                        => '    <link rel="stylesheet" href="../ui/login/login.css?v=' . filemtime(__DIR__ . '/../ui/login/login.css') . '">' . "\n</head>",
    '<body class="theme-bg font2">'  => '<body class="' . $body . '">',
    'href="login.html"'              => 'href="#loginModal"',
    'href="profile.html"'            => 'href="profile.php"',
    'name=Student+User&'              => 'name=' . urlencode($user['full_name'] ?? 'Student User') . '&',
    '{{q}}'                          => e($q),
    '{{search_suggestions}}'          => $searchSuggestions,
    '{{category_options}}'            => $categoryOptions,
    '{{left_title}}'                 => e($leftTitle),
    '{{left_complaints}}'            => $isStaff ? renderStaffComplaintList($leftRows, $leftEmpty) : renderComplaintList($leftRows, $leftEmpty),
    '{{left_count}}'                 => 'Showing ' . count($leftRows) . ' of ' . count($leftRows) . ' results',
    '{{right_title}}'                => e($rightTitle),
    '{{right_complaints}}'           => $isStaff ? renderStaffComplaintList($rightRows, $rightEmpty) : renderComplaintList($rightRows, $rightEmpty),
    '{{right_count}}'                => 'Showing ' . count($rightRows) . ' of ' . count($rightRows) . ' results',
    '{{notifications}}'              => $notifs,
    '</body>'                        => $loginFragment . "\n</body>",
]);
