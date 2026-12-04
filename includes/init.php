<?php
/**
 * Application Initialization File
 * Include this file at the top of every PHP page
 */

// Load configuration FIRST (before using any constants)
require_once __DIR__ . '/../config/config.php';

// Start session with hardened cookie parameters if not already started
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
        (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    );

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name(SESSION_NAME);
    session_start();
}

// Enforce idle session timeout for authenticated users
if (!empty($_SESSION['user_id'])) {
    if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) > SESSION_LIFETIME) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash_type'] = 'warning';
        $_SESSION['flash_message'] = 'Your session expired due to inactivity. Please log in again.';
    } else {
        $_SESSION['last_activity'] = time();
    }
}

// Load database class
require_once __DIR__ . '/../config/Database.php';

// Load helper functions
require_once __DIR__ . '/functions.php';

// Set error handler
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    
    $error = date('[Y-m-d H:i:s] ') . "Error: [$errno] $errstr in $errfile on line $errline" . PHP_EOL;
    error_log($error, 3, BASE_PATH . 'logs/error.log');
    
    if (DEBUG_MODE) {
        echo "<div style='background: #ffcccc; padding: 10px; border: 1px solid #ff0000; margin: 10px;'>";
        echo "<strong>Error:</strong> $errstr<br>";
        echo "<strong>File:</strong> $errfile<br>";
        echo "<strong>Line:</strong> $errline";
        echo "</div>";
    }
    
    return true;
});

// Set exception handler
set_exception_handler(function($exception) {
    $error = date('[Y-m-d H:i:s] ') . "Exception: " . $exception->getMessage() . 
             " in " . $exception->getFile() . " on line " . $exception->getLine() . PHP_EOL;
    error_log($error, 3, BASE_PATH . 'logs/error.log');
    
    if (DEBUG_MODE) {
        echo "<div style='background: #ffcccc; padding: 10px; border: 1px solid #ff0000; margin: 10px;'>";
        echo "<strong>Exception:</strong> " . $exception->getMessage() . "<br>";
        echo "<strong>File:</strong> " . $exception->getFile() . "<br>";
        echo "<strong>Line:</strong> " . $exception->getLine();
        echo "</div>";
    } else {
        echo "An error occurred. Please try again later.";
    }
});

// Initialize database connection
try {
    $db = Database::getInstance();
} catch (Exception $e) {
    die("Application initialization failed.");
}

// Security headers
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');

// CSRF Token generation for forms
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = generateToken(32);
}
