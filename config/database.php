<?php
/**
 * Database configuration & PDO connection.
 *
 * Default XAMPP credentials are used (user "root", empty password).
 * Adjust these constants if your MySQL setup differs.
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'attendance_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO connection (singleton).
 *
 * @param bool $withDb  When false, connect to the server without selecting a
 *                      database (used by the installer to CREATE DATABASE).
 */
function db(bool $withDb = true): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO && $withDb) {
        return $pdo;
    }

    $dsn = $withDb
        ? sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET)
        : sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // throw on error
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // assoc arrays
        PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
    ];

    try {
        $conn = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // If the database itself is missing, point the user at the installer.
        if ($withDb && (int) $e->getCode() === 1049) {
            header('Location: install.php');
            exit;
        }
        http_response_code(500);
        die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
    }

    if ($withDb) {
        $pdo = $conn;
    }

    return $conn;
}
