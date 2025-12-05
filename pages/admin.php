<?php
// File: admin.php
require_once '../includes/db.php'; // chỉnh đường dẫn nếu khác

$db = new Database();

// Email admin cần đổi mật khẩu
$email = 'admin@example.com'; // thay bằng email admin thực tế
$newPassword = '123456';      // mật khẩu mới

// Mã hóa mật khẩu
$hashed = password_hash($newPassword, PASSWORD_DEFAULT);

// Cập nhật mật khẩu trong bảng users (role_id = 1 là admin)
$db->query("UPDATE users SET password = :password WHERE email = :email AND role_id = 1");
$db->bind(':password', $hashed);
$db->bind(':email', $email);

if ($db->execute()) {
    echo "✅ Đã đổi mật khẩu cho tài khoản admin (<strong>$email</strong>) thành: <strong>$newPassword</strong>";
} else {
    echo "❌ Lỗi: Không thể đổi mật khẩu cho <strong>$email</strong>";
}
?>
