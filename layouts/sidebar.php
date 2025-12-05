<?php

// Tách vai trò người dùng
$user_role_id = $_SESSION['role_id'] ?? null;

// Logic xác định tên hiển thị dựa trên vai trò
$site_name = ($user_role_id == 1) ? 'Trang Quản Trị' : 'Hệ thống Tuyển dụng';
?>
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="index.php" class="brand-link" style="display:flex; align-items:center; padding:10px;">
        <svg class="brand-image elevation-3" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:35px; height:35px; object-fit:cover; margin-right:10px; opacity:.9;">
            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="8.5" cy="7" r="4"></circle>
            <line x1="20" y1="8" x2="20" y2="14"></line>
            <line x1="23" y1="11" x2="17" y2="11"></line>
        </svg>
        
        <span class="brand-text font-weight-bold" style="font-size:1rem; white-space:normal;">
            <?php echo $site_name; ?>
        </span>
    </a>

    <div class="sidebar">
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                
                <li class="nav-item">
                    <a href="index.php" class="nav-link active">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>Dashboard</p>
                    </a>
                </li>

                <?php if (in_array($user_role_id, [1, 2])): ?>
                <li class="nav-header">QUẢN LÝ NỘI DUNG</li>
                <li class="nav-item has-treeview">
                    <a href="#" class="nav-link">
                        <i class="nav-icon fas fa-briefcase"></i>
                        <p>
                            Quản lý Việc làm
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="index.php?page=job-list" class="nav-link">
                                <i class="far fa-dot-circle nav-icon"></i>
                                <p>Danh sách việc làm</p>
                            </a>
                        </li>
                        <?php if ($user_role_id == 1): // Chỉ Admin mới quản lý ngành nghề chung ?>
                        <li class="nav-item">
                            <a href="index.php?page=industry-list" class="nav-link">
                                <i class="far fa-dot-circle nav-icon"></i>
                                <p>Quản lý Ngành nghề</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a href="index.php?page=company-list" class="nav-link">
                                <i class="far fa-dot-circle nav-icon"></i>
                                <p>Danh sách Công ty</p>
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif; ?>

                <?php if (in_array($user_role_id, [1, 3])): ?>
                <li class="nav-header">QUẢN LÝ HỒ SƠ</li>
                <li class="nav-item has-treeview">
                    <a href="#" class="nav-link">
                        <i class="nav-icon fas fa-file-alt"></i>
                        <p>
                            Hồ sơ ứng tuyển
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="index.php?page=application-list" class="nav-link">
                                <i class="far fa-dot-circle nav-icon"></i>
                                <p>Danh sách hồ sơ</p>
                            </a>
                        </li>
                        <?php if ($user_role_id == 1): ?>
                        <li class="nav-item">
                            <a href="index.php?page=application-history" class="nav-link">
                                <i class="far fa-dot-circle nav-icon"></i>
                                <p>Lịch sử ứng tuyển</p>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <li class="nav-header">PHẢN HỒI & HỆ THỐNG</li>
                <li class="nav-item">
                    <a href="index.php?page=feedback-list" class="nav-link">
                        <i class="nav-icon fas fa-comments"></i>
                        <p>Feedback chung</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=jobreviews-list" class="nav-link">
                        <i class="nav-icon fas fa-star"></i>
                        <p>Đánh giá Công ty</p>
                    </a>
                </li>

                <?php if ($user_role_id == 1): ?>
                <li class="nav-header">QUẢN TRỊ VIÊN</li>
                <li class="nav-item">
                    <a href="index.php?page=user-list" class="nav-link">
                        <i class="nav-icon fas fa-users"></i>
                        <p>Quản lý User</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=report-list" class="nav-link">
                        <i class="nav-icon fas fa-chart-bar"></i>
                        <p>Báo cáo & Thống kê</p>
                    </a>
                </li>
                <?php endif; ?>

                <li class="nav-item">
                    <a href="index.php?page=notification-list" class="nav-link">
                        <i class="nav-icon fas fa-bell"></i>
                        <p>Thông báo</p>
                    </a>
                </li>

            </ul>
        </nav>
    </div>
</aside>