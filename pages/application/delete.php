<?php

// Chỉ cho phép Admin (role_id = 1) hoặc Employer (role_id = 2) xóa hồ sơ ứng tuyển
if (!isset($_SESSION['role_id']) || !in_array($_SESSION['role_id'], [1,2])) {
    echo "<div class='alert alert-danger'>Bạn không có quyền xóa hồ sơ ứng tuyển.</div>";
    exit;
}

$application_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($application_id <= 0) {
    echo "<div class='alert alert-warning'>Thiếu ID hồ sơ cần xóa.</div>";
    exit;
}

// Lấy thông tin hồ sơ để kiểm tra quyền
$db->query("SELECT a.application_id, a.job_id, j.company_id
            FROM applications a
            JOIN jobs j ON a.job_id = j.job_id
            WHERE a.application_id = :aid");
$db->bind(':aid', $application_id);
$app = $db->single();

if (!$app) {
    echo "<div class='alert alert-danger'>Không tìm thấy hồ sơ ứng tuyển.</div>";
    exit;
}

$role_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];

// Nếu là employer thì kiểm tra công ty của họ
if ($role_id == 2) {
    // Giả định company_id của employer được lưu trong session
    // hoặc truy vấn để lấy user_id của công ty
    $db->query("SELECT user_id FROM companies WHERE company_id = :cid");
    $db->bind(':cid', $app['company_id']);
    $company = $db->single();
    if (!$company || $company['user_id'] != $user_id) {
        echo "<div class='alert alert-danger'>Bạn không có quyền xóa hồ sơ này.</div>";
        exit;
    }
}

// Bắt đầu Transaction để đảm bảo tính toàn vẹn
$db->beginTransaction();

try {
    // 1. Xóa lịch sử ứng tuyển liên quan
    $db->query("DELETE FROM applicationhistory WHERE job_id = :jid AND user_id IN (SELECT user_id FROM applications WHERE application_id = :aid)");
    $db->bind(':jid', $app['job_id']);
    $db->bind(':aid', $application_id);
    $db->execute();
    
    // 2. Xóa hồ sơ ứng tuyển chính
    $db->query("DELETE FROM applications WHERE application_id = :aid");
    $db->bind(':aid', $application_id);
    $db->execute();

    $db->commit();
    echo "<div class='alert alert-success'>Xóa hồ sơ ứng tuyển và lịch sử liên quan thành công!</div>";
    echo "<meta http-equiv='refresh' content='1;url=index.php?page=application-list'>";
    exit;
} catch (Exception $e) {
    $db->rollBack();
    echo "<div class='alert alert-danger'>Có lỗi xảy ra khi xóa hồ sơ. Vui lòng kiểm tra log: " . $e->getMessage() . "</div>";
    // Thường nên dùng Transaction cho các thao tác xóa nhiều bảng
}
?>