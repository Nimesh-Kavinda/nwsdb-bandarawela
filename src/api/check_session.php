<?php

/**
 * Session Check Helper
 * Verifies if user is logged in, used to protect pages
 */

if (!session_id()) {
    session_start();
}

/**
 * Check if user is logged in
 * If not, redirect to login page
 * 
 * @param bool $redirect Whether to redirect if not logged in (default: true)
 * @return bool True if user is logged in, false otherwise
 */
if (!function_exists('check_session')) {
    function check_session($redirect = true)
    {
        if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
            if ($redirect) {
                // Redirect to login page
                header('Location: ../../src/pages/Auth/login.php');
                exit;
            }
            return false;
        }
        return true;
    }
}

/**
 * Get current logged-in user info
 * 
 * @return array|null User data array or null if not logged in
 */
if (!function_exists('get_current_user')) {
    function get_current_user()
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        return [
            'user_id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'] ?? '',
            'full_name' => $_SESSION['full_name'] ?? '',
            'email' => $_SESSION['email'] ?? '',
            'role' => $_SESSION['role'] ?? 'user'
        ];
    }
}

/**
 * Logout user and destroy session
 */
if (!function_exists('logout_user')) {
    function logout_user()
    {
        $_SESSION = [];
        session_destroy();
    }
}
