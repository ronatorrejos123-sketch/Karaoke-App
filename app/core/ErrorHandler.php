<?php

class ErrorHandler {
    public static function register() {
        set_exception_handler([self::class, 'handleException']);
    }

    public static function handleException($exception) {
        // In a real app, you would log the full exception details
        error_log($exception);

        // For the user, show a generic error page
        http_response_code(500);
        $error_message = "An unexpected error occurred. Please try again later.";

        // You can make this more sophisticated by checking for specific exception types
        // For example, a custom DatabaseException could show a different message.

        include __DIR__ . '/../views/layouts/error.php';
        exit;
    }
}
