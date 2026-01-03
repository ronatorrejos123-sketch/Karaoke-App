<?php
// /includes/security.php

// This file will contain functions and best practices for securing the application.

// Features to implement:
// - A centralized function for CSRF token generation and validation.
// - Input validation and sanitization wrappers.
// - Content Security Policy (CSP) header implementation.
// - Rate limiting functions to prevent brute-force attacks.

function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
