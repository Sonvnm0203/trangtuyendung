<?php

// Kiểm tra quyền truy cập
if (!isset($_SESSION['role_id']) || !in_array($_SESSION['role_id'], [1, 2])) {
    echo "<div class='alert alert-danger'>Bạn không có quyền xóa việc làm.</div>";
    exit;
}

// Lấy ID việc làm từ URL
$job_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($job_id <= 0) {
    echo "<div class='alert alert-warning'>Thiếu ID việc làm cần xóa.</div>";
    exit;
}

// Lấy thông tin Job để kiểm tra
$db->query("SELECT company_id FROM jobs WHERE job_id = :job_id");
$db->bind(':job_id', $job_id);
$job_info = $db->single();

if (!$job_info) {
    echo "<div class='alert alert-danger'>Không tìm thấy việc làm này.</div>";
    exit;
}

$canDelete = false;
$job_company_id = $job_info['company_id'];

if ($_SESSION['role_id'] == 1) {
    // Admin: có quyền xóa bất kỳ job nào
    $canDelete = true;
} elseif ($_SESSION['role_id'] == 2 && isset($_SESSION['company_id'])) {
    // Employer: chỉ được xóa job thuộc công ty của họ
    $canDelete = ($job_company_id == $_SESSION['company_id']);
}

if (!$canDelete) {
    echo "<div class='alert alert-danger'>Bạn không có quyền xóa việc làm này.</div>";
    exit;
}

// Bắt đầu Transaction để đảm bảo tính toàn vẹn CSDL
$db->beginTransaction();

try {
    // 1. Xóa các hồ sơ ứng tuyển liên quan đến Job này
    $db->query("DELETE FROM applications WHERE job_id = :job_id");
    $db->bind(':job_id', $job_id);
    $db->execute();
    
    // 2. Xóa các bản ghi lịch sử ứng tuyển liên quan đến Job này
    $db->query("DELETE FROM applicationhistory WHERE job_id = :job_id");
    $db->bind(':job_id', $job_id);
    $db->execute();

    // 3. Xóa tin tuyển dụng chính
    $db->query("DELETE FROM jobs WHERE job_id = :job_id");
    $db->bind(':job_id', $job_id);
    $db->execute();

    $db->commit();
    echo "<div class='alert alert-success'>Xóa việc làm và tất cả dữ liệu liên quan thành công!</div>";
    echo "<meta http-equiv='refresh' content='1;url=index.php?page=job-list'>";
    exit;

} catch (Exception $e) {
    $db->rollBack();
    echo "<div class='alert alert-danger'>Lỗi hệ thống khi xóa. Vui lòng thử lại. (Chi tiết: " . $e->getMessage() . ")</div>";
    // Thường nên log lỗi $e->getMessage()
    exit;
}
?>