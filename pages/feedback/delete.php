<?php
// Chỉ cho phép Admin (role_id = 1) xóa feedback
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    echo "<div class='alert alert-danger'>Bạn không có quyền xóa feedback.</div>";
    exit;
}

// Lấy ID feedback từ URL
$feedback_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($feedback_id <= 0) {
    echo "<div class='alert alert-warning'>Thiếu ID feedback cần xóa.</div>";
    exit;
}

// Kiểm tra feedback có tồn tại không
$db->query("SELECT feedback_id FROM feedback WHERE feedback_id = :fid");
$db->bind(':fid', $feedback_id);
$fb = $db->single();

if (!$fb) {
    echo "<div class='alert alert-danger'>Không tìm thấy feedback.</div>";
    exit;
}

// Thực hiện xóa
$db->query("DELETE FROM feedback WHERE feedback_id = :fid");
$db->bind(':fid', $feedback_id);

if ($db->execute()) {
    echo "<div class='alert alert-success'>Xóa feedback thành công!</div>";
    echo "<meta http-equiv='refresh' content='1;url=index.php?page=feedback-list'>";
    exit;
} else {
    echo "<div class='alert alert-danger'>Có lỗi xảy ra khi xóa feedback.</div>";
}
?>
