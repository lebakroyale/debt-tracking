<?php
// config/database.php
// Koneksi database dengan PDO

define('DB_HOST', 'localhost');
define('DB_NAME', 'debt_tracker');
define('DB_USER', 'root');
define('DB_PASS', ''); // sesuaikan dengan password MySQL Anda

class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $this->conn = new PDO($dsn, DB_USER, DB_PASS);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die('Koneksi database gagal: ' . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance == null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->conn;
    }

    // Helper untuk prepared statement
    public function prepare($sql) {
        return $this->conn->prepare($sql);
    }

    // Helper untuk lastInsertId
    public function lastInsertId() {
        return $this->conn->lastInsertId();
    }
}

// Fungsi global untuk mendapatkan koneksi
function db() {
    return Database::getInstance()->getConnection();
}

// Fungsi untuk memulai session dan cek login
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}