<?php
// Serves dashboard.html (kept as plain HTML) with session state, login popup, and DB data injected.
require __DIR__ . '/../core/session/UserSession.php';
require __DIR__ . '/../core/backend/db.php';

$user = UserSession::user(); // null when logged out
$uid  = $user['user_id'] ?? 0;
$db   = db();
$e    = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);

function ago(string $ts): string
{
    $d = time() - strtotime($ts);
    foreach ([['month', 2592000], ['week', 604800], ['day', 86400], ['hour', 3600], ['minute', 60]] as [$n, $s]) {
        if ($d >= $s) { $v = intdiv($d, $s); return "$v $n" . ($v > 1 ? 's' : '') . ' ago'; }
    }
    return 'just now';
}

const STATUS = [
    'unresolved'  => ['status-pending',  'Pending'],
    'in_progress' => ['status-progress', 'In Progress'],
    'finished'    => ['status-done',     'Done'],
];

// Community complaints: hostel, category, upvote count, and whether the logged-in user already upvoted.
$st = $db->prepare(
    'SELECT c.title, c.status, c.created_at, h.name AS hostel, cat.name AS category,
            (SELECT COUNT(*) FROM complaint_supporters s WHERE s.complaint_id = c.complaint_id) AS votes,
            EXISTS(SELECT 1 FROM complaint_supporters s WHERE s.complaint_id = c.complaint_id AND s.user_id = ?) AS voted
       FROM complaints c
       JOIN hostels h ON h.hostel_id = c.hostel_id
       JOIN categories cat ON cat.category_id = c.category_id
      ORDER BY c.created_at DESC'
);
$st->execute([$uid]);
$rows = $st->fetchAll();

$complaints = '';
foreach ($rows as $c) {
    [$cls, $label] = STATUS[$c['status']];
    $complaints .= '<li class="complaint-row theme-list-item d-flex flex-wrap flex-sm-nowrap align-items-center justify-content-between gap-3 px-4 py-3">'
        . '<div class="d-flex align-items-center gap-3">'
        . '<div class="d-flex align-items-center justify-content-center issue-icon font3" title="' . $e($c['category']) . '">' . $e(mb_strtoupper(mb_substr($c['category'], 0, 1))) . '</div>'
        . '<div><div class="fw-semibold complaint-title">' . $e($c['title']) . '</div>'
        . '<small class="complaint-meta opacity-75"><span class="fw-semibold">' . $e($c['hostel']) . '</span> &middot; ' . $e($c['category']) . ' &middot; Filed ' . ago($c['created_at']) . '</small></div></div>'
        . '<div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto ms-sm-0">'
        . '<span class="status-pill ' . $cls . '">' . $label . '</span>'
        . '<button type="button" class="btn-square-curved' . ($c['voted'] ? ' is-active' : '') . '" title="Upvote Me Too" aria-label="Upvote">👍</button>'
        . '<span class="font3 small fw-semibold">' . (int)$c['votes'] . '</span></div></li>';
}
if (!$rows) {
    $complaints = '<li class="px-4 py-3 opacity-75">No complaints yet.</li>';
}

// Notifications: status updates on complaints the user filed or upvoted.
$notifs = '<div class="notif-item px-4 py-3 opacity-75">Login to see your notifications.</div>';
if ($user) {
    $st = $db->prepare(
        'SELECT c.title, u.new_status, u.message, u.created_at
           FROM complaint_updates u JOIN complaints c ON c.complaint_id = u.complaint_id
          WHERE c.user_id = :u1 OR EXISTS(SELECT 1 FROM complaint_supporters s WHERE s.complaint_id = c.complaint_id AND s.user_id = :u2)
          ORDER BY u.created_at DESC LIMIT 10'
    );
    $st->execute(['u1' => $uid, 'u2' => $uid]);
    $notifs = '';
    foreach ($st as $n) {
        $notifs .= '<div class="notif-item theme-list-item px-4 py-3"><div class="fw-semibold">' . $e($n['title']) . '</div>'
            . '<div class="small opacity-75">' . $e(STATUS[$n['new_status']][1] . ($n['message'] ? ' — ' . $n['message'] : '')) . '</div>'
            . '<small class="font3 opacity-75">' . ago($n['created_at']) . '</small></div>';
    }
    $notifs = $notifs ?: '<div class="notif-item px-4 py-3 opacity-75">No notifications yet.</div>';
}

$body = 'theme-bg font2' . ($user ? ' is-logged-in' : '') . (UserSession::takeFlash() === 'login_failed' ? ' login-failed' : '');

echo strtr(file_get_contents(__DIR__ . '/dashboard.html'), [
    '</head>'                        => '    <link rel="stylesheet" href="../ui/login/login.css?v=' . filemtime(__DIR__ . '/../ui/login/login.css') . '">' . "\n</head>",
    '<body class="theme-bg font2">'  => '<body class="' . $body . '">',
    'href="login.html"'              => 'href="#loginModal"',
    'href="profile.html"'            => 'href="profile.php"',
    'name=Student+User&'             => 'name=' . urlencode($user['full_name'] ?? 'Student User') . '&',
    '{{complaints}}'                 => $complaints,
    '{{complaint_count}}'            => 'Showing ' . count($rows) . ' of ' . count($rows) . ' results',
    '{{notifications}}'              => $notifs,
    '</body>'                        => file_get_contents(__DIR__ . '/../ui/login/login.html') . "\n</body>",
]);
