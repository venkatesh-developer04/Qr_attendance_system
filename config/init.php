<?php
/**
 * Application bootstrap.
 *
 * Include this at the top of every page. It starts the session, loads the
 * database connection and the shared helper functions.
 */

declare(strict_types=1);

// ---- Secure session cookie settings -------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---- Paths ---------------------------------------------------------------
define('BASE_PATH', dirname(__DIR__));
define('QR_DIR', BASE_PATH . '/uploads/qrcodes');

// Build a web-root-relative base URL so links work in any subfolder.
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
define('BASE_URL', rtrim($scriptDir, '/'));

require_once __DIR__ . '/database.php';
require_once BASE_PATH . '/includes/functions.php';
