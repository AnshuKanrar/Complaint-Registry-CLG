<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$q        = trim((string) ($_GET['q'] ?? ''));
$hostelId = isset($_GET['hostel_id']) ? (int) $_GET['hostel_id'] : 0;

$sql = 'SELECT ec.contact_id, ec.hostel_id, h.name AS hostel_name, h.code AS hostel_code,
               ec.label, ec.phone, ec.verified_on
        FROM emergency_contacts ec
        LEFT JOIN hostels h ON h.hostel_id = ec.hostel_id
        WHERE 1=1';

$params = [];

if ($hostelId > 0) {
    $sql .= ' AND (ec.hostel_id = :hostel_id OR ec.hostel_id IS NULL)';
    $params[':hostel_id'] = $hostelId;
}

if ($q !== '') {
    $like = '%' . $q . '%';
    $sql .= ' AND (
        ec.label LIKE :q1
        OR ec.phone LIKE :q2
        OR COALESCE(h.name, "") LIKE :q3
        OR COALESCE(h.code, "") LIKE :q4
    )';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}

$sql .= ' ORDER BY (ec.hostel_id IS NULL) DESC, ec.contact_id ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

/**
 * Derive card section and display parts from emergency_contacts.label without altering schema.
 */
function parse_contact_card(array $row): array
{
    $label = (string) $row['label'];
    $lower = strtolower($label);

    $section = 'admin';
    if (str_contains($lower, 'medical') || str_contains($lower, 'ambulance') || str_contains($lower, 'hospital') || str_contains($lower, 'fire')) {
        $section = 'medical';
    } elseif (str_contains($lower, 'guard') || str_contains($lower, 'security') || str_contains($lower, 'patrol')) {
        $section = 'guard';
    }

    $roleTag    = $row['hostel_name'] ? $row['hostel_name'] : 'Campus Contact';
    $personName = $label;
    $shiftText  = $row['verified_on'] ? 'Verified on ' . $row['verified_on'] : '';

    if (preg_match('/^(.+?)\s+[—-]\s+(.+?)\s*\(([^)]+)\)\s*$/u', $label, $m)) {
        $roleTag    = trim($m[1]);
        $personName = trim($m[2]);
        $shiftText  = trim($m[3]);
    } elseif (preg_match('/^(.+?)\s+[—-]\s+(.+)$/u', $label, $m)) {
        $roleTag    = trim($m[1]);
        $personName = trim($m[2]);
    }

    return [
        'contact_id'  => (int) $row['contact_id'],
        'hostel_id'   => $row['hostel_id'] !== null ? (int) $row['hostel_id'] : null,
        'hostel_name' => $row['hostel_name'],
        'hostel_code' => $row['hostel_code'],
        'label'       => $label,
        'phone'       => $row['phone'],
        'verified_on' => $row['verified_on'],
        'section'     => $section,
        'role_tag'    => $roleTag,
        'person_name' => $personName,
        'shift_text'  => $shiftText,
    ];
}

$contacts = array_map('parse_contact_card', $stmt->fetchAll());

json_response([
    'total'    => count($contacts),
    'contacts' => $contacts,
]);
