<?php

class CSRF {
    public static function generate_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validate_token($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function csrf_field() {
        $token = self::generate_token();
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }
}
