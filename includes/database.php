<?php
// /includes/database.php

// This file handles the database connection.
// It uses the credentials from config.php to establish a mysqli connection.

require_once __DIR__ . '/../config.php';

// Enable mysqli error reporting as exceptions
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Create a new mysqli object
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    // Set the character set to utf8mb4 for full Unicode support
    $mysqli->set_charset('utf8mb4');

} catch (mysqli_sql_exception $e) {
    // In a production environment, you would log this error and show a generic user-friendly message.
    error_log("Database connection failed: " . $e->getMessage());

    // Set a 500 Internal Server Error status code
    http_response_code(500);

    // Display a generic error message to the user
    die("An unexpected error occurred. Please try again later.");
}
