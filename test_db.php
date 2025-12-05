<?php
// test_db.php — Kiểm tra kết nối cơ sở dữ liệu job_portal

// Cấu hình kết nối
$host = '127.0.0.1';
$port = '3306';
$dbname = 'job_portal';
$charset = 'utf8';
$username = 'root';
$password = '';

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<h3 style='color:green'>✅ Kết nối đến database <strong>$dbname</strong> thành công!</h3>";
} catch (PDOException $e) {
    echo "<h3 style='color:red'>❌ Lỗi kết nối: " . htmlspecialchars($e->getMessage()) . "</h3>";
}
?>
