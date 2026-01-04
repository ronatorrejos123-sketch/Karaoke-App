<?php
// /includes/auth.php

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../config.php';

/**
 * Starts a secure session.
 */
function secure_session_start() {
    $session_name = 'vpn_panel_session';
    $secure = isset($_SERVER['HTTPS']); // Use secure cookies if HTTPS is enabled
    $httponly = true; // Prevent JavaScript access to the session cookie

    // Set cookie parameters
    $cookieParams = session_get_cookie_params();
    session_set_cookie_params(
        SESSION_LIFETIME,
        $cookieParams["path"],
        $cookieParams["domain"],
        $secure,
        $httponly
    );

    session_name($session_name);
    session_start();
}

/**
 * Attempts to log in a user.
 * @param string $username
 * @param string $password
 * @return bool True on success, false on failure.
 */
function login($username, $password) {
    global $mysqli;
    require_once __DIR__ . '/security.php';

    $stmt = $mysqli->prepare("SELECT id, username, password, role FROM users WHERE username = ? LIMIT 1");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['password'])) {
            // Password is correct, start a new session
            session_regenerate_id(true); // Prevent session fixation

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['login_string'] = hash('sha512', $user['password'] . $_SERVER['HTTP_USER_AGENT']);

            // Log successful login
            log_action('User logged in successfully: ' . $username, 'info', $user['id']);

            return true;
        }
    }
    // Login failed
    log_action('Failed login attempt for username: ' . $username, 'warning');
    return false;
}

/**
 * Logs out the current user.
 */
function logout() {
    require_once __DIR__ . '/security.php';
    
    // Log logout action
    if (isset($_SESSION['user_id'])) {
        log_action('User logged out: ' . $_SESSION['username'], 'info', $_SESSION['user_id']);
    }
    
    $_SESSION = array(); // Unset all session values

    // Get session parameters
    $params = session_get_cookie_params();

    // Delete the actual cookie.
    setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);

    session_destroy();
    header('Location: /login.php');
    exit();
}

/**
 * Checks if a user is currently logged in.
 * @return bool
 */
function is_logged_in() {
    global $mysqli;

    if (isset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['login_string'])) {
        $user_id = $_SESSION['user_id'];
        $login_string = $_SESSION['login_string'];

        $stmt = $mysqli->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            $login_check = hash('sha512', $user['password'] . $_SERVER['HTTP_USER_AGENT']);
            if (hash_equals($login_check, $login_string)) {
                // Logged in
                return true;
            }
        }
    }
    return false;
}

/**
 * Redirects to login if the user is not logged in.
 */
function require_login() {
    if (!is_logged_in()) {
        header('Location: /login.php');
        exit();
    }
}

/**
 * Checks user role and redirects if they do not have the required role.
 * @param string $required_role
 */
function require_role($required_role) {
    require_login();
    if ($_SESSION['user_role'] !== $required_role) {
        // Redirect to a generic dashboard or an error page
        // For now, redirect to login
        header('Location: /login.php?error=unauthorized');
        exit();
    }
}
