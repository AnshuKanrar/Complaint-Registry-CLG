<?php
declare(strict_types=1);

/**
 * Shared authorization and hostel-lookup helpers for warden/dsa/admin endpoints.
 */

/**
 * Return allowed hostel IDs for the current staff user, or null for campus-wide access.
 *
 * @return int[]|null
 */
function get_staff_accessible_hostel_ids(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT role, hostel_id
         FROM user_roles
         WHERE user_id = :user_id
           AND role IN ('warden', 'dsa', 'admin')"
    );
    $stmt->execute([':user_id' => $userId]);

    $hostelIds = [];
    foreach ($stmt->fetchAll() as $row) {
        $role = (string) $row['role'];
        $hid  = $row['hostel_id'] !== null ? (int) $row['hostel_id'] : null;

        if (in_array($role, ['admin', 'dsa'], true) && $hid === null) {
            return null; // Campus-wide access
        }
        if ($hid !== null) {
            $hostelIds[] = $hid;
        }
    }

    return array_values(array_unique($hostelIds));
}

/**
 * Resolve a hostel record by hostel_id or hostel_code.
 */
function resolve_hostel(PDO $pdo, int $hostelId, string $hostelCode): ?array
{
    if ($hostelId > 0) {
        $stmt = $pdo->prepare('SELECT hostel_id, name, code FROM hostels WHERE hostel_id = :id LIMIT 1');
        $stmt->execute([':id' => $hostelId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    if ($hostelCode !== '') {
        $stmt = $pdo->prepare('SELECT hostel_id, name, code FROM hostels WHERE code = :code LIMIT 1');
        $stmt->execute([':code' => strtoupper(trim($hostelCode))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    return null;
}

/**
 * Check whether the staff user may access a specific hostel_id.
 */
function assert_staff_hostel_access(PDO $pdo, int $userId, int $hostelId): void
{
    $allowed = get_staff_accessible_hostel_ids($pdo, $userId);
    if ($allowed !== null && !in_array($hostelId, $allowed, true)) {
        json_response(['error' => 'Forbidden: you do not manage this hostel.'], 403);
    }
}
