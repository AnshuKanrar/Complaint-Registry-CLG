<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('seed.php can only be executed from the command line.');
}

require_once __DIR__ . '/db.php';

$studentEmail = 'student@college.edu';
$studentPass  = 'Student@123';

$staffEmail   = 'admin@college.edu';
$staffPass    = 'Admin@1234';

$categories = [
    ['name' => 'Plumbing',                'scope' => 'room'],
    ['name' => 'Electrical',              'scope' => 'room'],
    ['name' => 'Furniture & Fittings',    'scope' => 'room'],
    ['name' => 'Internet / Wi-Fi',        'scope' => 'global'],
    ['name' => 'Mess & Food',             'scope' => 'global'],
    ['name' => 'Cleanliness & Washrooms', 'scope' => 'global'],
    ['name' => 'Noise & Discipline',      'scope' => 'global'],
    ['name' => 'Other',                   'scope' => 'global'],
];

$emergencyContacts = [
    ['hostel_id' => null, 'label' => 'Medical Emergency — PHC Ambulance (24/7 Campus Medical Response)', 'phone' => '+91 98765 43200', 'verified_on' => '2026-11-01'],
    ['hostel_id' => 1,    'label' => 'Chief Warden — Dr. Rajesh Sharma (24/7 Escalation Only)',          'phone' => '+91 98765 43210', 'verified_on' => '2026-11-01'],
    ['hostel_id' => 1,    'label' => 'Day Caretaker — Mr. Suresh Verma (Shift: 8:00 AM - 8:00 PM)',      'phone' => '+91 98765 43211', 'verified_on' => '2026-11-01'],
    ['hostel_id' => 1,    'label' => 'Night Caretaker — Mr. Ramesh Patel (Shift: 8:00 PM - 8:00 AM)',    'phone' => '+91 98765 43212', 'verified_on' => '2026-11-01'],
    ['hostel_id' => null, 'label' => 'Guard 1 (Main Gate) — Mr. Vikram Singh (6:00 AM - 2:00 PM)',       'phone' => '+91 98765 43213', 'verified_on' => '2026-11-01'],
    ['hostel_id' => null, 'label' => 'Guard 2 (Main Gate) — Mr. Manoj Tiwari (2:00 PM - 10:00 PM)',      'phone' => '+91 98765 43214', 'verified_on' => '2026-11-01'],
    ['hostel_id' => null, 'label' => 'Guard 3 (Night Patrol) — Mr. Deepak Yadav (10:00 PM - 6:00 AM)',   'phone' => '+91 98765 43215', 'verified_on' => '2026-11-01'],
];

/**
 * Find or create a user row by email.
 */
