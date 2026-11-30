<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$user = current_user();

json_response([
    'authenticated' => $user !== null,
    'csrf_token'    => csrf_token(),
    'user'          => $user,
]);
