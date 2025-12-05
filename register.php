<?php
session_start();

// Kết nối CSDL job_portal
$dsn = 'mysql:host=localhost;dbname=job_portal;charset=utf8mb4';
$username = 'root';
$password = '';
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    die("Lỗi kết nối CSDL: " . $e->getMessage());
}

// Biến khởi tạo
$error = "";
$success = "";

// Xử lý khi form gửi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role_id = $_POST['role_id'];

    // Kiểm tra dữ liệu
    if (!$full_name || !$email || !$password || !$role_id) {
        $error = "Vui lòng điền đầy đủ thông tin.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email không hợp lệ.";
    } elseif (strlen($password) < 6) {
        $error = "Mật khẩu phải từ 6 ký tự.";
    } elseif ($password !== $confirm_password) {
        $error = "Mật khẩu xác nhận không khớp.";
    } else {
        // Kiểm tra email đã tồn tại
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->rowCount() > 0) {
            $error = "Email đã được sử dụng.";
        } else {
            // Mã hóa mật khẩu và lưu
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            // Giá trị mặc định cho các cột còn lại
            $phone_number = '';
            $avatar_url = '';
            $account_status = 'active';

            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role_id, phone_number, avatar_url, account_status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$full_name, $email, $hashed, $role_id, $phone_number, $avatar_url, $account_status])) {
                $success = "Đăng ký thành công! Chuyển đến đăng nhập...";
                header("refresh:3;url=login.php");
            } else {
                $error = "Lỗi hệ thống, thử lại sau.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng ký tài khoản tuyển dụng</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <h3 class="text-center mb-4">Đăng ký tài khoản</h3>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php elseif ($success): ?>
                <div class="alert alert-success"><?= $success ?></div>
            <?php endif; ?>
            <form method="post">
                <div class="form-group">
                    <label>Họ tên</label>
                    <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($full_name ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Email đăng nhập</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Mật khẩu</label>
                    <input type="password" name="password" class="form-control">
                </div>
                <div class="form-group">
                    <label>Xác nhận mật khẩu</label>
                    <input type="password" name="confirm_password" class="form-control">
                </div>
                <div class="form-group">
                    <label>Vai trò</label>
                    <select name="role_id" class="form-control">
                        <option value="">-- Chọn vai trò --</option>
                        <option value="2">Nhà tuyển dụng</option>
                        <option value="3">Ứng viên</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Đăng ký</button>
                <a href="login.php" class="d-block text-center mt-2">Đã có tài khoản? Đăng nhập</a>
            </form>
        </div>
    </div>
</div>
</body>
</html>
