<?php
// Logout (Controller): clear the session, back to the dashboard (logged-out view).
require __DIR__ . '/../session/UserSession.php';

UserSession::logout();
header('Location: ../../screens/dashboard.php');
