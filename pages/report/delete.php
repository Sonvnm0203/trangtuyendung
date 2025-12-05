<?php
// Chỉ cho phép Admin xóa báo cáo
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    echo "<div class='alert alert-danger'>Bạn không có quyền xóa báo cáo.</div>";
    exit;
}

// Lấy ID báo cáo từ URL
$report_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($report_id <= 0) {
    echo "<div class='alert alert-warning'>Thiếu ID báo cáo cần xóa.</div>";
    exit;
}

// Kiểm tra báo cáo có tồn tại không
$db->query("SELECT report_id FROM reports WHERE report_id = :id");
$db->bind(':id', $report_id);
$report = $db->single();

if (!$report) {
    echo "<div class='alert alert-danger'>Không tìm thấy báo cáo.</div>";
    exit;
}

// Thực hiện xóa
$db->query("DELETE FROM reports WHERE report_id = :id");
$db->bind(':id', $report_id);

if ($db->execute()) {
    echo "<div class='alert alert-success'>Xóa báo cáo thành công!</div>";
    echo "<meta http-equiv='refresh' content='1;url=index.php?page=report-list'>";
    exit;
} else {
    echo "<div class='alert alert-danger'>Có lỗi xảy ra khi xóa báo cáo.</div>";
}
?>
