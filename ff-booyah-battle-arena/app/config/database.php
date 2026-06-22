<?php
/**
 * Database Configuration Connection
 * Uses PDO with secure settings to prevent SQL Injection
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'booyah_arena');
define('DB_USER', 'booyah_admin');
define('DB_PASS', 'secure_booyah_password_999');
define('DB_CHAR', 'utf8mb4');

class Database {
    private static $instance = null;

    public static function getConnection() {
        if (self::$instance === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHAR;
                
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    // Disable emulated prepared statements representing true prepared statements
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ];

                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // Log error quietly, never output sensitive database info to the end-user
                error_log("Database Connection Error: " . $e->getMessage());
                die("A secure database error occurred. Please try again later.");
            }
        }
        return self::$instance;
    }
}
