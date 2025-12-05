<?php
require_once __DIR__ . '/../config.php';

class Database {
    private $host = DB_HOST;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $dbname = DB_NAME;
    private $pdo;
    private $stmt;

    public function __construct() {
        $dsn = "mysql:host={$this->host};port=" . DB_PORT . ";dbname={$this->dbname};charset=utf8mb4";
        try {
            $this->pdo = new PDO($dsn, $this->user, $this->pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
        } catch (PDOException $ex) {
            die("<h3 style='color:red;'>❌ DATABASE CONNECTION FAILED:</h3>" . $ex->getMessage());
        }
    }

    // Chuẩn bị câu lệnh SQL
    public function query($sql) {
        $this->stmt = $this->pdo->prepare($sql);
    }

    // Gắn giá trị vào tham số
    public function bind($param, $value, $type = null) {
        if ($type === null) {
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                is_null($value) => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
        }
        $this->stmt->bindValue($param, $value, $type);
    }

    // Thực thi câu lệnh
    public function execute() {
        return $this->stmt->execute();
    }

    // Lấy một dòng dữ liệu
    public function single() {
        $this->execute();
        return $this->stmt->fetch();
    }

    // Lấy nhiều dòng dữ liệu
    public function resultSet() {
        $this->execute();
        return $this->stmt->fetchAll();
    }

    // Đếm số dòng ảnh hưởng
    public function rowCount() {
        return $this->stmt->rowCount();
    }

    // Lấy ID vừa insert
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }

    // Bắt đầu transaction
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }

    // Commit transaction
    public function commit() {
        return $this->pdo->commit();
    }

    // Rollback transaction
    public function rollBack() {
        return $this->pdo->rollBack();
    }
}
