<?php
// VPN Management Panel - Main entry point

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

secure_session_start();

// Redirect logged-in users to their dashboards
if (is_logged_in()) {
    $dashboard_url = get_dashboard_url($_SESSION['user_role']);
    header('Location: ' . $dashboard_url);
    exit();
}
// For guests, show landing page with login link
header('Location: /login.php');
exit();