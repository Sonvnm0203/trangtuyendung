<?php
session_start();
require_once 'config.php';
require_once 'includes/db.php';

// Nếu đã đăng nhập thì chuyển về trang chủ
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header('location: index.php');
    exit;
}

$db = new Database();
$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = 'Vui lòng nhập email và mật khẩu.';
    } else {
        $db->query('SELECT user_id, full_name, email, password, role_id, avatar_url, account_status, company_id 
                    FROM users WHERE email = :email');
        $db->bind(':email', $email);
        $user = $db->single();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['account_status'] !== 'active') {
                $error = 'Tài khoản của bạn đã bị khóa hoặc chưa được kích hoạt.';
            } else {
                // ✅ Thiết lập session
                $_SESSION['loggedin'] = true;
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_fullname'] = $user['full_name'];
                $_SESSION['role_id'] = $user['role_id'];
                $_SESSION['user_avatar'] = $user['avatar_url'];

                // ✅ Gán company_id nếu là Employer
                if ($user['role_id'] == 2) {
                    if (!empty($user['company_id'])) {
                        $_SESSION['company_id'] = $user['company_id'];
                    } else {
                        // Nếu Employer chưa có company_id thì chặn
                        $error = 'Tài khoản Employer chưa được gán công ty. Vui lòng liên hệ Admin.';
                        session_destroy();
                    }
                }

                if (empty($error)) {
                    // ✅ Cập nhật thời gian đăng nhập
                    $db->query('UPDATE users SET last_login = NOW() WHERE user_id = :user_id');
                    $db->bind(':user_id', $user['user_id']);
                    $db->execute();

                    header('location: index.php');
                    exit;
                }
            }
        } else {
            $error = 'Email hoặc mật khẩu không chính xác.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Trang Tuyển Dụng | Đăng nhập</title>
  <link rel="stylesheet" href="assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="assets/plugins/icheck-bootstrap/icheck-bootstrap.min.css">
  <link rel="stylesheet" href="assets/dist/css/adminlte.min.css">
</head>
<body class="hold-transition login-page">
<div class="login-box">
  <div class="login-logo">
    <a href="index.php"><b>Trang</b> Tuyển Dụng</a>
  </div>
  <div class="card">
    <div class="card-body login-card-body">
      <p class="login-box-msg">Đăng nhập để bắt đầu phiên làm việc</p>

      <?php if(!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
        <div class="input-group mb-3">
          <input type="email" class="form-control" name="email" placeholder="Email"
                 value="<?php echo htmlspecialchars($email); ?>">
          <div class="input-group-append">
            <div class="input-group-text"><span class="fas fa-envelope"></span></div>
          </div>
        </div>
        <div class="input-group mb-3">
          <input type="password" class="form-control" name="password" placeholder="Mật khẩu">
          <div class="input-group-append">
            <div class="input-group-text"><span class="fas fa-lock"></span></div>
          </div>
        </div>
        <div class="row">
          <div class="col-8"></div>
          <div class="col-4">
            <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>
          </div>
        </div>
      </form>

      <p class="mb-0">
        <a href="register.php" class="text-center">Đăng ký tài khoản mới</a>
      </p>
    </div>
  </div>
</div>
<script src="assets/plugins/jquery/jquery.min.js"></script>
<script src="assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="assets/dist/js/adminlte.min.js"></script>
</body>
</html>
