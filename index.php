<?php
session_start();

// Kiểm tra đăng nhập và role_id
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['role_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config.php';
require_once 'includes/db.php';

$db = new Database();

// Lấy vai trò người dùng từ session
$user_role_id = $_SESSION['role_id'];

// Xác định trang cần hiển thị
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Mapping thủ công cho các trang đặc biệt
$custom_map = [
    'application-status-redirect' => 'application/status-redirect',
    // Bạn có thể thêm các map khác tại đây nếu cần
];

$path = $custom_map[$page] ?? str_replace('-', '/', $page);
$page_path = "pages/{$path}.php";

// Router thủ công cho industry để tránh lỗi 404
if (in_array($page, ['industry-list', 'industry-add', 'industry-edit', 'industry-delete'])) {
    $page_path = "pages/industry/" . str_replace('industry-', '', $page) . ".php";
}

// Router thủ công cho company để tránh lỗi 404
if (in_array($page, ['company-list', 'company-add', 'company-edit', 'company-delete', 'company-detail', 'company-approve'])) {
    $page_path = "pages/company/" . str_replace('company-', '', $page) . ".php";
}

// Router thủ công cho feedback để tránh lỗi 404
if (in_array($page, ['feedback-list', 'feedback-add', 'feedback-detail', 'feedback-delete'])) {
    $page_path = "pages/feedback/" . str_replace('feedback-', '', $page) . ".php";
}

// ======= PHÂN QUYỀN NGƯỜI DÙNG ========
$permissions = [
    // Trang dành cho Admin (role_id = 1)
    'user-list'     => [1],
    'user-add'      => [1],
    'user-edit'     => [1],
    'user-delete'   => [1],
    'report'        => [1],

    // Trang dành cho Employer (role_id = 2)
    'job-list'      => [2, 3, 1],
    'job-add'       => [2],
    'job-edit'      => [1, 2],
    'job-delete'    => [2],
    'job-detail'    => [2, 3, 1],

    // Quản lý thông tin công ty
    'company-list'      => [1, 2, 3],
    'company-add'       => [2],
    'company-edit'      => [2],
    'company-detail'    => [1, 2, 3],
    'company-delete'    => [1],
    'company-approve'   => [1],

    // Quản lý hồ sơ ứng tuyển
    'application-list'      => [1, 2, 3],
    'application-add'       => [3],
    'application-detail'    => [1, 2, 3],
    'application-delete'    => [1],
    'application-status'    => [1, 2],
    'application-history'   => [1],

    // Feedback
    'feedback-list'     => [1, 2, 3],
    'feedback-add'      => [3],
    'feedback-detail'   => [1, 2, 3],
    'feedback-delete'   => [1],

    // JobReviews
    'jobreviews-list'   => [1, 2, 3],
    'jobreviews-add'    => [3],
    'jobreviews-detail' => [1, 2, 3],
    'jobreviews-delete' => [1],

    // Quản lý ngành nghề
    'industry-list'     => [1, 2],
    'industry-add'      => [1],
    'industry-edit'     => [1],
    'industry-delete'   => [1],

    'notification-list' => [1,2,3],
    'report-list' => [1,2],

    'report-add'        => [1],
    'report-delete'     => [1],
    'notification-add'      => [1],
    'notification-delete'   => [1],

    // Trang chung cho tất cả vai trò
    'dashboard' => [1, 2, 3],
    'profile'   => [1, 2, 3],
    'application-status-redirect' => [1, 2],
];

// Kiểm tra quyền truy cập trước khi include
ob_start();
if (file_exists($page_path)) {
    if (isset($permissions[$page]) && in_array($user_role_id, $permissions[$page])) {
        include $page_path;
    } else {
        echo '<section class="content">
                <div class="error-page">
                    <h2 class="headline text-danger">403</h2>
                    <div class="error-content">
                        <h3><i class="fas fa-ban text-danger"></i> Truy cập bị từ chối.</h3>
                        <p>Bạn không có quyền truy cập trang này.</p>
                    </div>
                </div>
              </section>';
    }
} else {
    echo '<section class="content">
            <div class="error-page">
                <h2 class="headline text-warning">404</h2>
                <div class="error-content">
                    <h3><i class="fas fa-exclamation-triangle text-warning"></i> Oops! Trang không tồn tại.</h3>
                    <p>Không tìm thấy trang bạn yêu cầu.</p>
                </div>
            </div>
          </section>';
}
$page_content = ob_get_clean();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trang Tuyển Dụng | Bảng điều khiển</title>
    <link rel="stylesheet" href="assets/plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="assets/dist/css/adminlte.min.css">
    <!-- CSS TÙY CHỈNH ĐỂ TỐI ƯU GIAO DIỆN -->
    <style>
    /* 1. Giảm padding/margin thừa ở khu vực nội dung chính */
    .content-wrapper {
        padding: 0 0.5rem !important; /* Giảm padding ngang mặc định */
        background-color: #f4f6f9; /* Giữ màu nền mặc định của AdminLTE */
    }
    
    .content {
        padding: 0.5rem 0.25rem !important; /* Giảm padding bên trong thẻ content */
    }

    /* 2. Tạo hiệu ứng hiện đại hơn cho small-box (các box thống kê) */
    .small-box {
        border-radius: 10px; /* Góc bo tròn đẹp hơn */
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); /* Đổ bóng nhẹ */
        transition: transform 0.3s ease;
        overflow: hidden; /* Cần thiết cho hiệu ứng hover */
    }

    .small-box:hover {
        transform: translateY(-3px); /* Hiệu ứng nhấc nhẹ khi di chuột */
        box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
    }
    
    /* 3. Tùy chỉnh màu sắc để đồng bộ, ví dụ: màu xanh đậm hơn */
    .bg-info, .bg-primary {
        background-color: #007bff !important; /* Màu xanh dương hiện đại */
    }
    .bg-success {
        background-color: #28a745 !important;
    }
    .bg-warning {
        background-color: #ffc107 !important;
    }

    /* 4. Đảm bảo Icon trong box đẹp hơn */
    .small-box .icon > i {
        font-size: 70px !important; /* Kích thước Icon nhỏ lại một chút */
        top: 15px !important;
        right: 15px !important;
    }
    
    /* 5. Giảm chiều cao thanh header nếu cần */
    .main-header {
        max-height: 55px; 
    }
    .navbar-nav .nav-link {
        padding-top: 0.5rem;
        padding-bottom: 0.5rem;
    }

    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a>
            </li>
        </ul>

        <ul class="navbar-nav ml-auto">
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#">                  
                    <img src="<?php echo !empty($_SESSION['user_avatar']) ? htmlspecialchars($_SESSION['user_avatar']) : 'assets/dist/img/avatar.png'; ?>" 
                        class="img-circle" alt="User Image"
                        style="width:25px;height:25px;object-fit:cover;margin-top:-3px;margin-right:5px;">
                    <span><?php echo htmlspecialchars($_SESSION['user_fullname']); ?></span>
                </a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                    <a href="index.php?page=profile" class="dropdown-item">
                        <i class="fas fa-user-cog mr-2"></i> Hồ sơ cá nhân
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="logout.php" class="dropdown-item">
                        <i class="fas fa-sign-out-alt mr-2"></i> Đăng xuất
                    </a>
                </div>
            </li>
        </ul>
    </nav>

    <!-- Sidebar -->
    <?php require_once 'layouts/sidebar.php'; ?>

    <!-- Nội dung chính -->
    <div class="content-wrapper">
        <?php echo $page_content; ?>
    </div>

    <!-- Footer -->
    <?php require_once 'layouts/footer.php'; ?>

</div>
</body>
</html>