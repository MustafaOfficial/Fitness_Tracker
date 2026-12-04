<?php
/**
 * User Routines - Redirect to unified routines page
 * This file is kept for backward compatibility
 * All functionality has been moved to public/routines.php which handles both public and authenticated users
 */
require_once __DIR__ . '/../../includes/init.php';
requireRole('user');

// Preserve any query parameters
$queryString = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
redirect(APP_URL . '/public/routines.php' . $queryString);
?>
