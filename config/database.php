<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'olansgee_ecommerce');
define('DB_USER', 'root');
define('DB_PASS', '');

// Create database connection (optional - can be created in each file)
function getDBConnection() {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        die("Database connection failed: " . $e->getMessage());
    }
}
?>