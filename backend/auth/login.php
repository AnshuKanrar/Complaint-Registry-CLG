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

$email    = trim((string) ($input['email'] ?? ''));
$password = (string) ($input['password'] ?? '');

if ($email === '' || $password === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['error' => 'Email or password is wrong.'], 401);
}

$user = authenticate_user($pdo, $email, $password);
if ($user === null) {
    json_response(['error' => 'Email or password is wrong.'], 401);
}

json_response([
    'ok'         => true,
    'csrf_token' => csrf_token(),
    'user'       => $user,
]);
