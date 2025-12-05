<?php
// File: pages/company/delete.php

// Chỉ cho phép Admin (role_id = 1) xóa công ty
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    echo "<div class='alert alert-danger'>Bạn không có quyền xóa công ty.</div>";
    exit;
}

$company_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($company_id <= 0) {
    echo "<div class='alert alert-warning'>Thiếu ID công ty cần xóa.</div>";
    exit;
}

// 1. Kiểm tra công ty có tồn tại không
$db->query("SELECT company_id FROM companies WHERE company_id = :cid");
$db->bind(':cid', $company_id);
$company = $db->single();

if (!$company) {
    echo "<div class='alert alert-danger'>Không tìm thấy công ty.</div>";
    exit;
}

// Bắt đầu Transaction để đảm bảo tính toàn vẹn (tất cả cùng xóa hoặc không xóa gì)
$db->beginTransaction();

try {
    // 2. Lấy danh sách ID Job thuộc công ty này
    $db->query("SELECT job_id FROM jobs WHERE company_id = :cid");
    $db->bind(':cid', $company_id);
    $jobs_to_delete = $db->resultSet();
    $job_ids = array_column($jobs_to_delete, 'job_id');

    if (!empty($job_ids)) {
        $job_id_placeholders = implode(',', array_fill(0, count($job_ids), '?'));
        
        // 3. Xóa các hồ sơ ứng tuyển liên quan đến các Job này
        $db->query("DELETE FROM applications WHERE job_id IN ({$job_id_placeholders})");
        $db->execute($job_ids);

        // 4. Xóa các bản ghi lịch sử ứng tuyển liên quan đến các Job này
        $db->query("DELETE FROM applicationhistory WHERE job_id IN ({$job_id_placeholders})");
        $db->execute($job_ids);

        // 5. Xóa các tin tuyển dụng (Jobs) của công ty
        $db->query("DELETE FROM jobs WHERE company_id = :cid");
        $db->bind(':cid', $company_id);
        $db->execute();
    }

    // 6. Cập nhật user (Employer) liên quan: Gỡ bỏ company_id
    $db->query("UPDATE users SET company_id = NULL WHERE company_id = :cid");
    $db->bind(':cid', $company_id);
    $db->execute();

    // 7. Xóa công ty chính
    $db->query("DELETE FROM companies WHERE company_id = :cid");
    $db->bind(':cid', $company_id);
    $db->execute();
    
    $db->commit();
    echo "<div class='alert alert-success'>Xóa công ty và tất cả dữ liệu liên quan thành công!</div>";
    echo "<meta http-equiv='refresh' content='1;url=index.php?page=company-list'>";
    exit;

} catch (Exception $e) {
    $db->rollBack();
    echo "<div class='alert alert-danger'>Lỗi hệ thống khi xóa. Vui lòng thử lại. (Chi tiết: " . $e->getMessage() . ")</div>";
    // Tùy chọn: Log lỗi $e->getMessage()
}
?>