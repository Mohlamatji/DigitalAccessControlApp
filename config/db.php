<?php
// config/Database.php
// 🔹 Centralized PDO connection using Singleton pattern

class Database {
    // Hold the single instance of PDO
    private static $instance = null;

    // Prevent direct instantiation
    private function __construct() {}
    private function __clone() {}

    /**
     * Get PDO connection instance
     * @return PDO
     */
    public static function getConnection() {
        if (self::$instance === null) {
            // ✅ Database credentials
            $host     = "localhost";            // Database host
            $dbname   = "digital_access_db";    // Database name
            $username = "root";                 // DB username
            $password = "";                     // DB password

            try {
                // ✅ Create PDO connection with UTF-8 encoding
                self::$instance = new PDO(
                    "mysql:host=$host;dbname=$dbname;charset=utf8",
                    $username,
                    $password
                );

                // ✅ Set PDO attributes
                self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

            } catch (PDOException $e) {
                // ❌ Stop execution if connection fails
                die("Database connection failed: " . $e->getMessage());
            }
        }

        return self::$instance;
    }
}
