<?php
// Logout (Controller): clear the session, back to the dashboard (logged-out view).
require_once __DIR__ . '/../session/UserSession.php';

UserSession::logout();
header('Location: ../../screens/dashboard.php');
