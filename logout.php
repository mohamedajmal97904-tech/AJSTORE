<?php
/**
 * AJ Shopping Store - Safe Session Logout Handler
 * Fully clears session memory, invalidates session cookie, and redirects to login.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear all session variables
$_SESSION = [];

// Invalidate session cookie if present
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy session on server
session_destroy();

// Redirect back to login page
header('Location: login.php?logged_out=1');
exit;
