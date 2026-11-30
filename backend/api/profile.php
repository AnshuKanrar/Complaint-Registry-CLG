<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $sessionUser = require_login(true);
    $freshUser   = load_user_into_session($pdo, (int) $sessionUser['user_id']);
    if ($freshUser === null) {
        logout_session();
        json_response(['error' => 'Account is inactive or not found.'], 401);
    }

    json_response([
        'user'       => $freshUser,
        'csrf_token' => csrf_token(),
    ]);
}

if ($method !== 'POST') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$sessionUser = require_login(true);
require_csrf(true);

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$input = str_contains($contentType, 'application/json')
    ? (json_decode((string) file_get_contents('php://input'), true) ?: [])
    : $_POST;

$userId = (int) $sessionUser['user_id'];
$action = trim((string) ($input['action'] ?? 'update_profile'));

if ($action === 'change_password') {
    $currentPassword = (string) ($input['current_password'] ?? '');
    $newPassword     = (string) ($input['new_password'] ?? '');
    $confirmPassword = (string) ($input['confirm_password'] ?? '');

    if ($currentPassword === '' || $newPassword === '') {
        json_response(['error' => 'Current and new passwords are required.'], 422);
    }
    if (mb_strlen($newPassword) < 8) {
        json_response(['error' => 'New password must be at least 8 characters long.'], 422);
    }
    if (!hash_equals($newPassword, $confirmPassword)) {
        json_response(['error' => 'New password and confirmation do not match.'], 422);
    }

    $pwStmt = $pdo->prepare('SELECT password_hash FROM users WHERE user_id = :user_id LIMIT 1');
    $pwStmt->execute([':user_id' => $userId]);
    $storedHash = (string) ($pwStmt->fetchColumn() ?: '');

    if ($storedHash === '' || !verify_password($currentPassword, $storedHash)) {
        json_response(['error' => 'Current password is incorrect.'], 422);
    }

    $updPw = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE user_id = :user_id');
    $updPw->execute([
        ':hash'    => hash_password($newPassword),
        ':user_id' => $userId,
    ]);

    json_response([
        'ok'         => true,
        'message'    => 'Password updated successfully.',
        'csrf_token' => csrf_token(),
    ]);
}

$fullName = trim((string) ($input['full_name'] ?? ''));
$phone    = trim((string) ($input['phone'] ?? ''));
$roomNo   = trim((string) ($input['room_no'] ?? ''));

if ($fullName === '' || mb_strlen($fullName) > 120) {
    json_response(['error' => 'Full name is required (max 120 characters).'], 422);
}
if ($phone !== '' && mb_strlen($phone) > 20) {
    json_response(['error' => 'Phone number must be 20 characters or fewer.'], 422);
}
if ($roomNo !== '' && mb_strlen($roomNo) > 10) {
    json_response(['error' => 'Room number must be 10 characters or fewer.'], 422);
}

$pdo->beginTransaction();
try {
    $updUser = $pdo->prepare(
        'UPDATE users
         SET full_name = :full_name, phone = :phone
         WHERE user_id = :user_id'
    );
    $updUser->execute([
        ':full_name' => $fullName,
        ':phone'     => $phone !== '' ? $phone : null,
        ':user_id'   => $userId,
    ]);

    if (array_key_exists('room_no', $input)) {
        $updProfile = $pdo->prepare(
            'UPDATE student_profiles
             SET room_no = :room_no
             WHERE user_id = :user_id'
        );
        $updProfile->execute([
            ':room_no' => $roomNo !== '' ? $roomNo : null,
            ':user_id' => $userId,
        ]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

$updatedUser = load_user_into_session($pdo, $userId);

json_response([
    'ok'         => true,
    'message'    => 'Profile updated successfully.',
    'user'       => $updatedUser,
    'csrf_token' => csrf_token(),
]);
