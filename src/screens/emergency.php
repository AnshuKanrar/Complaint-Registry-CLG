<?php
// Serves emergency.html with emergency_contacts fetched from the DB instead of hardcoded cards.
require_once __DIR__ . '/../core/session/UserSession.php';
require_once __DIR__ . '/../core/backend/db.php';
require_once __DIR__ . '/../core/backend/helpers.php';

$user     = UserSession::user(); // may be null; this page is viewable logged out too
$hostelId = $user['student']['hostel_id'] ?? null;
$db       = db();

function contactCard(array $c): string
{
    return '<div class="contact-card theme-list"><div>'
        . '<span class="role-tag font3">' . e($c['label']) . '</span>'
        . '<h3 class="person-name font1 phone-display">' . e($c['phone']) . '</h3>'
        . ($c['verified_on'] ? '<p class="shift-text">Verified: ' . e(date('d M Y', strtotime($c['verified_on']))) . '</p>' : '')
        . '</div></div>';
}

$campus = '';
foreach ($db->query('SELECT label, phone, verified_on FROM emergency_contacts WHERE hostel_id IS NULL ORDER BY label')->fetchAll() as $c) {
    $campus .= contactCard($c);
}
$campus = $campus ?: '<p class="opacity-75">No campus-wide numbers on file yet.</p>';

$hostel = '<p class="opacity-75">Login as a student to see your hostel\'s contacts.</p>';
if ($hostelId) {
    $st = $db->prepare('SELECT label, phone, verified_on FROM emergency_contacts WHERE hostel_id = ? ORDER BY label');
    $st->execute([$hostelId]);
    $hostel = '';
    foreach ($st->fetchAll() as $c) {
        $hostel .= contactCard($c);
    }
    $hostel = $hostel ?: '<p class="opacity-75">No contacts on file for your hostel yet.</p>';
}

echo strtr(file_get_contents(__DIR__ . '/emergency.html'), [
    '{{campus_contacts}}' => $campus,
    '{{hostel_contacts}}' => $hostel,
]);
