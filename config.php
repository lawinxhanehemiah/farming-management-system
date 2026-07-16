<?php
/**
 * config.php
 * Mipangilio ya kuunganisha na database (MySQL/XAMPP)
 *
 * MUHIMU: Badilisha taarifa hapa chini kulingana na mazingira yako.
 * Default ya XAMPP kawaida ni: host=localhost, user=root, password=""
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'mm_agriventures');
define('DB_USER', 'root');
define('DB_PASS', '');          // Weka password ya MySQL yako hapa kama ipo

// Jina la shamba - linaonekana kwenye Login na Dashboard
define('FARM_NAME', 'M&M Agriventures');

// Muunganisho wa PDO (salama dhidi ya SQL Injection)
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('Imeshindikana kuunganisha na database. Hakikisha XAMPP/MySQL inafanya kazi na database "mm_agriventures" ipo. Error: ' . htmlspecialchars($e->getMessage()));
        }
    }
    return $pdo;
}

// Session salama
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// Auto-load language system (requires session already started above)
if (file_exists(__DIR__ . '/includes/lang.php')) {
    require_once __DIR__ . '/includes/lang.php';
}
