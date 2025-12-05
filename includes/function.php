<?php

// Hàm kiểm tra đăng nhập

function checkLogin() {

    if (!isset($_SESSION['user_id'])) {

        header("Location: index.php?page=login");

        exit();

    }

}



// Hàm kiểm tra quyền truy cập

function checkRole($allowed_roles = []) {

    if (!in_array($_SESSION['role_id'], $allowed_roles)) {

        include 'pages/404.php';

        exit();

    }

}



// Hàm điều hướng trang

function route($page) {

    switch ($page) {

        case 'dashboard':

            include 'pages/dashboard.php';

            break;



        case 'profile':

            include 'pages/profile.php';

            break;



        case 'user-list':

            checkRole([1]); // chỉ Admin

            include 'pages/users/user_list.php';

            break;



        case 'application-list':

            checkRole([1, 2]); // Admin + Employer

            include 'pages/applications/application_list.php';

            break;



        case 'job-management':

            checkRole([1, 2]); // Admin + Employer

            include 'pages/jobs/job_management.php';

            break;



        case 'company-list':

            checkRole([1, 2]); // Admin + Employer

            include 'pages/companies/company_list.php';

            break;



        case 'feedback':

            checkRole([1, 2]); // Admin + Employer

            include 'pages/feedback/company_feedback.php';

            break;



        case 'report':

            checkRole([1]); // chỉ Admin

            include 'pages/reports/report.php';

            break;



        case 'notifications':

            checkRole([1, 2, 3]); // tất cả roles đều có thể xem

            include 'pages/notifications/notification_list.php';

            break;



        default:

            include 'pages/404.php';

            break;

    }

}

?>