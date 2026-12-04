<?php
/**
 * Configuration File
 * Loads environment variables from .env (if present) and defines application constants.
 */

define('BASE_PATH', rtrim(str_replace('\\', '/', realpath(__DIR__ . '/..')), '/') . '/');

// Load .env file if present
$envFile = BASE_PATH . '.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || $trimmed[0] === '#' || strpos($trimmed, '=') === false) {
                continue;
            }
            [$key, $value] = explode('=', $trimmed, 2);
            $key = trim($key);
            $value = trim($value);
            if ($key === '') {
                continue;
            }
            if (
                strlen($value) >= 2 &&
                (($value[0] === '"' && $value[strlen($value) - 1] === '"') ||
                 ($value[0] === "'" && $value[strlen($value) - 1] === "'"))
            ) {
                $value = substr($value, 1, -1);
            }
            if (getenv($key) === false && !array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
                putenv("{$key}={$value}");
            }
        }
    }
}

if (!function_exists('app_env')) {
    /**
     * Retrieve an environment variable with an optional default.
     */
    function app_env($key, $default = null) {
        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }
        if (array_key_exists($key, $_SERVER)) {
            return $_SERVER[$key];
        }
        $value = getenv($key);
        return $value !== false ? $value : $default;
    }
}

if (!function_exists('detectAppUrl')) {
    /**
     * Auto-detect the base application URL when APP_URL is not configured in .env.
     */
    function detectAppUrl() {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host === '') {
            return 'http://localhost/p-tracker';
        }
        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
            (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        );
        $scheme = $isHttps ? 'https' : 'http';

        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        $baseDir = realpath(BASE_PATH);
        $subPath = '';
        if ($docRoot !== false && $baseDir !== false) {
            $normDocRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
            $normBaseDir = rtrim(str_replace('\\', '/', $baseDir), '/');
            if (stripos($normBaseDir, $normDocRoot) === 0) {
                $subPath = substr($normBaseDir, strlen($normDocRoot));
            }
        }

        return $scheme . '://' . $host . rtrim($subPath, '/');
    }
}

// Environment & Debug Settings (default DEBUG_MODE to false for production safety)
define('APP_ENV', (string)app_env('APP_ENV', 'production'));
$debugRaw = app_env('DEBUG_MODE', app_env('APP_DEBUG', 'false'));
define('DEBUG_MODE', filter_var($debugRaw, FILTER_VALIDATE_BOOLEAN));

// Database Configuration
define('DB_HOST', (string)app_env('DB_HOST', 'localhost'));
define('DB_PORT', (string)app_env('DB_PORT', '3306'));
define('DB_USER', (string)app_env('DB_USER', 'root'));
define('DB_PASS', (string)app_env('DB_PASS', ''));
define('DB_NAME', (string)app_env('DB_NAME', 'fitness_tracker_db'));
define('DB_CHARSET', (string)app_env('DB_CHARSET', 'utf8mb4'));

// Application Settings
define('APP_NAME', (string)app_env('APP_NAME', 'Personal Fitness Tracker'));
define('APP_VERSION', '1.0');
$configuredAppUrl = trim((string)app_env('APP_URL', ''));
define('APP_URL', $configuredAppUrl !== '' ? rtrim($configuredAppUrl, '/') : detectAppUrl());

// Session Configuration
define('SESSION_LIFETIME', (int)app_env('SESSION_LIFETIME', 3600)); // 1 hour in seconds
define('SESSION_NAME', (string)app_env('SESSION_NAME', 'fitness_tracker_session'));

// Security Settings
define('PASSWORD_MIN_LENGTH', 8);
define('HASH_ALGO', PASSWORD_BCRYPT);
define('HASH_COST', 10);

// Pagination
define('RECORDS_PER_PAGE', 10);

// Timezone
date_default_timezone_set((string)app_env('APP_TIMEZONE', 'Asia/Karachi'));

// Ensure logs directory exists
$logDir = BASE_PATH . 'logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0750, true);
}

// Error Handling
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('log_errors', '1');
    ini_set('error_log', BASE_PATH . 'logs/error.log');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', BASE_PATH . 'logs/error.log');
}
