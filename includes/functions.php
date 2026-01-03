<?php
// /includes/functions.php

/**
 * Returns the correct dashboard URL based on user role.
 * @param string $role
 * @return string
 */
function get_dashboard_url($role) {
    switch ($role) {
        case 'superadmin':
            return '/admin/index.php';
        case 'reseller':
            return '/reseller/index.php';
        case 'user':
            return '/user/index.php';
        default:
            return '/login.php'; // Default fallback
    }
}
