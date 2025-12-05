<?php
// File: logout.php
session_start();

// Xóa toàn bộ dữ liệu session
$_SESSION = [];

// Hủy session hiện tại
session_destroy();

// Chuyển hướng về trang đăng nhập
header('Location: login.php');
exit;
?>