function ensure_user(PDO $pdo, string $email, string $plainPassword, string $fullName, ?string $phone): int
{
    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $existingId = $stmt->fetchColumn();

    if ($existingId !== false) {
        return (int) $existingId;
    }

    $insert = $pdo->prepare(
        'INSERT INTO users (email, password_hash, full_name, phone, is_active)
         VALUES (:email, :password_hash, :full_name, :phone, 1)'
    );
    $insert->execute([
        ':email'         => $email,
        ':password_hash' => password_hash($plainPassword, PASSWORD_DEFAULT),
        ':full_name'     => $fullName,
        ':phone'         => $phone,
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Ensure a (user_id, role, hostel_id) record exists in user_roles.
 */
function ensure_user_role(PDO $pdo, int $userId, string $role, ?int $hostelId): void
{
    if ($hostelId === null) {
        $check = $pdo->prepare(
            'SELECT 1 FROM user_roles WHERE user_id = :user_id AND role = :role AND hostel_id IS NULL LIMIT 1'
        );
        $check->execute([':user_id' => $userId, ':role' => $role]);
    } else {
        $check = $pdo->prepare(
            'SELECT 1 FROM user_roles WHERE user_id = :user_id AND role = :role AND hostel_id = :hostel_id LIMIT 1'
        );
        $check->execute([':user_id' => $userId, ':role' => $role, ':hostel_id' => $hostelId]);
    }

    if ($check->fetch()) {
        return;
    }

    $insert = $pdo->prepare(
        'INSERT INTO user_roles (user_id, role, hostel_id) VALUES (:user_id, :role, :hostel_id)'
    );
    $insert->execute([
        ':user_id'   => $userId,
        ':role'      => $role,
        ':hostel_id' => $hostelId,
    ]);
}

try {
    $pdo->beginTransaction();

    $hostelIds = $pdo->query('SELECT hostel_id FROM hostels ORDER BY hostel_id ASC')->fetchAll(PDO::FETCH_COLUMN);
    if ($hostelIds === []) {
        throw new RuntimeException('No rows found in hostels table. Import hostel_complaints_backup.sql first.');
    }
    $defaultHostelId = (int) $hostelIds[0];

    // 1. Seed categories
    $catUpsert = $pdo->prepare(
        'INSERT INTO categories (name, scope, is_active)
         VALUES (:name, :scope, 1)
         ON DUPLICATE KEY UPDATE scope = VALUES(scope), is_active = 1'
    );
    foreach ($categories as $cat) {
        $catUpsert->execute([
            ':name'  => $cat['name'],
            ':scope' => $cat['scope'],
        ]);
    }

    $categoryIds = $pdo->query('SELECT category_id FROM categories WHERE is_active = 1')->fetchAll(PDO::FETCH_COLUMN);

    // 2. Map every active category to every hostel in hostel_categories
    $hcInsert = $pdo->prepare(
        'INSERT IGNORE INTO hostel_categories (hostel_id, category_id) VALUES (:hostel_id, :category_id)'
    );
    foreach ($hostelIds as $hid) {
        foreach ($categoryIds as $cid) {
            $hcInsert->execute([
                ':hostel_id'   => (int) $hid,
                ':category_id' => (int) $cid,
            ]);
        }
    }

    // 3. Seed emergency contacts idempotently
    $ecCheck = $pdo->prepare(
        'SELECT contact_id FROM emergency_contacts
         WHERE COALESCE(hostel_id, 0) = :hostel_cmp AND label = :label AND phone = :phone
         LIMIT 1'
    );
    $ecInsert = $pdo->prepare(
        'INSERT INTO emergency_contacts (hostel_id, label, phone, verified_on)
         VALUES (:hostel_id, :label, :phone, :verified_on)'
    );
    foreach ($emergencyContacts as $contact) {
        $hid = $contact['hostel_id'];
        if ($hid !== null && !in_array($hid, array_map('intval', $hostelIds), true)) {
            $hid = $defaultHostelId;
        }
        $ecCheck->execute([
            ':hostel_cmp' => $hid ?? 0,
            ':label'      => $contact['label'],
            ':phone'      => $contact['phone'],
        ]);
        if (!$ecCheck->fetch()) {
            $ecInsert->execute([
                ':hostel_id'   => $hid,
                ':label'       => $contact['label'],
                ':phone'       => $contact['phone'],
                ':verified_on' => $contact['verified_on'],
            ]);
        }
    }

    // 4. Seed 1 test student account
    $studentId = ensure_user($pdo, $studentEmail, $studentPass, 'Aarav Sharma', '+91 98765 00001');
    ensure_user_role($pdo, $studentId, 'student', $defaultHostelId);

    $spCheck = $pdo->prepare('SELECT 1 FROM student_profiles WHERE user_id = :user_id LIMIT 1');
    $spCheck->execute([':user_id' => $studentId]);
    if (!$spCheck->fetch()) {
        $spInsert = $pdo->prepare(
            'INSERT INTO student_profiles (user_id, roll_no, branch, admission_year, hostel_id, room_no)
             VALUES (:user_id, :roll_no, :branch, :admission_year, :hostel_id, :room_no)'
        );
        $spInsert->execute([
            ':user_id'        => $studentId,
            ':roll_no'        => '2024BCS001',
            ':branch'         => 'CSE',
            ':admission_year' => 2024,
            ':hostel_id'      => $defaultHostelId,
            ':room_no'        => '204',
        ]);
    }

    // 5. Seed 1 test caretaker/warden/admin account
    $staffId = ensure_user($pdo, $staffEmail, $staffPass, 'Dr. Rajesh Sharma', '+91 98765 43210');
    ensure_user_role($pdo, $staffId, 'caretaker', $defaultHostelId);
    ensure_user_role($pdo, $staffId, 'warden', $defaultHostelId);
    ensure_user_role($pdo, $staffId, 'admin', null);

    $pdo->commit();

    $catCount = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    $hcCount  = (int) $pdo->query('SELECT COUNT(*) FROM hostel_categories')->fetchColumn();
    $ecCount  = (int) $pdo->query('SELECT COUNT(*) FROM emergency_contacts')->fetchColumn();

    echo "Seed completed successfully!\n";
    echo "Summary: hostels=" . count($hostelIds) . ", categories={$catCount}, hostel_categories={$hcCount}, emergency_contacts={$ecCount}\n\n";
    echo "Test Accounts:\n";
    echo "  1) Student Account\n";
    echo "     Email:    {$studentEmail}\n";
    echo "     Password: {$studentPass}\n";
    echo "     Role:     student (hostel_id={$defaultHostelId}, room_no=204)\n\n";
    echo "  2) Caretaker / Warden / Admin Account\n";
    echo "     Email:    {$staffEmail}\n";
    echo "     Password: {$staffPass}\n";
    echo "     Roles:    caretaker (hostel_id={$defaultHostelId}), warden (hostel_id={$defaultHostelId}), admin (campus-wide)\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Seed failed: ' . $e->getMessage() . "\n");
    exit(1);
}
