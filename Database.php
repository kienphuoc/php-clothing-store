<?php
class Database
{
    private static $instance = null;
    private $pdo;

    private function __construct()
    {
        $config = include __DIR__ . '/../config/database.php';
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $config['host'], $config['dbname'], $config['charset']);
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $this->pdo = new PDO($dsn, $config['user'], $config['pass'], $options);
        } catch (PDOException $e) {
            $msg = $e->getMessage();
            // Friendly guidance for common misconfiguration
            die("Kết nối đến database thất bại: " . htmlspecialchars($msg) . ".\n" .
                "Hãy kiểm tra: 1) Tên database trong `config/database.php` (dbname). 2) Database đã tồn tại trong phpMyAdmin.\n" .
                "Ví dụ tạo database bằng phpMyAdmin hoặc chạy SQL: CREATE DATABASE `shop_ban_ao` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection()
    {
        return $this->pdo;
    }

    public function query($sql, $params = [])
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function columnExists($tableName, $columnName)
    {
        try {
            $config = include __DIR__ . '/../config/database.php';
            $dbName = $config['dbname'];
            $sql = "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = :dbName AND TABLE_NAME = :tableName AND COLUMN_NAME = :columnName";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'dbName' => $dbName,
                'tableName' => $tableName,
                'columnName' => $columnName
            ]);
            return $stmt->fetchColumn() !== false;
        } catch (PDOException $e) {
            // Log error or handle it as needed
            return false;
        }
    }
}
