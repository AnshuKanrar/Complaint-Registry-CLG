<?php
// Serves profile.html (kept as plain HTML) with the logged-in user's data filled into {{placeholders}}.
require_once __DIR__ . '/../core/session/UserSession.php';

$user = UserSession::user();
if (!$user) { // must be logged in -> back to dashboard with the login popup open
    header('Location: dashboard.php#loginModal');
    exit;
}

$s = $user['student'] ?? [];
$e = fn($v) => htmlspecialchars((string)($v ?? '') !== '' ? (string)$v : '—', ENT_QUOTES);

$roles = '';
foreach ($user['roles'] as $r) {
    $roles .= '<span class="role-chip font3">' . $e(ucfirst($r['role'])) . ($r['hostel_name'] ? ' · ' . $e($r['hostel_name']) : '') . '</span>';
}

$stats = [];
foreach ($user['stats'] as $k => $v) $stats["{{st_$k}}"] = (int)$v;

echo strtr(file_get_contents(__DIR__ . '/profile.html'), $stats + [
    '{{name}}'    => $e($user['full_name']),
    '{{avatar}}'  => urlencode($user['full_name']),
    '{{email}}'   => $e($user['email']),
    '{{phone}}'   => $e($user['phone']),
    '{{roll_no}}' => $e($s['roll_no'] ?? null),
    '{{branch}}'  => $e($s['branch'] ?? null),
    '{{year}}'    => $e($s['admission_year'] ?? null),
    '{{hostel}}'  => $e($s['hostel_name'] ?? null),
    '{{room}}'    => $e($s['room_no'] ?? null),
    '{{roles}}'   => $roles ?: '<span class="role-chip font3">—</span>',
]);
