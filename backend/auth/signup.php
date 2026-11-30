<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed.'], 405);
}

require_csrf(true);

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$input = str_contains($contentType, 'application/json')
    ? (json_decode((string) file_get_contents('php://input'), true) ?: [])
    : $_POST;

$fullName        = trim((string) ($input['full_name'] ?? ''));
$email           = strtolower(trim((string) ($input['email'] ?? '')));
$phone           = trim((string) ($input['phone'] ?? ''));
$rollNo          = strtoupper(trim((string) ($input['roll_no'] ?? '')));
$branch          = trim((string) ($input['branch'] ?? ''));
$admissionYearIn = trim((string) ($input['admission_year'] ?? ''));
$hostelId        = (int) ($input['hostel_id'] ?? 0);
$roomNo          = trim((string) ($input['room_no'] ?? ''));
$password        = (string) ($input['password'] ?? '');
$confirmPassword = (string) ($input['confirm_password'] ?? '');

if ($fullName === '' || mb_strlen($fullName) > 120) {
    json_response(['error' => 'Full name is required (max 120 characters).'], 422);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    json_response(['error' => 'A valid email address is required.'], 422);
}
if ($rollNo === '' || mb_strlen($rollNo) > 20) {
    json_response(['error' => 'Roll number is required (max 20 characters).'], 422);
}
if ($hostelId <= 0) {
    json_response(['error' => 'Please select a valid hostel.'], 422);
}
if ($roomNo !== '' && mb_strlen($roomNo) > 10) {
    json_response(['error' => 'Room number must be 10 characters or fewer.'], 422);
}
if ($phone !== '' && mb_strlen($phone) > 20) {
    json_response(['error' => 'Phone number must be 20 characters or fewer.'], 422);
}
if ($branch !== '' && mb_strlen($branch) > 50) {
    json_response(['error' => 'Branch must be 50 characters or fewer.'], 422);
}

$admissionYear = null;
if ($admissionYearIn !== '') {
    $yr = filter_var($admissionYearIn, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 2000, 'max_range' => 2100],
    ]);
    if ($yr === false) {
        json_response(['error' => 'Admission year must be a valid 4-digit year.'], 422);
    }
    $admissionYear = $yr;
}

if (mb_strlen($password) < 8) {
    json_response(['error' => 'Password must be at least 8 characters long.'], 422);
}
if ($confirmPassword !== '' && !hash_equals($password, $confirmPassword)) {
    json_response(['error' => 'Passwords do not match.'], 422);
}

$hostelStmt = $pdo->prepare('SELECT hostel_id FROM hostels WHERE hostel_id = :hostel_id LIMIT 1');
$hostelStmt->execute([':hostel_id' => $hostelId]);
if (!$hostelStmt->fetch()) {
    json_response(['error' => 'Selected hostel does not exist.'], 422);
}

$dupEmailStmt = $pdo->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
$dupEmailStmt->execute([':email' => $email]);
if ($dupEmailStmt->fetch()) {
    json_response(['error' => 'An account with this email already exists.'], 409);
}

$dupRollStmt = $pdo->prepare('SELECT 1 FROM student_profiles WHERE roll_no = :roll_no LIMIT 1');
$dupRollStmt->execute([':roll_no' => $rollNo]);
if ($dupRollStmt->fetch()) {
    json_response(['error' => 'An account with this roll number already exists.'], 409);
}

try {
    $pdo->beginTransaction();

    $insertUser = $pdo->prepare(
        'INSERT INTO users (email, password_hash, full_name, phone, is_active)
         VALUES (:email, :password_hash, :full_name, :phone, 1)'
    );
    $insertUser->execute([
        ':email'         => $email,
        ':password_hash' => hash_password($password),
        ':full_name'     => $fullName,
        ':phone'         => $phone !== '' ? $phone : null,
    ]);

    $userId = (int) $pdo->lastInsertId();

    // Server always assigns 'student' role on self-signup
    $insertRole = $pdo->prepare(
        'INSERT INTO user_roles (user_id, role, hostel_id)
         VALUES (:user_id, :role, :hostel_id)'
    );
    $insertRole->execute([
        ':user_id'   => $userId,
        ':role'      => 'student',
        ':hostel_id' => $hostelId,
    ]);

    $insertProfile = $pdo->prepare(
        'INSERT INTO student_profiles (user_id, roll_no, branch, admission_year, hostel_id, room_no)
         VALUES (:user_id, :roll_no, :branch, :admission_year, :hostel_id, :room_no)'
    );
    $insertProfile->execute([
        ':user_id'        => $userId,
        ':roll_no'        => $rollNo,
        ':branch'         => $branch !== '' ? $branch : null,
        ':admission_year' => $admissionYear,
        ':hostel_id'      => $hostelId,
        ':room_no'        => $roomNo !== '' ? $roomNo : null,
    ]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() === '23000') {
        json_response(['error' => 'Email or roll number is already registered.'], 409);
    }
    throw $e;
}

if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
    session_regenerate_id(true);
}

$user = load_user_into_session($pdo, $userId);

json_response([
    'ok'         => true,
    'csrf_token' => csrf_token(),
    'user'       => $user,
], 201);
