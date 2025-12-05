<?php
// Chỉ cho phép Admin xóa thông báo
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    echo "<div class='alert alert-danger'>Bạn không có quyền xóa thông báo.</div>";
    exit;
}

// Lấy ID thông báo từ URL
$notification_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($notification_id <= 0) {
    echo "<div class='alert alert-warning'>Thiếu ID thông báo cần xóa.</div>";
    exit;
}

// Kiểm tra thông báo có tồn tại không
$db->query("SELECT notification_id FROM notifications WHERE notification_id = :id");
$db->bind(':id', $notification_id);
$noti = $db->single();

if (!$noti) {
    echo "<div class='alert alert-danger'>Không tìm thấy thông báo.</div>";
    exit;
}

// Thực hiện xóa
$db->query("DELETE FROM notifications WHERE notification_id = :id");
$db->bind(':id', $notification_id);

if ($db->execute()) {
    echo "<div class='alert alert-success'>Xóa thông báo thành công!</div>";
    echo "<meta http-equiv='refresh' content='1;url=index.php?page=notification-list'>";
    exit;
} else {
    echo "<div class='alert alert-danger'>Có lỗi xảy ra khi xóa thông báo.</div>";
}
?>
