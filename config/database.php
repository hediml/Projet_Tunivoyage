<?php
/**
 * Database Configuration
 * Reconstruction of the TuniVoyage PHP MVC Project
 */

class Database {
    private $host = "localhost";
    private $db_name = "tunivoyagee";
    private $username = "root";
    private $password = "";
    public $conn;

    public function __construct() {
        $this->host = $this->envValue('DB_HOST', $this->host);
        $this->db_name = $this->envValue('DB_NAME', $this->db_name);
        $this->username = $this->envValue('DB_USER', $this->username);
        $this->password = $this->envValue('DB_PASSWORD', $this->password);
    }

    public function getConnection() {
        $this->conn = null;
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        return $this->conn;
    }

    private function envValue($key, $default = null) {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if($value === false || $value === null || $value === '') {
            return $default;
        }
        return $value;
    }
}
?>
