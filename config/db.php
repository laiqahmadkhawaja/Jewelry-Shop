<?php
/**
 * Database Configuration (PDO - UTF8MB4 for English & Urdu)
 */
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'pak_jewellers');
define('DB_USER', 'root');
define('DB_PASS', '');

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        if (basename($_SERVER['PHP_SELF'] ?? '') !== 'install.php') {
            header('Location: install.php');
            exit;
        }
        throw $e;
    }

    return $pdo;
}
