<?php
// File: pages/user/delete.php

session_start(); // Cần khởi động session để kiểm tra quyền

// --- KIỂM TRA PHÂN QUYỀN ADMIN ---
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    $_SESSION['error_message'] = "Bạn không có quyền xóa người dùng.";
    header('Location: ../../index.php?page=user-list');
    exit();
}

// Cần require lại file DB vì đây là script chạy độc lập (không qua index.php)
require_once '../../includes/db.php';
$db = new Database();

$user_id = $_GET['id'] ?? null;

if (!$user_id || !is_numeric($user_id)) {
    $_SESSION['error_message'] = "ID người dùng không hợp lệ.";
    header('Location: ../../index.php?page=user-list');
    exit();
}

// Kiểm tra người dùng có tồn tại không
$db->query('SELECT user_id, role_id, company_id FROM users WHERE user_id = :id');
$db->bind(':id', $user_id);
$user_info = $db->single();

if (!$user_info) {
    $_SESSION['error_message'] = "Người dùng không tồn tại.";
    header('Location: ../../index.php?page=user-list');
    exit();
}

// Bắt đầu Transaction để đảm bảo tất cả cùng xóa hoặc không xóa gì
$db->beginTransaction();

try {
    // === XỬ LÝ DỮ LIỆU LIÊN QUAN TRƯỚC ===
    
    if ($user_info['role_id'] == 2 && $user_info['company_id']) { 
        // 1. Nếu là Employer và có Công ty
        $company_id = $user_info['company_id'];
        
        // Lấy tất cả Jobs thuộc công ty này
        $db->query("SELECT job_id FROM jobs WHERE company_id = :cid");
        $db->bind(':cid', $company_id);
        $jobs_to_delete = $db->resultSet();
        $job_ids = array_column($jobs_to_delete, 'job_id');
        
        if (!empty($job_ids)) {
            $job_id_placeholders = implode(',', array_fill(0, count($job_ids), '?'));
            
            // Xóa hồ sơ ứng tuyển và lịch sử liên quan đến các Jobs này
            $db->query("DELETE FROM applications WHERE job_id IN ({$job_id_placeholders})");
            $db->execute($job_ids);
            
            $db->query("DELETE FROM applicationhistory WHERE job_id IN ({$job_id_placeholders})");
            $db->execute($job_ids);
        }
        
        // Xóa Jobs, Feedback, Reviews liên quan đến công ty
        $db->query("DELETE FROM jobs WHERE company_id = :cid");
        $db->bind(':cid', $company_id);
        $db->execute();
        
        $db->query("DELETE FROM feedback WHERE company_id = :cid");
        $db->bind(':cid', $company_id);
        $db->execute();
        
        // Xóa Công ty
        $db->query("DELETE FROM companies WHERE company_id = :cid");
        $db->bind(':cid', $company_id);
        $db->execute();
    }
    
    // 2. Xóa các bản ghi liên quan khác của User (Candidate/Admin)
    // Xóa Applications do User này tạo (nếu là Candidate)
    $db->query("DELETE FROM applications WHERE user_id = :uid");
    $db->bind(':uid', $user_id);
    $db->execute();
    
    // Xóa Feedback do User này tạo
    $db->query("DELETE FROM feedback WHERE user_id = :uid");
    $db->bind(':uid', $user_id);
    $db->execute();

    // Xóa Jobreviews do User này tạo
    $db->query("DELETE FROM jobreviews WHERE user_id = :uid");
    $db->bind(':uid', $user_id);
    $db->execute();
    
    // Xóa Notifications gửi cho User này
    $db->query("DELETE FROM notifications WHERE user_id = :uid");
    $db->bind(':uid', $user_id);
    $db->execute();
    
    // Xóa User chính
    $db->query('DELETE FROM users WHERE user_id = :id');
    $db->bind(':id', $user_id);
    $db->execute();

    $db->commit();
    $_SESSION['success_message'] = "Đã xóa người dùng và toàn bộ dữ liệu liên quan thành công.";
    
} catch (Exception $e) {
    $db->rollBack();
    $_SESSION['error_message'] = "Lỗi hệ thống khi xóa người dùng: " . $e->getMessage();
}

// Đường dẫn chuyển hướng không cần ../../ vì nó đã được xử lý trong index.php
header('Location: ../../index.php?page=user-list');
exit();
?>