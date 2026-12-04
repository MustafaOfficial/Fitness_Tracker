<?php
/**
 * Logout Handler
 * Destroys session and logs out user
 */
require_once __DIR__ . '/../includes/init.php';

// Check if user is logged in
if (isLoggedIn()) {
    $userId = getCurrentUserId();

    // Log activity
    logActivity($userId, 'logout', 'User logged out');

    // Clear session data
    $_SESSION = [];

    // Expire the session cookie
    $cookieParams = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $cookieParams['path'],
        'domain'   => $cookieParams['domain'],
        'secure'   => $cookieParams['secure'],
        'httponly' => $cookieParams['httponly'],
        'samesite' => $cookieParams['samesite'] ?? 'Lax',
    ]);

    // Destroy old session
    session_destroy();

    // Clear any legacy remember_token cookie if present
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => $cookieParams['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    // Start a fresh session for flash message
    session_start();
    session_regenerate_id(true);
    setFlashMessage('success', 'You have been logged out successfully.');
}

// Redirect to home page
redirect(APP_URL);
