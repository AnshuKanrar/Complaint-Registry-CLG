<?php
// Serves settings.html with the logged-in user's flash message filled in.
require_once __DIR__ . '/../core/session/UserSession.php';
require_once __DIR__ . '/../core/backend/helpers.php';

$user = UserSession::user();
if (!$user) { // must be logged in -> back to dashboard with the login popup open
    header('Location: dashboard.php#loginModal');
    exit;
}

$flash     = UserSession::takeFlash();
$flashHtml = $flash ? '<div class="theme-list flash-banner font3">' . e($flash) . '</div>' : '';

echo strtr(file_get_contents(__DIR__ . '/settings.html'), [
    '{{flash}}' => $flashHtml,
]);
